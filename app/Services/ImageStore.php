<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves uploaded pictures on the public disk. Every picture is redrawn, as WebP unless asked otherwise,
 * which limits its size and drops hidden data such as the GPS position of a photo.
 */
class ImageStore
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'];

    /** $maxHeight: for tall pictures such as a screenshot of a whole web page; otherwise $maxWidth counts for both sides. */
    public function put(UploadedFile $file, string $folder, int $maxWidth, string $field = 'photo', ?int $maxHeight = null, string $format = 'webp'): string
    {
        $path = $folder.'/'.Str::uuid().'.'.$format;
        Storage::disk('public')->put($path, $this->redraw($file, $maxWidth, $field, $maxHeight, $format));

        return $path;
    }

    /** The content of the new picture, without saving it. */
    public function redraw(UploadedFile $file, int $maxWidth, string $field = 'photo', ?int $maxHeight = null, string $format = 'webp'): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages([$field => 'This image could not be opened. Please try a JPG or PNG file.']);
        }

        $source = $this->upright($source, $file);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxWidth / $width, ($maxHeight ?? $maxWidth) / $height);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if ($format === 'jpg') { // has no transparency: white shows through
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $this->encode($canvas, $format);
    }

    /**
     * An 800 × 600 thumbnail of a saved picture. The part to show starts at x, y (parts of the picture's width and height)
     * and is w picture-widths wide. It may be larger than the picture, for a tall screenshot that should fit: the rest is white.
     *
     * @param  array{x: float, y: float, w: float}  $crop
     */
    public function thumbnail(string $path, array $crop, string $folder): ?string
    {
        $source = @imagecreatefromstring((string) Storage::disk('public')->get($path));
        if (! $source) {
            return null;
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $view = max(1, $crop['w'] * $width); // how many of the picture's pixels fit in the width of the thumbnail
        $scale = 800 / $view;
        $left = $crop['x'] * $width;
        $top = $crop['y'] * $height;

        // Only the part of the picture inside the frame is copied
        $fromX = (int) round(max(0, $left));
        $fromY = (int) round(max(0, $top));
        $partWidth = (int) round(min($width, $left + $view)) - $fromX;
        $partHeight = (int) round(min($height, $top + $view * 0.75)) - $fromY;

        $canvas = imagecreatetruecolor(800, 600);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        if ($partWidth > 0 && $partHeight > 0) {
            imagecopyresampled($canvas, $source, (int) round(($fromX - $left) * $scale), (int) round(($fromY - $top) * $scale),
                $fromX, $fromY, (int) round($partWidth * $scale), (int) round($partHeight * $scale), $partWidth, $partHeight);
        }

        $path = $folder.'/'.Str::uuid().'.webp';
        Storage::disk('public')->put($path, $this->encode($canvas));

        return $path;
    }

    /** Fills the thumbnail: the middle of a wide picture, the top of a tall one. */
    public function defaultCrop(string $path): array
    {
        [$width, $height] = @getimagesizefromstring((string) Storage::disk('public')->get($path)) ?: [4, 3];
        $w = min(1, $height / ($width * 0.75));

        return ['x' => (1 - $w) / 2, 'y' => 0, 'w' => $w];
    }

    /**
     * The pictures of an entry in their new order. $order names each one: the file name of a saved picture, or "new:0"
     * for the first new file. Only pictures of this very entry, or files sent now, count: anything else is left out,
     * and the others keep their position in $order.
     *
     * @param  array<int, string>  $saved
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $order
     * @return array<int, string>
     */
    public function arrange(array $saved, array $files, array $order, string $folder): array
    {
        $files = array_values($files);
        $saved = collect($saved)->keyBy(fn ($path) => basename($path));

        return array_filter(array_map(function (string $name) use ($files, $saved, $folder) {
            $file = str_starts_with($name, 'new:') ? ($files[(int) substr($name, 4)] ?? null) : null;

            return $file ? $this->put($file, $folder, 1600, 'images', 4000) : $saved->get($name);
        }, array_values($order)));
    }

    /** @param  string  $format  webp, or png (browser icon) and jpg (picture of a shared link) where not every program reads WebP */
    private function encode(GdImage $image, string $format = 'webp'): string
    {
        ob_start();
        match ($format) {
            'png' => imagepng($image, null, 9),
            'jpg' => imagejpeg($image, null, 85),
            default => imagewebp($image, null, 82),
        };

        return (string) ob_get_clean();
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
