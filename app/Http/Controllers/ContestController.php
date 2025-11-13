<?php

namespace App\Http\Controllers;

use App\Http\Resources\ContestResource;
use App\Http\Resources\MessageResource;
use App\Models\Contest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ContestController extends Controller
{
    // List contests (guests see only normal contests; authenticated can see according to role)
    public function index(Request $req)
    {
        $user = $req->user();

        $query = Contest::query();

        // Admin & VIP can see all
        if ($user && ($user->role === 'admin' || $user->role === 'vip')) {
            // nothing to filter
        } else {
            // Guests & normal users see only normal contests (or visible ones)
            $query->where('access_level', 'normal');
        }

        // Optional: paginate and cache small window
        $cacheKey = 'contests:' . ($user ? $user->role : 'guest') . ':' . $req->get('page', 1);
        $contests = Cache::remember($cacheKey, 10, function () use ($query) {
            return $query->orderBy('start_at', 'desc')->paginate(15);
        });

        return ContestResource::collection($contests)
            ->additional(['success' => true]);
    }

    // Show contest details (NOT including correct answers)
    public function show(Request $req, Contest $contest)
    {
        $user = $req->user();

        // If VIP contest & user not vip/admin -> forbid
        if ($contest->access_level === 'vip') {
            if (! $user || ! in_array($user->role, ['vip', 'admin'])) {
                return MessageResource::makeMessage('This contest is for VIP users only', [
                    'success' => false,
                ])->response()->setStatusCode(403);
            }
        }

        // Load questions & options, but hide is_correct flag
        $contest->load(['questions.options']);

        return (new ContestResource($contest))
            ->additional(['success' => true])
            ->response();
    }
}