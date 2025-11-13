<?php

namespace App\Http\Controllers;

use App\Http\Resources\LeaderboardEntryResource;
use App\Models\Contest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    // List top N leaderboard entries for a contest
    public function index(Request $req, Contest $contest)
    {
        $cacheKey = "leaderboard:contest:{$contest->id}";
        $leaderboard = Cache::remember($cacheKey, 30, function () use ($contest) {
            // aggregate submissions (submitted only)
            return DB::table('submissions')
                ->select('user_id', DB::raw('SUM(total_score) as score'), DB::raw('MIN(submitted_at) as first_submit'))
                ->where('contest_id', $contest->id)
                ->where('status', 'submitted')
                ->groupBy('user_id')
                ->orderByDesc('score')
                ->orderBy('first_submit')
                ->limit(100)
                ->get();
        });

        return LeaderboardEntryResource::collection($leaderboard)
            ->additional(['success' => true])
            ->response();
    }
}