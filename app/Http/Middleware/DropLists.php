<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An address such as ?q[]=x sends a list where a page expects one text, which ended in an error page. Such fields are left out.
 * The pages with filters of several choices (?level[]=expert) check theirs themselves.
 */
class DropLists
{
    private const TAKE_LISTS = ['find-work', 'find-talent', 'services'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() && ! $request->routeIs(...self::TAKE_LISTS)) {
            $request->query->replace(array_filter($request->query->all(), fn ($value) => ! is_array($value)));
        }

        return $next($request);
    }
}
