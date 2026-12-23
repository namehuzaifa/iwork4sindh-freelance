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

    protected function casts(): array
    {
        return ['online_schedule' => 'array', 'links' => 'array', 'hourly_rate' => 'float', 'strength' => 'integer', 'away_until' => 'date'];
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
