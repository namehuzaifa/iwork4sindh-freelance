<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves uploaded pictures on the public disk. Every picture is redrawn as WebP,
 * which limits its size and drops hidden data such as the GPS position of a photo.
 */
class ImageStore
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'];

    public function put(UploadedFile $file, string $folder, int $maxSide, string $field = 'photo'): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages([$field => 'This image could not be opened. Please try a JPG or PNG file.']);
        }

        $source = $this->upright($source, $file);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($canvas, null, 82);
        $path = $folder.'/'.Str::uuid().'.webp';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    public function delete(?string ...$paths): void
    {
        Storage::disk('public')->delete(array_values(array_filter($paths)));
    }

    /** Phones store photos sideways plus a "rotate me" note; apply the note before it is dropped. */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }
        $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
