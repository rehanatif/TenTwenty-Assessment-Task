<?php

namespace App\Console\Commands;

use App\Jobs\UpdateLeaderboardJob;
use App\Models\Contest;
use App\Models\Prize;
use App\Models\Submission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FinalizeContest extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'contests:finalize {contest : The ID or slug of the contest}';

    /**
     * The console command description.
     */
    protected $description = 'Finalize a contest, compute winners and award prizes.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $identifier = $this->argument('contest');

        $contest = Contest::query()
            ->when(is_numeric($identifier), fn($q) => $q->where('id', $identifier))
            ->when(! is_numeric($identifier), fn($q) => $q->where('slug', $identifier))
            ->first();

        if (! $contest) {
            $this->error('Contest not found.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($contest) {
            $topSubmission = Submission::query()
                ->where('contest_id', $contest->id)
                ->where('status', 'submitted')
                ->orderByDesc('total_score')
                ->orderBy('submitted_at')
                ->first();

            if (! $topSubmission) {
                $this->warn('No submissions to finalize. Contest marked as finished.');
                $contest->update(['status' => 'finished']);
                return;
            }

            $prizeData = $contest->prize ?? [];

            Prize::updateOrCreate(
                ['contest_id' => $contest->id],
                [
                    'user_id' => $topSubmission->user_id,
                    'submission_id' => $topSubmission->id,
                    'prize' => $prizeData,
                    'awarded_at' => now(),
                ]
            );

            $contest->update(['status' => 'finished']);
        });

        UpdateLeaderboardJob::dispatch($contest->id);

        $this->info('Contest finalized successfully.');

        return self::SUCCESS;
    }
}