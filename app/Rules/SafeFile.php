<?php

namespace App\Rules;

use Closure;
use Generator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Looks inside an uploaded file, because a name proves nothing: "photo.jpg" can be a script. The content has to be what
 * the name says, without code, macros or programs. Comes after the "extensions" rule, which lists the accepted types.
 * It is not a virus scanner: a harmful document that is a real document still gets through.
 */
class SafeFile implements ValidationRule
{
    private const IMAGES = ['jpg', 'jpeg', 'png', 'webp'];

    private const PHP = '/<\?php/i';

    /** What a ZIP-based Office file has to contain */
    private const OFFICE = ['docx' => 'word/', 'xlsx' => 'xl/', 'pptx' => 'ppt/'];

    /** Runs on a web server or a computer. Not wanted in the middle of a name either: "invoice.php.pdf". */
    private const SCRIPT_NAME = '/\.(php\d?|phtml|phar|pht|phps|asp|aspx|jsp|cgi|exe|bat|cmd|scr|msi|vbs|ps1|hta|htaccess)\./i';

    /** Programs that a double click starts. Source code such as .php, .js or .sh is fine inside a ZIP: we never unpack one. */
    private const PROGRAM = '/\.(exe|msi|msix|scr|pif|cpl|hta|lnk|vbs|vbe|jse|wsf|wsh|scf|gadget)[\s.]*$/i';

    /** A program that pretends to be a document: "brief.pdf.bat" */
    private const DISGUISED = '/\.(pdf|docx?|xlsx?|pptx?|txt|csv|jpe?g|png|webp|gif|mp4|zip)\s*\.(com|bat|cmd|ps1|js|jar|sh|reg|app)[\s.]*$/i';

    /** The first bytes of Word, Excel and PowerPoint files from before 2007, and of Office files with a password */
    private const OLD_OFFICE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    /** Unpacked, a ZIP can be this big; a "ZIP bomb" of a few KB can fill a whole disk. */
    private const MAX_UNPACKED = 2 * 1024 ** 3;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return; // the "file" rule says so
        }
        $name = $value->getClientOriginalName();
        if ($problem = $this->problem($name, (string) file_get_contents($value->getRealPath()))) {
            $fail('“'.mb_strimwidth(mb_scrub($name), 0, 60, '…').'” '.$problem);
        }
    }

    /** What is wrong with the file, as the rest of a sentence that starts with its name. */
    private function problem(string $name, string $content): ?string
    {
        if (preg_match(self::SCRIPT_NAME, $name)) {
            return 'has a name like a program. Please rename it and try again.';
        }
        $type = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return match (true) {
            $content === '' => 'is empty.',
            $type === 'pdf' => $this->pdf($content),
            in_array($type, self::IMAGES, true) => $this->image($content),
            in_array($type, ['txt', 'csv'], true) => $this->text($content),
            $type === 'zip' => $this->zip($content),
            default => $this->office($type, $content),
        };
    }

    private function pdf(string $content): ?string
    {
        return match (true) {
            ! str_contains(substr($content, 0, 1024), '%PDF-') => 'is not a real PDF file. Please save it as PDF again.',
            preg_match(self::PHP, $content) === 1, preg_match('#/S\s*/Launch\b#', $content) === 1 => 'has a program or code in it, so we cannot accept it.',
            default => null,
        };
    }

    /** Any of our picture types counts: phones and chat apps often save a WebP or PNG as .jpg, and browsers show it anyway. */
    private function image(string $content): ?string
    {
        $type = @getimagesizefromstring($content)[2] ?? null;

        return match (true) {
            ! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) => 'is not a real picture. Please save it as JPG or PNG again.',
            preg_match(self::PHP, $content) === 1 => 'has code in it, so we cannot accept it.',
            default => null,
        };
    }

    private function text(string $content): ?string
    {
        // Notepad and Excel can save text as UTF-16, which has a zero byte in every plain letter
        if (preg_match('/^(\xFF\xFE|\xFE\xFF)/', $content)) {
            $content = (string) mb_convert_encoding(substr($content, 2), 'UTF-8', $content[0] === "\xFF" ? 'UTF-16LE' : 'UTF-16BE');
        }

        return match (true) {
            str_contains($content, "\0") => 'is not a text file.',
            preg_match(self::PHP, $content) === 1,
            preg_match('/^(\xEF\xBB\xBF)?\s*(#!|<\?|<!doctype|<html|<script|<svg)/i', $content) === 1 => 'is a script or web page, not plain text. Please put code files in a ZIP.',
            default => null,
        };
    }

    private function office(string $type, string $content): ?string
    {
        $new = rtrim($type, 'x').'x';
        $macros = "has macros (small programs) in it. Please save it without macros, for example as .{$new} or PDF.";
        if (str_starts_with($content, self::OLD_OFFICE)) {
            return match (true) {
                $type === $new => 'cannot be checked. If it has a password, please remove the password and try again.',
                str_contains($content, "_\0V\0B\0A\0_\0P\0R\0O\0J\0E\0C\0T") => $macros,
                default => null,
            };
        }
        $found = ['types' => false, 'part' => false];
        foreach ($this->entries($content) as $name => $size) {
            $name = ltrim($name, '/');
            $found['types'] = $found['types'] || $name === '[Content_Types].xml';
            $found['part'] = $found['part'] || str_starts_with($name, self::OFFICE[$new]);
            if (stripos($name, 'vbaProject') !== false) {
                return $macros;
            }
        }

        return $found['types'] && $found['part'] ? $this->zip($content)
            : "is not a real .{$type} file. Please open it, save it again as .{$new} or PDF, and try again.";
    }

    private function zip(string $content): ?string
    {
        $unpacked = $count = 0;
        foreach ($this->entries($content) as $name => $size) {
            if (preg_match(self::PROGRAM, $name) || preg_match(self::DISGUISED, $name)) {
                return 'has a program in it ('.mb_strimwidth(mb_scrub(basename($name)), 0, 60, '…').'). Programs can carry a virus, so please take it out and try again.';
            }
            if (preg_match('#(^|/)\.\./#', $name)) {
                return 'would save files outside its own folder. Please make the ZIP again.';
            }
            $unpacked += $size;
            $count++;
        }

        return match (true) {
            $count === 0 => 'is not a real ZIP file, or it is empty. Please make the ZIP again.',
            $unpacked > self::MAX_UNPACKED => 'is too large when it is unpacked.',
            default => null,
        };
    }

    /**
     * The files listed in a ZIP: name => unpacked size. Read from its bytes, so it needs no PHP extension and nothing is
     * unpacked. Nothing when it is not a ZIP.
     *
     * @return Generator<string, int>
     */
    private function entries(string $content): Generator
    {
        if (! str_starts_with($content, "PK\x03\x04") || strrpos($content, "PK\x05\x06") === false) {
            return;
        }
        for ($at = 0; ($at = strpos($content, "PK\x01\x02", $at)) !== false; $at += 46) {
            if ($entry = @unpack('Vsize/vname', substr($content, $at + 24, 6))) {
                yield str_replace(['\\', "\0"], ['/', ''], substr($content, $at + 46, $entry['name'])) => $entry['size'];
            }
        }
    }
}
