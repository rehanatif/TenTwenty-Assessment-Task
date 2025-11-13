<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContestController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\Admin\AdminContestController;
use App\Http\Resources\UserResource;
use Laravel\Passport\Http\Controllers\AccessTokenController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/


// Route::post('/oauth/token', [AccessTokenController::class, 'issueToken'])
//     ->middleware(['throttle:10,1', 'api'])
//     ->name('passport.token');

// Public auth
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:20,1');

// Public contest listing / details (Guests can view)
Route::get('contests', [ContestController::class, 'index'])->middleware('throttle:60,1');
Route::get('contests/{contest}', [ContestController::class, 'show'])->middleware('throttle:60,1');

// Routes for authenticated users (user, vip, admin)
Route::middleware(['auth:api'])->group(function () {

    // User profile & history
    Route::get('me', function (Request $req) {
        return (new UserResource($req->user()))
            ->additional(['success' => true])
            ->response();
    });
    Route::get('users/me/history', [SubmissionController::class, 'history'])->middleware('throttle:30,1');

    // Start / submit contest
    Route::post('contests/{contest}/start', [SubmissionController::class, 'start'])
        ->middleware('throttle:10,1'); // stricter throttle

    Route::post('contests/{contest}/submit', [SubmissionController::class, 'submit'])
        ->middleware('throttle:5,1');

    // Leaderboard (any authenticated can view)
    Route::get('contests/{contest}/leaderboard', [LeaderboardController::class, 'index'])
        ->middleware('throttle:30,1');

    // Admin-only routes
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::post('contests', [AdminContestController::class, 'store'])->middleware('throttle:10,1');
        Route::post('contests/{contest}/questions', [AdminContestController::class, 'addQuestion'])->middleware('throttle:20,1');
        Route::post('contests/{contest}/publish', [AdminContestController::class, 'publish'])->middleware('throttle:10,1');
        Route::post('contests/{contest}/finalize', [AdminContestController::class, 'finalize'])->middleware('throttle:5,1');
    });
});