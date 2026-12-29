<?php

namespace Tests;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/** Uploads with real content: the site looks inside every file (App\Rules\SafeFile), so an empty fake is refused. */
class Files
{
    /** A small, correct file of the type in its name. $kb is only the size it reports. */
    public static function make(string $name, int $kb = 1): UploadedFile
    {
        $content = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'pdf' => "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF",
            'png', 'jpg', 'jpeg', 'webp' => self::picture(strtolower(pathinfo($name, PATHINFO_EXTENSION))),
            'zip' => self::zip(['readme.txt' => 'Hello', 'src/index.php' => '<?php echo 1;', 'src/app.js' => 'let a = 1']),
            'docx' => self::zip(['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w:document/>']),
            'xlsx' => self::zip(['[Content_Types].xml' => '<Types/>', 'xl/workbook.xml' => '<workbook/>']),
            default => 'Some plain text.',
        };

        return self::with($name, $content)->size($kb);
    }

    public static function with(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** @param  array<string, string>  $files  name => content */
    public static function zip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return tap((string) file_get_contents($path), fn () => unlink($path));
    }

    public static function picture(string $type = 'png'): string
    {
        ob_start();
        $image = imagecreatetruecolor(20, 20);
        match ($type) {
            'png' => imagepng($image),
            'webp' => imagewebp($image),
            default => imagejpeg($image),
        };

        return (string) ob_get_clean();
    }
}
