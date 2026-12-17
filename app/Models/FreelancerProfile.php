<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class FreelancerProfile extends Model
{
    /** Everything the public profile and the editor show. */
    public const DETAILS = ['user', 'category', 'skills', 'portfolioItems', 'experiences', 'educations', 'certifications', 'languages'];

    protected $fillable = [
        'category_id', 'title', 'experience_level', 'overview', 'hourly_rate', 'rate_currency',
        'availability', 'online_schedule', 'photo_path',
    ];

    protected function casts(): array
    {
        return ['online_schedule' => 'array', 'hourly_rate' => 'float', 'strength' => 'integer'];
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
        return $this->hasMany(Education::class)->orderByDesc('year')->orderBy('id');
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

    public function isAvailable(): bool
    {
        return $this->availability !== 'unavailable';
    }

    public function getAvailabilityLabelAttribute(): string
    {
        return config("marketplace.availability.{$this->availability}", '');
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
