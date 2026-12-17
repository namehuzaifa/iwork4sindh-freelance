<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Helpers for the YYYY-MM values that <input type="month"> produces. */
class Month
{
    public static function label(?string $value): string
    {
        return $value && preg_match('/^\d{4}-\d{2}$/', $value)
            ? Carbon::createFromFormat('Y-m-d', "{$value}-01")->format('M Y')
            : '';
    }
}
