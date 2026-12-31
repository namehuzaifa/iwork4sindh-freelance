<?php

namespace App\Http\Middleware;

use App\Support\Csp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera='.($request->routeIs('identity') ? '(self)' : '()').', microphone=(), geolocation=(), payment=()'); // the selfie of the identity check
        // Pages only: a file to view brings its own policy. Laravel's page with details of an error, on a developer's computer, needs its scripts.
        $page = str_starts_with((string) $response->headers->get('Content-Type'), 'text/html') && ! $response->headers->has('Content-Security-Policy');
        if ($page && ! ($response->isServerError() && config('app.debug'))) {
            $response->headers->set('Content-Security-Policy', app(Csp::class)->header($request));
        }
        if ($request->secure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000'); // browsers then refuse plain http for a year
        }

        return $response;
    }
}
