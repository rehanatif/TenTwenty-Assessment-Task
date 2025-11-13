<?php

namespace App\Http\Controllers;

use App\Http\Requests\StartContestRequest;
use App\Http\Requests\SubmitContestRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\SubmissionHistoryResource;
use App\Http\Resources\SubmissionResource;
use App\Http\Resources\SubmissionStartResource;
use App\Models\Contest;
use App\Models\Submission;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Jobs\UpdateLeaderboardJob;

class SubmissionController extends Controller
{
    // Start contest (create or return existing in_progress submission)
    public function start(StartContestRequest $req, Contest $contest)
    {
        $user = $req->user();

        // Access checks
        if ($contest->access_level === 'vip' && ! in_array($user->role, ['vip', 'admin'])) {
            return MessageResource::makeMessage('Forbidden: VIP only', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }

        if ($contest->start_at && now()->lt($contest->start_at)) {
            return MessageResource::makeMessage('Contest has not started yet', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }
        if ($contest->end_at && now()->gt($contest->end_at)) {
            return MessageResource::makeMessage('Contest already ended', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }

        // Only one in-progress submission per user per contest
        $submission = Submission::firstOrCreate(
            ['user_id' => $user->id, 'contest_id' => $contest->id, 'status' => 'in_progress'],
            ['started_at' => now()]
        );

        return (new SubmissionStartResource($submission))
            ->additional(['success' => true])
            ->response();
    }

    // Submit contest answers
    public function submit(SubmitContestRequest $req, Contest $contest)
    {
        $user = $req->user();
        $payload = $req->validated();

        // Basic access/time checks
        if ($contest->access_level === 'vip' && ! in_array($user->role, ['vip', 'admin'])) {
            return MessageResource::makeMessage('Forbidden: VIP only', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }
        if ($contest->start_at && now()->lt($contest->start_at)) {
            return MessageResource::makeMessage('Contest has not started yet', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }
        if ($contest->end_at && now()->gt($contest->end_at)) {
            return MessageResource::makeMessage('Contest already ended', [
                'success' => false,
            ])->response()->setStatusCode(403);
        }

        // Find submission
        $submission = Submission::where('id', $payload['submission_id'])
            ->where('contest_id', $contest->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $submission) {
            return MessageResource::makeMessage('Submission not found', [
                'success' => false,
            ])->response()->setStatusCode(404);
        }
        if ($submission->status === 'submitted') {
            return MessageResource::makeMessage('Submission already submitted', [
                'success' => false,
            ])->response()->setStatusCode(409);
        }

        // Score computation in transaction
        DB::beginTransaction();
        try {
            $total = 0;
            $answersIn = $payload['answers'] ?? [];

            // preload questions & correct options
            $questionIds = collect($answersIn)->pluck('question_id')->unique()->values();
            $questions = Question::with('options')->whereIn('id', $questionIds)->get()->keyBy('id');

            foreach ($answersIn as $ans) {
                $qId = $ans['question_id'];
                $q = $questions->get($qId);
                if (! $q) {
                    DB::rollBack();
                    return MessageResource::makeMessage("Invalid question id: {$qId}", [
                        'success' => false,
                    ])->response()->setStatusCode(422);
                }

                // Determine correct option ids
                $correctOptionIds = $q->options->where('is_correct', true)->pluck('id')->sort()->values()->all();
                $allowedOptionIds = $q->options->pluck('id')->sort()->values()->all();

                // Normalize selected ids from request
                $selected = collect($ans['selected_option_ids'] ?? [])->map(fn($v) => (int)$v)->sort()->values()->all();

                if (array_diff($selected, $allowedOptionIds)) {
                    DB::rollBack();
                    return MessageResource::makeMessage("Invalid option id provided for question {$qId}", [
                        'success' => false,
                    ])->response()->setStatusCode(422);
                }

                $isCorrect = false;
                if ($q->type === 'multi') {
                    // exact set match -> full points
                    $isCorrect = ($correctOptionIds === $selected);
                } else {
                    // single or tf
                    $isCorrect = count($selected) === 1 && ($selected[0] === ($correctOptionIds[0] ?? null));
                }
                $earned = $isCorrect ? (int)$q->points : 0;

                // Save answer record
                Answer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $q->id,
                    'payload' => ['selected_option_ids' => $selected],
                    'is_correct' => $isCorrect,
                    'earned_points' => $earned
                ]);

                $total += $earned;
            }

            // finalize submission
            $submission->update([
                'total_score' => $total,
                'submitted_at' => now(),
                'status' => 'submitted'
            ]);

            DB::commit();

            // async: update leaderboard cache, award prizes later
            UpdateLeaderboardJob::dispatch($contest->id);

            return (new SubmissionResource($submission->fresh(['contest', 'prize', 'answers'])))
                ->additional([
                    'success' => true,
                ])
                ->response();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Submission error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return MessageResource::makeMessage('Server error while submitting', [
                'success' => false,
            ])->response()->setStatusCode(500);
        }
    }

    // User history & prizes
    public function history(Request $req)
    {
        $user = $req->user();
        $submissions = Submission::where('user_id', $user->id)->with('contest', 'prize')->orderBy('submitted_at', 'desc')->paginate(50);
        $inProgress = Submission::where('user_id', $user->id)->where('status', 'in_progress')->with('contest')->get();
        $prizes = $user->prizes()->with('contest')->latest('awarded_at')->get();

        return SubmissionHistoryResource::make([
            'submissions' => $submissions,
            'in_progress' => $inProgress,
            'prizes' => $prizes,
        ])->additional(['success' => true])->response();
    }
}