<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Skill extends Model
{
    protected $fillable = ['name', 'is_approved'];

    protected function casts(): array
    {
        return ['is_approved' => 'boolean'];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function freelancers(): BelongsToMany
    {
        return $this->belongsToMany(FreelancerProfile::class, 'freelancer_skill');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('is_approved', true);
    }

    /**
     * Turns typed names into skill ids, in order. Names we don't know yet are
     * stored unapproved, so they show on the profile but are not suggested to
     * anyone until an admin approves them.
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public static function idsFor(array $names): array
    {
        return collect($names)
            ->map(fn ($name) => Str::squish((string) $name))
            ->filter()
            ->unique(fn ($name) => Str::lower($name))
            ->map(fn ($name) => static::firstOrCreate(['name' => $name])->id)
            ->unique()
            ->values()
            ->all();
    }
}
