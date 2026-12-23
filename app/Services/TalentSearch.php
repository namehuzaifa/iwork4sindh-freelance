<?php

namespace App\Services;

use App\Models\Country;
use App\Models\FreelancerProfile;
use App\Models\User;
use App\Support\ActiveFilters;
use App\Support\FilterCounts;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/** Search, filters and order of "Find Talent". */
class TalentSearch
{
    public const SORTS = ['best' => 'Best match', 'rating' => 'Top rated', 'jobs' => 'Most jobs done', 'rate_low' => 'Rate: low to high', 'rate_high' => 'Rate: high to low', 'newest' => 'Newest'];

    /** Reads the filters from the address. Anything unknown is ignored. */
    public function filters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $list = fn (string $key, array $allowed) => array_values(array_intersect(array_filter(Arr::wrap($request->query($key)), 'is_string'), $allowed));

        return [
            'q' => mb_substr($text('q'), 0, 100),
            'cat' => $text('cat'),
            'country' => Country::options()->has($text('country')) ? $text('country') : '',
            'rate' => $list('rate', array_keys(config('marketplace.rate_bands'))),
            'level' => $list('level', array_keys(config('marketplace.levels'))),
            'rating' => array_key_exists($text('rating'), config('marketplace.rating_filter')) ? $text('rating') : '',
            'available' => $request->query('available') === '1',
            'sort' => array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'best',
        ];
    }

    public function query(array $filters, ?User $viewer = null): Builder
    {
        $query = FreelancerProfile::listed($viewer)->whereHas('user', fn ($user) => $user->visible())
            ->when($viewer, fn ($q) => $q->where('user_id', '!=', $viewer->id));

        // Every word has to appear somewhere: name, city, title, overview or a skill.
        foreach (array_slice(preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $like)
                ->orWhere('overview', 'like', $like)
                ->orWhereHas('skills', fn ($skill) => $skill->where('name', 'like', $like))
                ->orWhereHas('user', fn ($user) => $user->where(fn ($u) => $u
                    ->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('city', 'like', $like))));
        }
        if ($filters['cat'] !== '') {
            $query->whereHas('category', fn ($category) => $category->where('slug', $filters['cat']));
        }
        if ($filters['country'] !== '') {
            $query->whereHas('user', fn ($user) => $user->where('country_code', $filters['country']));
        }
        $query->when($filters['level'], fn ($q, $levels) => $q->whereIn('experience_level', $levels));
        $query->when($filters['rating'], fn ($q, $stars) => $q->ratedAtLeast((float) $stars));
        $query->when($filters['available'], fn ($q) => $q->where('availability', '!=', 'unavailable'));
        $query->when($filters['rate'], fn ($q, $bands) => $this->whereRate($q, $bands));

        return $query;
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
        return ActiveFilters::list('find-talent', $filters, [
            'cat' => fn ($value) => $categories->firstWhere('slug', $value)?->name,
            'country' => fn ($value) => Country::nameFor($value),
            'rate' => fn ($value) => Money::band(config("marketplace.rate_bands.{$value}"), per: '/hr'),
            'level' => fn ($value) => config("marketplace.levels.{$value}"),
            'rating' => fn ($value) => 'Rated '.config('marketplace.rating_filter')[$value],
            'available' => fn () => 'Available now',
        ]);
    }

    /** Also adds the numbers on the cards: rating, reviews and jobs. */
    public function order(Builder $query, string $sort): Builder
    {
        $query->withStats();
        if (in_array($sort, ['rate_low', 'rate_high'], true)) {
            // Rates are compared in rupees, so $10 sorts above Rs 2,000.
            $cases = collect(config('marketplace.currencies'))->map(fn ($c, $code) => 'when ? then ?')->implode(' ');
            $bindings = collect(config('marketplace.currencies'))->flatMap(fn ($c, $code) => [$code, $c['pkr']])->all();
            $query->orderByRaw("hourly_rate * (case rate_currency {$cases} else 1 end) ".($sort === 'rate_low' ? 'asc' : 'desc'), $bindings);
        } elseif ($sort === 'best') {
            // A complete profile counts most; finished jobs and stars above 3 lift it, stars below 3 lower it
            $query->orderByRaw("availability = 'unavailable'")
                ->orderByRaw('strength + least(jobs_count, 20) + if(reviews_count > 0, (rating - 3) * 10, 0) desc');
        } elseif ($sort === 'rating') {
            $query->bestRated();
        } elseif ($sort === 'jobs') {
            $query->orderByDesc('jobs_count')->orderByDesc('rating');
        }

        return $query->latest('id');
    }

    /** The bands are in US dollars, so each one is converted to every currency a rate can use. */
    private function whereRate(Builder $query, array $bands): void
    {
        $query->where(function (Builder $query) use ($bands) {
            foreach ($bands as $band) {
                [$from, $to] = config("marketplace.rate_bands.{$band}");
                foreach (array_keys(config('marketplace.currencies')) as $currency) {
                    $query->orWhere(fn (Builder $q) => $q->where('rate_currency', $currency)
                        ->where('hourly_rate', '>=', Money::convert($from, 'USD', $currency))
                        ->when($to, fn ($q) => $q->where('hourly_rate', '<', Money::convert($to, 'USD', $currency))));
                }
            }
        });
    }
}
