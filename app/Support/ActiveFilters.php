<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Arr;

/** The filters in use on Find Work or Find Talent, for the buttons above the list. */
class ActiveFilters
{
    /**
     * Each filter's words, and the address of the list without it.
     *
     * @param  array<string, Closure(mixed): ?string>  $words  the filters to show, by their name in the address
     * @return array<int, array{label: string, url: string}>
     */
    public static function list(string $route, array $filters, array $words): array
    {
        $active = [];
        foreach (array_intersect_key($words, $filters) as $key => $label) {
            foreach (array_filter(Arr::wrap($filters[$key]), 'strlen') as $value) {
                $rest = is_array($filters[$key]) ? array_values(array_diff($filters[$key], [$value])) : null;
                $active[] = ['label' => $label($value) ?: $value, 'url' => route($route, array_filter([$key => $rest] + Arr::except(request()->query(), 'page')))];
            }
        }

        return $active;
    }
}
