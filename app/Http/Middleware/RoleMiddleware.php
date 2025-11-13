<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Usage: ->middleware('role:vip') or 'role:admin'
     */
    public function handle(Request $request, Closure $next, $role)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        // Admin bypasses
        if ($user->role === 'admin') return $next($request);

        if ($role === 'vip' && $user->role !== 'vip') {
            return response()->json(['success' => false, 'message' => 'Forbidden: VIP only'], 403);
        }

        if ($role === 'admin' && $user->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Forbidden: Admin only'], 403);
        }

        return $next($request);
    }
}