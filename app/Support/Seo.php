<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Title, description and share picture of every public page, as set in the admin panel (Website > SEO). Pages with a fixed
 * address are in config('site.seo_pages'); pages made from what people enter use a template with words in {brackets},
 * which their view hands over with Seo::with().
 */
class Seo
{
    /** Called at the top of a view: the words for the template, and a picture for when the page is shared. */
    public static function with(array $words, ?string $image = null): void
    {
        request()->attributes->set('seo', ['words' => $words, 'image' => $image]);
    }

    /**
     * What the <head> shows.
     *
     * @param  string  $title  the title and description that the view itself gives
     * @return array{title: string, description: string, url: string, index: bool, image: ?string}
     */
    public static function head(Request $request, string $title, string $description): array
    {
        $route = (string) $request->route()?->getName();
        ['words' => $words, 'image' => $image] = $request->attributes->get('seo', ['words' => [], 'image' => null]);
        $page = self::pages()[$route] ?? null;
        $template = self::templates()[$route] ?? null;
        if ($template && $words) {
            $title = self::fill($template['title'], $words) ?: $title;
            $description = self::fill($template['description'], $words) ?: $description;
        } elseif ($page) {
            $title = $page['title'];
            $description = $page['description'];
        }
        $end = trim((string) site('seo_ending')) ?: site('full_name');

        return [
            'title' => Str::endsWith($title, $end) ? $title : "{$title} | {$end}",
            'description' => Str::limit(Str::squish($description), 300),
            'url' => $request->url(), // without filters and page numbers, so search engines count one page once
            'index' => site('seo_index') !== false && ($page['index'] ?? $template['index'] ?? true),
            'image' => ($image ?: app(Site::class)->image('share_image')) ? url($image ?: app(Site::class)->image('share_image')) : null,
        ];
    }

    /** @return array<string, array{name: string, title: string, description: string, index: bool}> route => what is set now */
    public static function pages(): array
    {
        return self::merge(config('site.seo_pages'), (array) site('seo_pages'));
    }

    /** @return array<string, array{name: string, title: string, description: string, index: bool, words: array<int, string>}> */
    public static function templates(): array
    {
        return self::merge(config('site.seo_templates'), (array) site('seo_templates'));
    }

    /** Should this page be in the sitemap and in search engines? */
    public static function isIndexed(string $route): bool
    {
        return site('seo_index') !== false && ((self::pages() + self::templates())[$route]['index'] ?? true);
    }

    private static function merge(array $defaults, array $saved): array
    {
        return collect($defaults)->map(fn (array $page, string $route) => ($saved[$route] ?? []) + ['name' => $page[0], 'title' => $page[1], 'description' => $page[2], 'index' => true, 'words' => $page[3] ?? []])->all();
    }

    /** "{name} — {title}" with the words filled in. A word that is empty leaves no stray dash or comma behind. */
    private static function fill(string $template, array $words): string
    {
        $words += ['site' => site('full_name')];
        $text = preg_replace_callback('/\{(\w+)\}/', fn ($m) => Str::squish((string) ($words[$m[1]] ?? '')), $template);

        return trim(preg_replace(['/\s+([,.;:])/', '/^[\s,;:|—–-]+|[\s,;:|—–-]+$/u', '/([|—–-])(\s*[|—–-])+/u'], ['$1', '', '$1'], $text));
    }
}
