<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * CSS, JavaScript and HTML that super admins add to the public website (Website > Custom code). It never loads in the
 * admin panel, so a mistake can always be corrected there. CSS and JavaScript are served as files that browsers keep;
 * each version has its own name.
 */
class CustomCode
{
    public const FIELDS = ['code_css', 'code_js', 'code_head', 'code_body'];

    /** Saves new code and remembers what was there before, for "Go back". */
    public static function save(array $code, bool $on): void
    {
        $site = app(Site::class);
        $before = self::current();
        $values = ['code_on' => $on, 'code_version' => self::version($code)] + array_map(fn ($text) => $text === '' ? null : $text, $code);
        if ($code !== $before) {
            $values['code_previous'] = $before + ['at' => now()->toIso8601String()];
        }
        $site->save($values);
        self::write($code);
    }

    /** @return array{code_css: string, code_js: string, code_head: string, code_body: string} */
    public static function current(): array
    {
        return collect(self::FIELDS)->mapWithKeys(fn ($field) => [$field => (string) site($field)])->all();
    }

    /** The address of the CSS or JavaScript file; null when there is none or custom code is off. */
    public static function url(string $type): ?string
    {
        $version = site('code_on') !== false ? (site('code_version')[$type] ?? null) : null;
        if (! $version) {
            return null;
        }
        $path = "site/custom-{$version}.{$type}";
        if (! Storage::disk('public')->exists($path)) {
            self::write(self::current()); // e.g. the database was moved to another server without the files
        }

        return Storage::disk('public')->url($path);
    }

    public static function html(string $field): string
    {
        return site('code_on') !== false ? (string) site($field) : '';
    }

    private static function version(array $code): array
    {
        return array_filter(['css' => self::hash($code['code_css']), 'js' => self::hash($code['code_js'])]);
    }

    private static function hash(string $text): ?string
    {
        return trim($text) === '' ? null : substr(sha1($text), 0, 12);
    }

    private static function write(array $code): void
    {
        $disk = Storage::disk('public');
        $keep = [];
        foreach (self::version($code) as $type => $version) {
            $disk->put($keep[] = "site/custom-{$version}.{$type}", $code["code_{$type}"]);
        }
        $disk->delete(array_filter($disk->files('site'), fn ($file) => str_starts_with($file, 'site/custom-') && ! in_array($file, $keep, true)));
    }
}
