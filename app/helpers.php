<?php

if (! function_exists('asset_v')) {
    /** URL of a file in public/assets. The change time in the address makes browsers fetch new versions. */
    function asset_v(string $path): string
    {
        $file = public_path("assets/{$path}");

        return '/assets/'.$path.(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
