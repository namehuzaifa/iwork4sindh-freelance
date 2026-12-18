<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Mail\Markdown;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        // Emails quote names and titles people typed: "[click](https://...)" must stay text, not become a link
        Markdown::withSecuredEncoding();
        // Behind Cloudflare or a load balancer: trust it, so limits per visitor see the visitor's address and not the proxy's
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}
