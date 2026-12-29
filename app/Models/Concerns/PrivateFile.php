<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            'name' => self::cleanName($file),
            'path' => self::keep($file, $folder),
            'size' => $file->getSize(),
        ];
    }

    /**
     * Saves the file under a random name. The ending comes from EXTENSIONS, not from what the content looks like: Laravel's
     * store() would name a text file with PHP code in it "….php", which a badly set up server could run.
     */
    public static function keep(UploadedFile $file, string $folder): string
    {
        $type = strtolower($file->getClientOriginalExtension());

        return $file->storeAs($folder, Str::random(40).'.'.(in_array($type, self::EXTENSIONS, true) ? $type : 'bin'), 'local');
    }

    /** The name to show, without invisible characters: some turn the text around, so that "gpj.exe" looks like "exe.jpg". */
    public static function cleanName(UploadedFile $file): string
    {
        $name = preg_replace('/[\p{Cc}\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', mb_scrub(basename($file->getClientOriginalName())));

        return mb_substr((string) $name, -200);
    }

    /** The file comes from a stranger: it is shown only as one of the VIEWABLE types, anything else is downloaded. */
    public function download(bool $view = false): StreamedResponse
    {
        return self::send($this->path, $this->name, $view);
    }

    public static function send(string $path, string $name, bool $view): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);
        $type = $view ? (self::VIEWABLE[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? null) : null;
        if ($type) {
            return Storage::disk('local')->response($path, $name, [
                'Content-Type' => $type,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                // Browsers do not open their PDF viewer in a sandboxed page
                ...($type === 'application/pdf' ? [] : ['Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox"]),
            ]);
        }

        return Storage::disk('local')->download($path, $name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
