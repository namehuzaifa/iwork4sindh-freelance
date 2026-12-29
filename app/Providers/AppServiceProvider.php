<?php

namespace App\Providers;

use App\Models\User;
use App\Models\UserActivity;
use App\Support\Csp;
use App\Support\Site;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $singletons = [Site::class => Site::class, Csp::class => Csp::class];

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
                $event->user->last_login_at // empty the first time: the end of signing up
                    ? UserActivity::record('account.logged_in', 'Logged in'.(request()->routeIs('google.store') ? ' with Google' : ''), user: $event->user)
                    : UserActivity::record('account.signed_up', "Signed up as a {$event->user->role}".($event->user->google_id ? ' with Google' : ''), user: $event->user);
            }
        });
        Event::listen(function (Logout $event) {
            if ($event->user instanceof User) {
                User::whereKey($event->user->id)->update(['last_seen_at' => now(), 'signed_out_at' => now()]);
                UserActivity::record('account.logged_out', 'Logged out', user: $event->user);
            }
        });
        // Behind Cloudflare or a load balancer: trust it, so limits per visitor see the visitor's address and not the proxy's
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
            TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO); // not the host: visitors can make that one up
        }
        $this->linksToThisSite();
    }

    /**
     * Links follow the address the browser asked for, which a sender can make up. A password email asked for with a false one
     * would lead to another website, so links then use APP_URL.
     */
    private function linksToThisSite(): void
    {
        $url = (string) config('app.url');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! $this->app->isProduction() || ! str_starts_with($url, 'https://') || ! $host) {
            return;
        }
        $asked = strtolower($this->app['request']->getHost());
        if ($asked !== $host && $asked !== "www.{$host}") {
            URL::useOrigin($url);
        }
    }
}
