<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/** The introduction video of a profile is a YouTube link: the video itself never goes through this server. */
class YouTube
{
    /** The video's id from any normal YouTube address, or null. */
    public static function id(string $address): ?string
    {
        $url = parse_url(preg_match('#^https?://#i', trim($address)) ? trim($address) : 'https://'.trim($address));
        $host = preg_replace('/^(www|m|music)\./', '', strtolower($url['host'] ?? ''));
        $path = explode('/', trim($url['path'] ?? '', '/'));
        parse_str($url['query'] ?? '', $query);

        $id = match (true) {
            $host === 'youtu.be' => $path[0],
            ! in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) => null,
            $path[0] === 'watch' => $query['v'] ?? null,
            in_array($path[0], ['shorts', 'embed', 'live', 'v'], true) => $path[1] ?? null,
            default => null,
        };

        return is_string($id) && preg_match('/^[\w-]{11}$/', $id) ? $id : null;
    }

    public static function address(string $id): string
    {
        return "https://www.youtube.com/watch?v={$id}";
    }

    /** False when YouTube says the video is private, deleted or may not be shown on other sites. When YouTube cannot be asked, it counts as fine. */
    public static function canBeShown(string $id): bool
    {
        try {
            return ! in_array(Http::timeout(5)->get('https://www.youtube.com/oembed', ['url' => self::address($id), 'format' => 'json'])->status(), [400, 401, 403, 404], true);
        } catch (Throwable) {
            return true;
        }
    }
}
