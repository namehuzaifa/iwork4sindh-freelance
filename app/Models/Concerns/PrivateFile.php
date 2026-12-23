<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A file a person uploaded: kept on the private disk, to download or, for pictures, PDFs and plain text, to view. */
trait PrivateFile
{
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'webp', 'zip'];

    /** What a browser may show, and as what. The type comes from this list, never from the file, so a page or script inside it cannot run. */
    private const VIEWABLE = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
        'txt' => 'text/plain; charset=utf-8', 'csv' => 'text/plain; charset=utf-8',
    ];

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
        return match ($this->extension()) {
            'pdf' => 'bi-file-earmark-pdf',
            'zip' => 'bi-file-earmark-zip',
            'jpg', 'jpeg', 'png', 'webp' => 'bi-file-earmark-image',
            default => 'bi-file-earmark-text',
        };
    }

    /** Opens the file in the browser; null for types that can only be downloaded, such as Word and ZIP. */
    public function getViewUrlAttribute(): ?string
    {
        return isset(self::VIEWABLE[$this->extension()]) && $this->url ? $this->url.'?view=1' : null;
    }

    private function extension(): string
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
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

    /** The file comes from a stranger: it is shown only as one of the VIEWABLE types, anything else is downloaded. */
    public function download(bool $view = false): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($this->path), 404);
        $type = $view ? (self::VIEWABLE[$this->extension()] ?? null) : null;
        if ($type) {
            return Storage::disk('local')->response($this->path, $this->name, [
                'Content-Type' => $type,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                // Browsers do not open their PDF viewer in a sandboxed page
                ...($type === 'application/pdf' ? [] : ['Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox"]),
            ]);
        }

        return Storage::disk('local')->download($this->path, $this->name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
