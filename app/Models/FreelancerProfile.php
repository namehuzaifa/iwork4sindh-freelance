<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class FreelancerProfile extends Model
{
    /** Who can open the profile. Lists of freelancers only ever show the first two. */
    public const VISIBLE_TO_ALL = 'public';

    public const VISIBLE_TO_MEMBERS = 'members';

    public const HIDDEN = 'private';

    /** Everything the public profile and the editor show. */
    public const DETAILS = ['user', 'category', 'skills', 'portfolioItems', 'experiences', 'educations', 'certifications', 'languages'];

    protected $fillable = [
        'category_id', 'title', 'experience_level', 'overview', 'hourly_rate', 'rate_currency',
        'availability', 'away_until', 'online_schedule', 'photo_path', 'visibility', 'project_preference', 'video_id', 'links',
    ];

    protected $attributes = ['visibility' => self::VISIBLE_TO_ALL];

    /** Rating, reviews and finished jobs, see stats() */
    private ?array $stats = null;

    protected function casts(): array
    {
        return ['rating' => 'float', 'reviews_count' => 'integer', 'jobs_count' => 'integer', 'online_schedule' => 'array', 'links' => 'array', 'hourly_rate' => 'float', 'strength' => 'integer', 'away_until' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'freelancer_skill')->withPivot('position')->orderByPivot('position');
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->orderBy('id');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->orderByDesc('is_current')->orderByDesc('started_on')->orderBy('id');
    }

    public function educations(): HasMany
    {
        // Still studying (a start year only) comes first
        return $this->hasMany(Education::class)->orderByRaw('(year is null and start_year is not null) desc')->orderByDesc('year')->orderBy('id');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(Certification::class)->orderByDesc('issued_on')->orderBy('id');
    }

    public function languages(): HasMany
    {
        return $this->hasMany(Language::class)->orderBy('id');
    }

    /** @param array<int, string> $names */
    public function syncSkillNames(array $names): void
    {
        $this->skills()->sync(
            collect(Skill::idsFor($names))->mapWithKeys(fn ($id, $position) => [$id => ['position' => $position]])->all()
        );
    }

    /** Freelancers this person may find in lists and searches. Guests only see fully public profiles. */
    public function scopeListed(Builder $query, ?User $viewer): void
    {
        $query->whereIn('visibility', $viewer ? [self::VISIBLE_TO_ALL, self::VISIBLE_TO_MEMBERS] : [self::VISIBLE_TO_ALL]);
    }

    /** Average stars as people see them, rounded to one decimal; null without reviews. */
    private static function ratingQuery(): Builder
    {
        return Review::visible()->whereColumn('reviews.reviewee_id', 'freelancer_profiles.user_id')->selectRaw('round(avg(reviews.rating), 1)');
    }

    /** Adds rating, reviews_count and jobs_count (finished contracts), so cards need no query of their own. */
    public function scopeWithStats(Builder $query): void
    {
        $query->addSelect([
            'rating' => self::ratingQuery(),
            'reviews_count' => Review::visible()->whereColumn('reviews.reviewee_id', 'freelancer_profiles.user_id')->selectRaw('count(*)'),
            'jobs_count' => Contract::whereColumn('contracts.freelancer_id', 'freelancer_profiles.user_id')->where('contracts.status', Contract::COMPLETED)->selectRaw('count(*)'),
        ]);
    }

    public function scopeRatedAtLeast(Builder $query, float $stars): void
    {
        $query->where(self::ratingQuery(), '>=', $stars);
    }

    /** Best rated first; a 5.0 from many clients comes before a 5.0 from one. Without reviews: last. Needs withStats(). */
    public function scopeBestRated(Builder $query): void
    {
        $query->orderByRaw('reviews_count > 0 desc')->orderByRaw('(coalesce(rating, 0) * reviews_count + 12) / (reviews_count + 3) desc')->orderByDesc('jobs_count');
    }

    /** @return array{rating: float, reviews: int, jobs: int} */
    public function stats(): array
    {
        if ($this->stats === null) {
            $row = array_key_exists('jobs_count', $this->attributes) ? $this : static::withStats()->find($this->id);
            $this->stats = ['rating' => (float) $row?->rating, 'reviews' => (int) $row?->reviews_count, 'jobs' => (int) $row?->jobs_count];
        }

        return $this->stats;
    }

    public function isTopRated(): bool
    {
        $needs = config('marketplace.top_rated');

        return $this->stats()['rating'] >= $needs['rating'] && $this->stats()['reviews'] >= $needs['reviews'];
    }

    /** A private profile stays open to its owner and to clients this freelancer applied to or works with. */
    public function isVisibleTo(?User $viewer): bool
    {
        return match (true) {
            $this->visibility === self::VISIBLE_TO_ALL, $viewer?->id === $this->user_id => true,
            $viewer === null => false,
            $this->visibility === self::VISIBLE_TO_MEMBERS => true,
            default => Proposal::received()->where('user_id', $this->user_id)->whereHas('project', fn ($project) => $project->where('user_id', $viewer->id))->exists()
                || Contract::where('freelancer_id', $this->user_id)->where('client_id', $viewer->id)->exists(),
        };
    }

    public function getVisibilityLabelAttribute(): string
    {
        return config("marketplace.visibility.{$this->visibility}.0", '');
    }

    public function getPreferenceLabelAttribute(): string
    {
        return config('marketplace.project_preferences.'.($this->project_preference ?? 'both'), '');
    }

    public function isAvailable(): bool
    {
        return $this->availability !== 'unavailable';
    }

    public function getAvailabilityLabelAttribute(): string
    {
        if ($this->isAway() && $this->away_until?->isFuture()) {
            return 'Not available until '.$this->away_until->format('j M Y');
        }

        return config("marketplace.availability.{$this->availability}", '');
    }

    /** "Not available right now": no green dot, and listed after available freelancers. */
    public function isAway(): bool
    {
        return $this->availability === 'unavailable';
    }

    /** The freelancer's own clock, when they gave their usual online hours: "3:45 PM". */
    public function getLocalTimeAttribute(): ?string
    {
        $zone = $this->online_schedule['timezone'] ?? null;

        return $zone && in_array($zone, timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true) ? now($zone)->format('g:i A') : null;
    }

    public function getLevelLabelAttribute(): string
    {
        return config("marketplace.levels.{$this->experience_level}", '');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** e.g. "Mon, Tue · 09:00–17:00 (Asia/Karachi)" */
    public function getScheduleLabelAttribute(): string
    {
        $schedule = $this->online_schedule;
        if (! $schedule || empty($schedule['days'])) {
            return '';
        }
        $names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        // Monday first, the way the form lists them.
        $days = collect($schedule['days'])->map(fn ($d) => (int) $d)->sortBy(fn ($d) => ($d + 6) % 7)
            ->map(fn ($d) => $names[$d] ?? null)->filter()->implode(', ');

        return "{$days} · {$schedule['start']}–{$schedule['end']} ({$schedule['timezone']})";
    }
}
