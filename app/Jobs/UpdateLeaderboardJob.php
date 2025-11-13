<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateLeaderboardJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $contestId;

    public function __construct($contestId)
    {
        $this->contestId = $contestId;
    }

    public function handle()
    {
        $contestId = $this->contestId;
        $leaderboard = DB::table('submissions')
            ->select('user_id', DB::raw('SUM(total_score) as score'), DB::raw('MIN(submitted_at) as first_submit'))
            ->where('contest_id', $contestId)
            ->where('status', 'submitted')
            ->groupBy('user_id')
            ->orderByDesc('score')
            ->orderBy('first_submit')
            ->limit(100)
            ->get();

        Cache::put("leaderboard:contest:{$contestId}", $leaderboard, 30); // 30 seconds TTL
    }
}