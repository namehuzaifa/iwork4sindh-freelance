<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminIsActive
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin?->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->regenerate();

            return redirect()->route('admin.login')->withErrors(['email' => 'This admin account is not active.']);
        }

        abort_if($role === 'super' && ! $admin->isSuper(), 403);
        abort_if($role === 'identity' && ! $admin->checksIdentity(), 403);

        return $next($request);
    }
}
