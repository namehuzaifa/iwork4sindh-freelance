<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Site;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Mail\Markdown;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $singletons = [Site::class => Site::class];

    public function boot(Site $site): void
    {
        $site->apply(); // website settings from the admin panel
        Paginator::defaultView('partials.pagination');
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        // Emails quote names and titles people typed: "[click](https://...)" must stay text, not become a link
        Markdown::withSecuredEncoding();
        // Online status: signing in shows a person online at once, signing out offline at once (User::isOnline)
        Event::listen(function (Login $event) {
            if ($event->user instanceof User) {
                User::whereKey($event->user->id)->update(['last_seen_at' => now()]);
            }
        });
        Event::listen(function (Logout $event) {
            if ($event->user instanceof User) {
                User::whereKey($event->user->id)->update(['last_seen_at' => now(), 'signed_out_at' => now()]);
            }
        });
        // Behind Cloudflare or a load balancer: trust it, so limits per visitor see the visitor's address and not the proxy's
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}
