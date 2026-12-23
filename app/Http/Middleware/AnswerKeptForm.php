<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * <form data-keep> is sent in the background, so a mistake does not reload the page and lose passwords or chosen files.
 * It gets the address to open next instead of a redirect; mistakes come back as Laravel's usual JSON errors.
 */
class AnswerKeptForm
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        return $request->headers->has('X-Keep-Form') && $response instanceof RedirectResponse
            ? response()->json(['redirect' => $response->getTargetUrl()])
            : $response;
    }
}
