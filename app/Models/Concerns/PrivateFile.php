<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A file a person uploaded: kept on the private disk and only offered as a download. */
trait PrivateFile
{
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'webp', 'zip'];

    protected static function bootPrivateFile(): void
    {
        static::deleted(fn ($file) => Storage::disk('local')->delete($file->path));
    }

    public function initializePrivateFile(): void
    {
        $this->mergeFillable(['name', 'path', 'size']);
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

    /** The columns for a newly uploaded file. */
    public static function fromUpload(UploadedFile $file, string $folder): array
    {
        return [
            'name' => mb_substr($file->getClientOriginalName(), -200),
            'path' => $file->store($folder, 'local'),
            'size' => $file->getSize(),
        ];
    }

    /** Always a download, never shown in the browser: the file comes from a stranger. */
    public function download()
    {
        abort_unless(Storage::disk('local')->exists($this->path), 404);

        return Storage::disk('local')->download($this->path, $this->name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
