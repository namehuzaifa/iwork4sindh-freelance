<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The Content-Security-Policy header: which scripts a browser may run on our pages. Text that someone typed can then never
 * become a script, even if a page showed it wrongly. Allowed are the files in public/assets, the services switched on in
 * Website > SEO, and inline scripts that carry this page's nonce: <script nonce="{{ csp_nonce() }}">.
 */
class Csp
{
    /** onsubmit="return false" of forms that a script sends (see CLAUDE.md): the only inline handler allowed. */
    private const RETURN_FALSE = 'return false';

    private ?string $nonce = null;

    public function nonce(): string
    {
        return $this->nonce ??= Str::random(24);
    }

    public function header(Request $request): string
    {
        $always = ["object-src 'none'", "base-uri 'self'", "frame-ancestors 'self'"];
        if (! $request->is('admin', 'admin/*') && $this->ownersCode()) {
            return implode('; ', $always); // it may load scripts from anywhere: only super admins can add it, with their password
        }
        $scripts = array_filter([
            "'self'", "'nonce-{$this->nonce()}'", "'unsafe-hashes'", "'sha256-".base64_encode(hash('sha256', self::RETURN_FALSE, true))."'",
            config('services.google.client_id') ? 'https://accounts.google.com' : null,
            site('google_analytics') ? 'https://www.googletagmanager.com' : null,
            site('meta_pixel') ? 'https://connect.facebook.net' : null,
        ]);

        return implode('; ', [...$always, 'script-src '.implode(' ', $scripts), ...(site('meta_pixel') ? [] : ["form-action 'self'"])]); // the pixel sends forms to Facebook
    }

    /** JavaScript or HTML from Website > Custom code, or Google Tag Manager, whose tags are chosen on Google's side */
    private function ownersCode(): bool
    {
        return site('google_tag_manager')
            || (site('code_on') !== false && (site('code_js') || site('code_head') || site('code_body')));
    }
}
