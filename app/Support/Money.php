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

    /** "Under $10/hr", "$100 – $500", "$1,000 and above" from [from, to); 0 or null means no limit on that side. */
    public static function band(array $band, string $currency = 'USD', string $per = ''): string
    {
        [$from, $to] = array_map(fn ($amount) => $amount ? self::format($amount, $currency) : null, $band);

        return match (true) {
            ! $from => "Under {$to}{$per}",
            ! $to => "{$from}{$per} and above",
            default => "{$from} – {$to}{$per}",
        };
    }

    /** A band in US dollars as rupees, rounded to hundreds, for people who think in rupees. */
    public static function bandInRupees(array $band, string $per = ''): string
    {
        return self::band(array_map(fn ($amount) => $amount ? round(self::convert($amount, 'USD', 'PKR'), -2) : null, $band), 'PKR', $per);
    }

    /** Amounts in several currencies, as they are: "Rs 45,000 + $300". Never added up. @param  iterable<string, float|int>  $amounts */
    public static function list(iterable $amounts): string
    {
        return collect($amounts)->filter()->map(fn ($amount, $currency) => self::format(round((float) $amount, 2), $currency))->implode(' + ') ?: self::format(0, 'PKR');
    }

    /** The same as one number in rupees, with the exchange rates of the settings. @param  iterable<string, float|int>  $amounts */
    public static function total(iterable $amounts): string
    {
        return self::format(round(collect($amounts)->map(fn ($amount, $currency) => self::convert((float) $amount, $currency, 'PKR'))->sum()), 'PKR');
    }

    /** What stands behind total() when it is not only rupees: "Rs 25,000 + $40". @param  iterable<string, float|int>  $amounts */
    public static function parts(iterable $amounts): ?string
    {
        $amounts = collect($amounts)->filter();

        return $amounts->except('PKR')->isEmpty() ? null : self::list($amounts->sortKeysUsing(fn ($a, $b) => [$b === 'PKR', $a] <=> [$a === 'PKR', $b]));
    }

    /** "$1 = Rs 276" for each foreign currency in the amounts. @param  iterable<string>  $currencies */
    public static function rates(iterable $currencies): string
    {
        return collect($currencies)->unique()->reject('PKR')->sort()->map(fn ($code) => self::format(1, $code).' = '.self::format((float) config("marketplace.currencies.{$code}.pkr"), 'PKR'))->implode(', ');
    }

    /** SQL for the approximate value in rupees of an amount and its currency (both are column names), to sort and add up. */
    public static function rupeesSql(string $amount, string $currency): string
    {
        $rates = collect(config('marketplace.currencies'))->map(fn ($info, $code) => "when '{$code}' then ".number_format((float) $info['pkr'], 4, '.', ''))->implode(' ');

        return "({$amount} * case {$currency} {$rates} else 1 end)";
    }

    /** Approximate value in another currency, for comparing budgets only. */
    public static function convert(float|int $amount, string $from, string $to): float
    {
        return $amount * config("marketplace.currencies.{$from}.pkr") / config("marketplace.currencies.{$to}.pkr");
    }
}
