<?php

namespace App\Support;

class Money
{
    /** "Rs 2,000", "$12.50". Amounts always stay in the currency they were entered in. */
    public static function format(float|int $amount, string $currency): string
    {
        $symbol = config("marketplace.currencies.{$currency}.symbol", $currency);
        $decimals = fmod((float) $amount, 1.0) === 0.0 ? 0 : 2;

        return $symbol.($currency === 'PKR' ? ' ' : '').number_format($amount, $decimals);
    }
}
