<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs out suspended accounts on their next click, and records when someone was last online. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            return $next($request);
        }

        if ($user->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return $request->expectsJson()
                ? response()->json(['message' => 'Your account has been suspended.'], 403)
                : redirect()->route('login')->withErrors(['login' => 'Your account has been suspended. Please contact support.']);
        }

        if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute())) {
            $user->timestamps = false;
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
            $user->timestamps = true;
        }

        return $next($request);
    }
}
