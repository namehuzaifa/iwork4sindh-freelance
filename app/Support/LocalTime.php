<?php

namespace App\Support;

use DateTimeZone;

/** The clock where someone lives, worked out from their country and city. */
class LocalTime
{
    /** "3:45 PM", or null when the country has several times and the city does not tell which. */
    public static function for(?string $country, ?string $city): ?string
    {
        $zone = self::zone($country, $city);

        return $zone ? now($zone)->format('g:i A') : null;
    }

    /** "Asia/Karachi", or null when it is not clear. */
    public static function zone(?string $country, ?string $city): ?string
    {
        $zones = $country ? collect(DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $country)) : collect();
        $byCity = $zones->first(fn ($zone) => strcasecmp(str_replace('_', ' ', basename($zone)), trim((string) $city)) === 0);

        return $byCity ?? ($zones->map(fn ($zone) => now($zone)->getOffset())->unique()->count() === 1 ? $zones->first() : null);
    }
}
