<?php

namespace App\Support;

/** Colours, fonts and corners chosen in the admin panel, as CSS that comes after the stylesheets of the site. */
class Theme
{
    /** Shades of a colour: name => [mix with, share of the colour]. They follow the shades of main.css. */
    private const PRIMARY = ['50' => ['#FFFFFF', .07], '100' => ['#FFFFFF', .11], '200' => ['#FFFFFF', .22], '300' => ['#FFFFFF', .47], '500' => ['#FFFFFF', 1],
        '600' => ['#000000', .82], '700' => ['#000000', .64], '900' => ['#000000', .46]];

    private const ACCENT = ['50' => ['#FFFFFF', .1], '500' => ['#FFFFFF', 1], '700' => ['#000000', .55]];

    /** The colour of a card in dark mode (--white in dark.css). */
    private const DARK_CARD = '#171D27';

    /** The home page uses a second font for its headlines; it is only loaded there. */
    private const HOME_HEADINGS = 'Fraunces';

    /** Who can choose dark colours: people who are logged in, and admins, also on the pages outside the panel. Visitors have no button. */
    public static function hasDark(): bool
    {
        return request()->is('admin', 'admin/*') || auth('web')->check() || auth('admin')->check();
    }

    /** Whether this page is shown in dark colours. One choice for the whole website and the panel, kept in the cookie fl_theme by app.js. */
    public static function isDark(): bool
    {
        // Before 31 December 2026 the website and the panel each had their own cookie: used until the button is pressed again
        $before = request()->is('admin', 'admin/*') ? 'admin_theme' : 'site_theme';

        return self::hasDark() && (request()->cookie('fl_theme') ?? request()->cookie($before)) === 'dark';
    }

    /** @return string CSS, or '' when nothing was changed */
    public static function css(): string
    {
        $css = [];
        $root = [];
        $primary = self::changed('color_primary');
        if ($primary) {
            $root += self::shades('primary', $primary, self::PRIMARY);
            $soft = implode(', ', self::rgb($primary));
            $root += ['brand-sky' => self::mix($primary, '#FFFFFF', .8), 'ring' => "0 0 0 4px rgba({$soft}, .15)", 'shadow-md' => "0 10px 30px rgba({$soft}, .10)"];
            // The home page has a few shades of its own
            $css[] = '[data-page] { --aj-tint: var(--primary-50); --aj-line: var(--primary-100); --aj-cloth-light: var(--primary-100);'
                .' --aj-cloth-band: linear-gradient(100deg, var(--primary-900) 0%, color-mix(in srgb, var(--primary-900) 93%, transparent) 44%, color-mix(in srgb, var(--primary-900) 74%, transparent) 100%); }';
        }
        if ($accent = self::changed('color_accent')) {
            $root += self::shades('green', $accent, self::ACCENT);
        }
        $corners = ['square' => ['3px', '4px', '6px', '8px'], 'soft' => ['12px', '18px', '24px', '32px']][site('corners')] ?? null;
        if ($corners) {
            $root += array_combine(['r-sm', 'r-md', 'r-lg', 'r-xl'], $corners);
        }
        if ($font = self::changed('font_body')) {
            $root['font'] = self::family($font);
        }
        if ($heading = self::font('font_heading')) {
            $root['font-display'] = self::family($heading);
            $css[] = 'h1, h2, h3, h4, .card-title, .fl-h2 { font-family: var(--font-display); }';
        }
        if (self::changed('font_size')) {
            $css[] = 'html { font-size: '.(int) site('font_size').'%; }';
        }
        if (self::changed('logo_height')) {
            $height = (int) site('logo_height');
            $css[] = ".flh__brand img, .brand img, .flf__brand img, .footer-brand img { height: {$height}px; }";
            $css[] = '@media (max-width: 560px) { .flh__brand img { height: '.min($height, 30).'px; } }';
        }
        if (app(Site::class)->has('logo_dark')) {
            $css[] = '.flf__brand img, .footer-brand img { filter: none; }';
        }
        if ($root) {
            // "body" comes after :root of every stylesheet, also of those that load later
            array_unshift($css, ':root, body { '.self::declare($root).' }');
        }

        if ($dark = self::dark($primary, $accent)) {
            $css[] = '@media screen { html[data-theme="dark"], html[data-theme="dark"] body { '.self::declare($dark).' } }';
        }

        return implode("\n", $css);
    }

    /** The chosen colours for dark mode: lighter where they are text, deep where they are a background. Same steps as in dark.css. */
    private static function dark(?string $primary, ?string $accent): array
    {
        $root = [];
        if ($primary) {
            $text = self::lighten($primary, 6.5);
            $fill = self::lighten($primary, 2);
            $root += ['primary-50' => self::mix($primary, self::DARK_CARD, .16), 'primary-100' => self::mix($primary, self::DARK_CARD, .26), 'primary-200' => self::mix($primary, self::DARK_CARD, .42),
                'primary-300' => self::mix($text, self::DARK_CARD, .6), 'primary-500' => $text, 'primary-600' => self::mix($text, '#FFFFFF', .72), 'primary-700' => self::mix($text, '#FFFFFF', .5), 'primary-900' => self::mix($primary, '#0B1220', .3),
                'fill' => $fill, 'fill-deep' => self::mix($fill, '#000000', .8), 'fill-deeper' => self::mix($fill, '#000000', .6),
                'ring' => '0 0 0 4px rgba('.implode(', ', self::rgb($text)).', .25)', 'shadow-md' => '0 10px 30px rgba(0, 0, 0, .4)'];
        }
        if ($accent) {
            $text = self::lighten($accent, 6);
            $root += ['green-50' => self::mix($accent, self::DARK_CARD, .2), 'green-500' => $text, 'green-700' => self::mix($text, '#FFFFFF', .6), 'fill-green' => self::lighten($accent, 2), 'fill-green-deep' => self::mix($accent, '#000000', .6)];
        }

        return $root;
    }

    /** The colour mixed with white until it stands out enough from a dark card. */
    private static function lighten(string $color, float $contrast): string
    {
        for ($share = 1; $share > 0; $share -= .05) {
            $mixed = self::mix($color, '#FFFFFF', $share);
            if (self::contrast($mixed, self::DARK_CARD) >= $contrast) {
                return $mixed;
            }
        }

        return '#FFFFFF';
    }

    /** The address of the Google fonts that this page needs. */
    public static function fontsUrl(bool $home = false): string
    {
        $names = array_unique(array_filter([self::font('font_body') ?? 'Inter', self::font('font_heading') ?? ($home ? self::HOME_HEADINGS : null)]));

        return self::url($names);
    }

    /** @param  array<int, string>  $names */
    public static function url(array $names): string
    {
        return 'https://fonts.googleapis.com/css2?'.implode('&', array_map(fn ($name) => 'family='.str_replace(' ', '+', $name).':wght@'.config("site.fonts.{$name}")[0], $names)).'&display=swap';
    }

    /** How well white text can be read on the colour: 1 (not at all) to 21. */
    public static function contrastWithWhite(string $color): float
    {
        return round(self::contrast('#FFFFFF', $color), 2);
    }

    /** How well two colours can be told apart, the lighter one first: 1 (not at all) to 21. */
    private static function contrast(string $light, string $dark): float
    {
        $luminance = function (string $color): float {
            [$r, $g, $b] = array_map(fn ($part) => ($part /= 255) <= .04045 ? $part / 12.92 : (($part + .055) / 1.055) ** 2.4, self::rgb($color));

            return .2126 * $r + .7152 * $g + .0722 * $b;
        };

        return ($luminance($light) + .05) / ($luminance($dark) + .05);
    }

    /** @param  array<string, string>  $tokens */
    private static function declare(array $tokens): string
    {
        return implode(' ', array_map(fn ($name, $value) => "--{$name}: {$value};", array_keys($tokens), $tokens));
    }

    private static function changed(string $key): mixed
    {
        $value = site($key);

        return (string) $value !== (string) app(Site::class)->fields()[$key][2] ? $value : null;
    }

    private static function font(string $key): ?string
    {
        return array_key_exists((string) site($key), config('site.fonts')) ? site($key) : null;
    }

    private static function family(string $font): string
    {
        return "\"{$font}\", ".(config("site.fonts.{$font}")[1] === 'serif' ? 'Georgia, serif' : 'system-ui, -apple-system, "Segoe UI", Arial, sans-serif');
    }

    private static function shades(string $name, string $color, array $steps): array
    {
        return collect($steps)->mapWithKeys(fn ($step, $key) => ["{$name}-{$key}" => self::mix($color, ...$step)])->all();
    }

    private static function mix(string $color, string $with, float $share): string
    {
        [$a, $b] = [self::rgb($color), self::rgb($with)];

        return sprintf('#%02X%02X%02X', ...array_map(fn ($x, $y) => (int) round($x * $share + $y * (1 - $share)), $a, $b));
    }

    /** @return array{int, int, int} */
    private static function rgb(string $color): array
    {
        return array_map('hexdec', str_split(substr($color, 1), 2));
    }
}
