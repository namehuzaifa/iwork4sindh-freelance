<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PortfolioItem extends Model
{
    protected $fillable = ['title', 'role', 'description', 'skills', 'url', 'images', 'thumbnail', 'crop'];

    protected function casts(): array
    {
        return ['images' => 'array', 'skills' => 'array', 'crop' => 'array'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class, 'freelancer_profile_id');
    }

    /** @return array<int, string> */
    public function getImageUrlsAttribute(): array
    {
        return array_map(fn ($path) => Storage::disk('public')->url($path), $this->images ?? []);
    }

    /** The picture on the portfolio card: the chosen thumbnail, or the first picture of an older entry. */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->thumbnail ? Storage::disk('public')->url($this->thumbnail) : ($this->image_urls[0] ?? null);
    }

    /** Every file of this entry on the public disk. */
    public function getPathsAttribute(): array
    {
        return array_filter([...($this->images ?? []), $this->thumbnail]);
    }
}
