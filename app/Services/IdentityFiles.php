<?php

namespace App\Services;

use App\Models\IdentityCheck;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pictures of identity documents. Each is redrawn (so it is a real picture, without the GPS position of the phone),
 * encrypted with the APP_KEY and kept on the private disk: a stolen copy of the disk shows nothing.
 */
class IdentityFiles
{
    public const FOLDER = 'identity';

    public const TYPES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Large enough to read the small print on a CNIC */
    private const MAX_SIDE = 2400;

    public function __construct(private readonly ImageStore $images) {}

    /** Returns the path of the encrypted file. */
    public function put(UploadedFile $file, string $field): string
    {
        $path = self::FOLDER.'/'.Str::random(40).'.bin';
        Storage::disk('local')->put($path, Crypt::encryptString($this->images->redraw($file, self::MAX_SIDE, $field, format: 'jpg')));

        return $path;
    }

    /** The picture as JPG; null when it is gone or was encrypted with another APP_KEY. */
    public function read(string $path): ?string
    {
        $content = Storage::disk('local')->get($path);
        try {
            return $content === null ? null : Crypt::decryptString($content);
        } catch (DecryptException $e) {
            report($e);

            return null;
        }
    }

    /** @param  array<string, string>  $files */
    public function delete(array $files): void
    {
        Storage::disk('local')->delete(array_values($files));
    }

    /** Deletes files no request knows about: those of a deleted account, or of a request that failed half way. */
    public function sweep(): int
    {
        $disk = Storage::disk('local');
        $known = IdentityCheck::whereNotNull('files')->pluck('files')->flatMap(fn ($files) => array_values($files))->flip();
        $lost = array_filter($disk->files(self::FOLDER), fn ($path) => ! $known->has($path) && $disk->lastModified($path) < now()->subDay()->timestamp);
        $disk->delete(array_values($lost));

        return count($lost);
    }
}
