<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** role:freelancer or role:client. Anyone else is sent to their own dashboard. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->role === $role) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403);

        return redirect()->route('dashboard');
    }
}
