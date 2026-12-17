<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A brief or reference file. Kept on the private disk and only offered as a download. */
class ProjectAttachment extends Model
{
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'webp', 'zip'];

    protected $fillable = ['name', 'path', 'size'];

    protected static function booted(): void
    {
        static::deleted(fn (ProjectAttachment $file) => Storage::disk('local')->delete($file->path));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function getSizeLabelAttribute(): string
    {
        return $this->size >= 1024 * 1024
            ? round($this->size / 1024 / 1024, 1).' MB'
            : max(1, (int) round($this->size / 1024)).' KB';
    }

    public function getIconAttribute(): string
    {
        return match (strtolower(pathinfo($this->name, PATHINFO_EXTENSION))) {
            'pdf' => 'bi-file-earmark-pdf',
            'zip' => 'bi-file-earmark-zip',
            'jpg', 'jpeg', 'png', 'webp' => 'bi-file-earmark-image',
            default => 'bi-file-earmark-text',
        };
    }
}
