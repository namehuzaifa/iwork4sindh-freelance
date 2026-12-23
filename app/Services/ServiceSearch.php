<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Service;
use App\Models\User;
use App\Support\ActiveFilters;
use App\Support\FilterCounts;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/** Search, filters and order of the services list. */
class ServiceSearch
{
    public const SORTS = ['best' => 'Best match', 'newest' => 'Newest', 'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low'];

    /** Reads the filters from the address. Anything unknown is ignored. */
    public function filters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $bands = array_keys(config('marketplace.service_bands'));

        return [
            'q' => mb_substr($text('q'), 0, 100),
            'cat' => $text('cat'),
            'country' => Country::options()->has($text('country')) ? $text('country') : '',
            'price' => array_values(array_intersect(array_filter(Arr::wrap($request->query('price')), 'is_string'), $bands)),
            'days' => array_key_exists($text('days'), config('marketplace.delivery_times')) ? $text('days') : '',
            'sort' => array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'best',
        ];
    }

    public function query(array $filters, ?User $viewer = null): Builder
    {
        $query = Service::listed($viewer);

        // Every word has to appear somewhere: title, description, a skill or the freelancer's name
        foreach (array_slice(preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('services.title', 'like', $like)
                ->orWhere('services.description', 'like', $like)
                ->orWhereRaw('lower(json_unquote(services.skills)) like lower(?)', [$like])
                ->orWhereHas('user', fn ($user) => $user->where(fn ($u) => $u->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like))));
        }
        $query->when($filters['cat'], fn ($q, $slug) => $q->whereHas('category', fn ($category) => $category->where('slug', $slug)));
        $query->when($filters['country'], fn ($q, $code) => $q->whereHas('user', fn ($user) => $user->where('country_code', $code)));
        $query->when($filters['days'], fn ($q, $days) => $q->where('days_from', '<=', (int) $days));
        $query->when($filters['price'], fn ($q, $bands) => $this->wherePrice($q, $bands));

        return $query;
    }

    /** "Best match": services people ordered and liked, then new ones. Expects withStats(). */
    public function sort(Builder $query, string $sort): Builder
    {
        if (in_array($sort, ['price_low', 'price_high'], true)) {
            $currencies = collect(config('marketplace.currencies')); // compared in rupees, so $10 sorts above Rs 2,000
            $query->orderByRaw('price_from * (case currency '.$currencies->map(fn () => 'when ? then ?')->implode(' ').' else 1 end) '.($sort === 'price_low' ? 'asc' : 'desc'),
                $currencies->flatMap(fn ($c, $code) => [$code, $c['pkr']])->values()->all());
        } elseif ($sort === 'best') {
            $query->orderByDesc('reviews_count')->orderByDesc('rating');
        }

        return $query->latest('services.id');
    }

    /** The numbers next to the filters: [category slug => results] ('' for all) and [country code => results]. */
    public function counts(array $filters, Collection $categories, ?User $viewer = null): array
    {
        $found = FilterCounts::for($filters, fn (array $filters) => $this->query($filters, $viewer));
        $slugs = $categories->mapWithKeys(fn ($category) => [$category->slug => $found['cat'][$category->id] ?? 0]);

        return ['cat' => ['' => array_sum($found['cat'])] + $slugs->all(), 'country' => $found['country']];
    }

    /** The filters in use, for the buttons above the list. */
    public function active(array $filters, Collection $categories): array
    {
        return ActiveFilters::list('services', $filters, [
            'cat' => fn ($value) => $categories->firstWhere('slug', $value)?->name,
            'country' => fn ($value) => Country::nameFor($value),
            'price' => fn ($value) => Money::band(config("marketplace.service_bands.{$value}")),
            'days' => fn ($value) => config("marketplace.delivery_times.{$value}"),
        ]);
    }

    /** The bands are in US dollars, so each one is converted to every currency a service can use. */
    private function wherePrice(Builder $query, array $bands): void
    {
        $query->where(function (Builder $query) use ($bands) {
            foreach ($bands as $band) {
                [$from, $to] = config("marketplace.service_bands.{$band}");
                foreach (array_keys(config('marketplace.currencies')) as $currency) {
                    $query->orWhere(fn (Builder $q) => $q->where('services.currency', $currency)
                        ->where('price_from', '>=', Money::convert($from, 'USD', $currency))
                        ->when($to, fn ($q) => $q->where('price_from', '<', Money::convert($to, 'USD', $currency))));
                }
            }
        });
    }
}
