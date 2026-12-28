<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** For search engines: robots.txt and a sitemap of the public pages, open projects and public profiles. */
class SitemapController extends Controller
{
    public function robots(): Response
    {
        // Pages that should stay out of search engines say so themselves (noindex); a page that is blocked here could not say it
        $extra = array_filter(array_map('trim', preg_split('/\R/', (string) site('robots_extra'))));
        $lines = ['User-agent: *', 'Disallow: /admin', 'Disallow: /locations/', ...$extra, '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = collect(['home', 'find-work', 'find-talent', 'services', 'guide', 'faq', 'contact', 'terms', 'privacy'])
                ->filter(fn (string $name) => Seo::isIndexed($name) && ($name !== 'services' || site('services_page')))
                ->map(fn (string $name) => [route($name), null]);

            $urls = ! Seo::isIndexed('projects.show') ? $urls : $urls->concat(Project::open()->shownTo(null)->latest('id')->limit(5000)->get(['slug', 'updated_at'])
                ->map(fn (Project $p) => [route('projects.show', $p->slug), $p->updated_at]));

            $urls = ! Seo::isIndexed('services.show') ? $urls : $urls->concat(Service::listed(null)->latest('id')->limit(5000)->get(['id', 'slug', 'updated_at'])
                ->map(fn (Service $s) => [$s->url, $s->updated_at]));

            $urls = ! Seo::isIndexed('freelancers.show') ? $urls : $urls->concat(User::visible()->where('role', User::FREELANCER)->whereHas('freelancerProfile', fn ($q) => $q->listed(null))
                ->latest('id')->limit(5000)->get(['id', 'role', 'slug', 'updated_at'])
                ->map(fn (User $u) => [$u->profile_url, $u->updated_at]));

            $urls = ! Seo::isIndexed('clients.show') ? $urls : $urls->concat(User::visible()->where('role', User::CLIENT)->whereHas('clientProfile', fn ($q) => $q->whereNotNull('completed_at'))
                ->latest('id')->limit(5000)->get(['id', 'role', 'slug', 'updated_at'])
                ->map(fn (User $u) => [$u->profile_url, $u->updated_at]));

            $rows = $urls->map(fn (array $url) => '<url><loc>'.e($url[0]).'</loc>'.($url[1] ? '<lastmod>'.$url[1]->toDateString().'</lastmod>' : '').'</url>');

            return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n".$rows->implode("\n")."\n</urlset>\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
