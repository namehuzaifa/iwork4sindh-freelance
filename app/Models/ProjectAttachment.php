<?php

namespace App\Models;

use App\Models\Concerns\PrivateFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A brief or reference file of a project. */
class ProjectAttachment extends Model
{
    use PrivateFile;

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function getUrlAttribute(): string
    {
        return route('projects.file', $this->id);
    }
}
