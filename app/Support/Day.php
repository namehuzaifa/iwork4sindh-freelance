<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/** A date from the address of a list (?from=2026-12-01). Anything that is not a date counts as "not filled in". */
class Day
{
    public static function from(Request $request, string $key): ?Carbon
    {
        try {
            return $request->filled($key) ? Carbon::createFromFormat('!Y-m-d', (string) $request->query($key)) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
