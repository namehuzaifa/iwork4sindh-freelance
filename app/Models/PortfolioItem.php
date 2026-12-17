<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioItem extends Model
{
    protected $fillable = ['title', 'description', 'url', 'images'];

    protected function casts(): array
    {
        return ['images' => 'array'];
    }

    /** @return array<int, string> */
    public function getImageUrlsAttribute(): array
    {
        return array_map(fn ($path) => Storage::disk('public')->url($path), $this->images ?? []);
    }
}
