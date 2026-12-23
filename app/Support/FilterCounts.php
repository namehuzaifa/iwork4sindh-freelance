<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** The numbers next to the categories and countries in the filters of Find Work and Find Talent. */
class FilterCounts
{
    /**
     * How many results each choice has together with the other filters in use.
     *
     * @param  Closure(array): Builder  $search  the list for the given filters
     * @return array{cat: array<int, int>, country: array<string, int>}
     */
    public static function for(array $filters, Closure $search): array
    {
        $without = fn (string $key) => $search([$key => ''] + $filters)->reorder();

        return [
            'cat' => $without('cat')->groupBy('category_id')->selectRaw('category_id, count(*) as total')->pluck('total', 'category_id')->all(),
            'country' => DB::table('users')->joinSub($without('country')->select('user_id'), 'found', 'found.user_id', '=', 'users.id')
                ->whereNotNull('country_code')->groupBy('country_code')->selectRaw('country_code, count(*) as total')->pluck('total', 'country_code')->all(),
        ];
    }
}
