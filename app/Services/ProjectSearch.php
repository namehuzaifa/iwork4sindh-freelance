<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Project;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/** Search, filters and ordering of "Find Work". */
class ProjectSearch
{
    /** URL parameter => [database column, option list] */
    private const CHOICES = [
        'type' => ['budget_type', 'budget_types'],
        'level' => ['experience_level', 'levels'],
        'duration' => ['duration', 'durations'],
        'talent' => ['talent_scope', 'talent_scopes'],
    ];

    /** Project lengths that suit a freelancer's "project preference" */
    private const LENGTHS = ['short' => ['under_1_month', '1_to_3_months'], 'long' => ['3_to_6_months', 'over_6_months']];

    /** Reads the filters from the address. Anything unknown is ignored. */
    public function filters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $list = fn (string $key, string $options) => array_values(array_intersect(
            array_filter(Arr::wrap($request->query($key)), 'is_string'), array_keys(config("marketplace.{$options}"))
        ));

        $filters = [
            'q' => mb_substr($text('q'), 0, 100),
            'cat' => $text('cat'),
            'country' => $text('country'),
            'budget' => $list('budget', 'budget_bands'),
        ];
        foreach (self::CHOICES as $key => [, $options]) {
            $filters[$key] = $list($key, $options);
        }

        return $filters;
    }

    public function query(array $filters): Builder
    {
        $query = Project::open();

        // Every word has to appear somewhere: in the title, the description or a skill.
        foreach (array_slice(preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('skills', fn ($skill) => $skill->where('name', 'like', $like)));
        }
        if ($filters['cat'] !== '') {
            $query->whereHas('category', fn ($category) => $category->where('slug', $filters['cat']));
        }
        if ($filters['country'] !== '') {
            $query->whereHas('client', fn ($client) => $client->where('country_code', $filters['country']));
        }
        foreach (self::CHOICES as $key => [$column]) {
            $query->when($filters[$key], fn (Builder $q, $values) => $q->whereIn($column, $values));
        }
        $query->when($filters['budget'], fn (Builder $q, $bands) => $this->whereBudget($q, $bands));

        return $query;
    }

    /**
     * The filters in use, for the buttons above the list: each one's words and the address of the list without it.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function active(array $filters, Collection $categories, Collection $countries): array
    {
        $words = [
            'cat' => fn ($value) => $categories->firstWhere('slug', $value)?->name,
            'country' => fn ($value) => $countries[$value] ?? Country::nameFor($value),
            'budget' => fn ($value) => self::budgetLabel($value),
        ] + array_map(fn ($choice) => fn ($value) => config("marketplace.{$choice[1]}.{$value}"), self::CHOICES);

        $active = [];
        foreach (array_intersect_key($words, $filters) as $key => $label) {
            foreach (array_filter(Arr::wrap($filters[$key]), 'strlen') as $value) {
                $rest = is_array($filters[$key]) ? array_values(array_diff($filters[$key], [$value])) : null;
                $active[] = ['label' => $label($value) ?: $value, 'url' => route('find-work', array_filter([$key => $rest] + Arr::except(request()->query(), 'page')))];
            }
        }

        return $active;
    }

    public static function budgetLabel(string $band): string
    {
        [$from, $to] = config("marketplace.budget_bands.{$band}");

        return match (true) {
            ! $from => 'Under $'.number_format($to),
            ! $to => '$'.number_format($from).' and above',
            default => '$'.number_format($from).' – $'.number_format($to),
        };
    }

    /**
     * Projects that fit a freelancer come first: same category, the number of shared skills, then the length they prefer.
     * Others see featured projects first.
     */
    public function bestFirst(Builder $query, ?User $user): Builder
    {
        if ($user?->isFreelancer() && $profile = $user->freelancerProfile) {
            if ($user->country_code !== 'PK') {
                $query->orderByRaw("talent_scope = 'pakistan'"); // they cannot apply to these, so they go last
            }
            $query->withCount(['skills as shared_skills' => fn ($skill) => $skill->whereKey($profile->skills->modelKeys())])
                ->orderByRaw('shared_skills + if(projects.category_id = ?, 2, 0) + if(projects.duration in (?, ?), 1, 0) desc', [
                    (int) $profile->category_id, ...self::LENGTHS[$profile->project_preference] ?? ['', ''],
                ]);
        }

        return $query->orderByDesc('is_featured')->latest()->latest('id');
    }

    /** The bands are in US dollars, so each one is converted to every currency a project can use. */
    private function whereBudget(Builder $query, array $bands): void
    {
        $query->where('budget_type', 'fixed')->where(function (Builder $query) use ($bands) {
            foreach ($bands as $band) {
                [$from, $to] = config("marketplace.budget_bands.{$band}");
                foreach (array_keys(config('marketplace.currencies')) as $currency) {
                    $query->orWhere(fn (Builder $q) => $q->where('currency', $currency)
                        ->where('budget_min', '>=', Money::convert($from, 'USD', $currency))
                        ->when($to, fn ($q) => $q->where('budget_min', '<', Money::convert($to, 'USD', $currency))));
                }
            }
        });
    }
}
