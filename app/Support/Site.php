<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The website settings that super admins change in the admin panel. The fields and their defaults are in config/site.php;
 * the table keeps only what differs. site('name') is short for app(Site::class)->get('name').
 */
class Site
{
    /** Large values that only their own page and file need. */
    private const LARGE = ['terms', 'privacy', 'code_css', 'code_js', 'code_previous'];

    private ?array $saved = null;

    private ?array $fields = null;

    /** @return array<string, array> key => [type, label, default, options] */
    public function fields(?string $group = null): array
    {
        $this->fields ??= array_map(fn (array $sections) => array_merge(...array_values($sections)),
            array_map(fn (array $group) => $group[3], config('site.groups')) + ['seo' => config('site.seo')]);

        return $group ? $this->fields[$group] : array_merge(...array_values($this->fields));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (in_array($key, self::LARGE, true)) {
            $value = $this->read(fn ($query) => $query->where('key', $key));
        }

        return ($value ?? $this->saved())[$key] ?? $this->fields()[$key][2] ?? $default;
    }

    /** "iWork4Sindh Freelancing" */
    public function fullName(): string
    {
        return trim($this->get('name').' '.$this->get('product'));
    }

    /** The address of an uploaded picture, or of the one that came with the site. */
    public function image(string $key): ?string
    {
        if ($path = $this->get($key)) {
            return Storage::disk('public')->url($path);
        }
        $fallback = $this->fields()[$key][3]['fallback'] ?? null;

        return $fallback ? asset_v($fallback) : null;
    }

    /** Is there an uploaded picture? */
    public function has(string $key): bool
    {
        return filled($this->get($key));
    }

    /** Saves the values; one that equals its default is removed, so a later change of the default reaches the site. */
    public function save(array $values): void
    {
        $fields = $this->fields();
        DB::transaction(function () use ($values, $fields) {
            foreach ($values as $key => $value) {
                if ($value === null || (isset($fields[$key]) && $value === $fields[$key][2])) {
                    DB::table('site_settings')->where('key', $key)->delete();
                } else {
                    DB::table('site_settings')->upsert([['key' => $key, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]], ['key']);
                }
            }
        });
        $this->saved = null;
        $this->apply();
    }

    /**
     * Writes the fields with "config" to Laravel's settings, so code such as config('marketplace.chat_keep_days') needs to know
     * nothing about this class. Always all of them: "php artisan optimize" may have stored older values.
     */
    public function apply(): void
    {
        $config = ['app.name' => $this->fullName(), 'mail.from.name' => $this->fullName()];
        foreach ($this->fields() as $key => $field) {
            if (isset($field[3]['config'])) {
                $config[$field[3]['config']] = $this->get($key);
            }
        }
        config($config);
    }

    private function saved(): array
    {
        return $this->saved ??= $this->read(fn ($query) => $query->whereNotIn('key', self::LARGE));
    }

    /** Before the first "php artisan migrate", or without a database, the defaults apply. */
    private function read(callable $which): array
    {
        try {
            return array_map(fn ($value) => json_decode($value, true), DB::table('site_settings')->tap($which)->pluck('value', 'key')->all());
        } catch (Throwable) {
            return [];
        }
    }
}
