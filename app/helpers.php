<?php

use App\Support\Csp;
use App\Support\Site;

if (! function_exists('asset_v')) {
    /** URL of a file in public/assets. The change time in the address makes browsers fetch new versions. */
    function asset_v(string $path): string
    {
        $file = public_path("assets/{$path}");

        return '/assets/'.$path.(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('csp_nonce')) {
    /** For every inline <script>: without it the browser does not run the script (App\Support\Csp). */
    function csp_nonce(): string
    {
        return app(Csp::class)->nonce();
    }
}

if (! function_exists('site')) {
    /** A website setting from the admin panel (config/site.php has the fields and defaults). site('full_name') adds the product. */
    function site(string $key): mixed
    {
        $site = app(Site::class);

        return $key === 'full_name' ? $site->fullName() : $site->get($key);
    }
}
