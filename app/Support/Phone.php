<?php

namespace App\Support;

use App\Models\Country;

class Phone
{
    /**
     * Turns what a person typed into +<country code><number>, or null when it
     * cannot be a phone number for that country.
     */
    public static function normalize(?string $input, ?string $countryCode): ?string
    {
        $dial = Country::dialFor($countryCode);
        $input = trim((string) $input);
        if (! $dial || $input === '' || preg_match('/[^\d\s()+.\-]/', $input)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $input);
        $dialDigits = ltrim($dial, '+');

        if (str_starts_with($input, '+') || str_starts_with($digits, '00')) {
            $digits = str_starts_with($input, '+') ? $digits : substr($digits, 2);
            if (! str_starts_with($digits, $dialDigits)) {
                return null;
            }
            $digits = substr($digits, strlen($dialDigits));
        }

        $digits = ltrim($digits, '0');
        $valid = $countryCode === 'PK'
            ? preg_match('/^3\d{9}$/', $digits)
            : preg_match('/^\d{5,14}$/', $digits) && strlen($dialDigits.$digits) <= 15;

        return $valid ? "+{$dialDigits}{$digits}" : null;
    }

    /** The part after the country code, for showing in a form. */
    public static function national(?string $e164, ?string $countryCode): string
    {
        $dial = Country::dialFor($countryCode);

        return $e164 && $dial && str_starts_with($e164, $dial) ? substr($e164, strlen($dial)) : (string) $e164;
    }
}
