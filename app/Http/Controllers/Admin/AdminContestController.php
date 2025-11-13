<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContestResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\QuestionResource;
use Illuminate\Http\Request;
use App\Models\Contest;
use App\Models\Question;
use App\Models\Option;

class AdminContestController extends Controller
{
    // Create contest
    public function store(Request $req)
    {
        dd('dd');
        $data = $req->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:contests,slug',
            'description' => 'nullable|string',
            'access_level' => 'required|in:normal,vip',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'prize' => 'nullable|array' // store as json
        ]);

        $contest = Contest::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'access_level' => $data['access_level'],
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'prize' => $data['prize'] ?? null,
            'created_by' => $req->user()->id,
            'status' => 'draft'
        ]);

        return (new ContestResource($contest))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }

    // Add a question
    public function addQuestion(Request $req, Contest $contest)
    {
        $data = $req->validate([
            'type' => 'required|in:single,multi,tf',
            'text' => 'required|string',
            'points' => 'required|integer|min:1',
            'options' => 'required|array|min:2',
            'options.*.text' => 'required|string',
            'options.*.is_correct' => 'required|boolean'
        ]);

        $question = $contest->questions()->create([
            'type' => $data['type'],
            'text' => $data['text'],
            'points' => $data['points']
        ]);

        foreach ($data['options'] as $opt) {
            $question->options()->create([
                'text' => $opt['text'],
                'is_correct' => $opt['is_correct']
            ]);
        }

        return (new QuestionResource($question->load('options')))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }

    // Publish contest (status->active)
    public function publish(Request $req, Contest $contest)
    {
        $contest->update(['status' => 'active']);

        return (new ContestResource($contest->fresh()))
            ->additional([
                'success' => true,
                'message' => 'Contest published',
            ])->response();
    }

    // Finalize contest (award prizes) - simplified
    public function finalize(Request $req, Contest $contest)
    {
        // This should be an asynchronous/audited process with locking in production
        try {
            \Artisan::call('contests:finalize', ['contest' => $contest->id]);
        } catch (\Throwable $e) {
            return MessageResource::makeMessage('Failed to finalize contest', [
                'success' => false,
                'error' => $e->getMessage(),
            ])->response()->setStatusCode(500);
        }

        return MessageResource::makeMessage('Finalize job queued', [
            'success' => true,
        ])->response();
    }
}