<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Support\Seo;
use App\Support\Site;
use App\Support\SiteForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Website > SEO: search engines, statistics, and the title and description of every page. Super admins only. */
class SeoController extends Controller
{
    /** The two lists of pages: setting => [what Seo knows, their defaults] */
    private const LISTS = ['seo_pages' => 'pages', 'seo_templates' => 'templates'];

    public function edit(SiteForm $form): View
    {
        return view('admin.settings.seo', ['form' => $form, 'pages' => Seo::pages(), 'templates' => Seo::templates()]);
    }

    public function update(Request $request, Site $site, SiteForm $form): RedirectResponse
    {
        $fields = $site->fields('seo');
        $before = collect($fields)->map(fn ($field, $key) => $site->get($key))->all();
        $request->validate([
            '*.*.title' => ['nullable', 'string', 'max:150'],
            '*.*.description' => ['nullable', 'string', 'max:400'],
        ], [], ['*.*.title' => 'title', '*.*.description' => 'description']);

        $values = $form->read($request, $fields);
        foreach (self::LISTS as $key => $list) {
            $values[$key] = $this->pages((array) $request->input($list), config("site.{$key}"));
            $before[$key] = $site->get($key);
        }
        $changed = array_filter($values, fn ($value, $key) => $value !== $before[$key], ARRAY_FILTER_USE_BOTH);
        if (! $changed) {
            return back()->with('status', 'Nothing was changed.');
        }
        $site->save($changed);
        $form->deleteReplaced(['share_image' => $before['share_image']], $changed);
        Cache::forget('sitemap.xml');
        AdminActivity::record('settings.updated', 'Changed SEO: '.implode(', ', array_map(fn ($key) => $fields[$key][1] ?? ($key === 'seo_pages' ? 'titles of pages' : 'titles of profiles and projects'), array_keys($changed))));

        return back()->with('status', 'Saved. Search engines notice it the next time they visit, often after a few days.');
    }

    /**
     * Only what differs from the original is saved. In the form "." of a route name is "-", because "." has a meaning in field names.
     *
     * @return array<string, array>|null route => [title, description, index]
     */
    private function pages(array $sent, array $defaults): ?array
    {
        $pages = [];
        foreach ($defaults as $route => [, $title, $description]) {
            $row = (array) ($sent[str_replace('.', '-', $route)] ?? []);
            $new = array_filter(['title' => trim((string) ($row['title'] ?? '')), 'description' => trim((string) ($row['description'] ?? ''))]);
            $new = array_diff_assoc($new, ['title' => $title, 'description' => $description]);
            if (array_key_exists('index', $row) && ! $row['index']) {
                $new['index'] = false;
            }
            if ($new) {
                $pages[$route] = $new;
            }
        }

        return $pages ?: null;
    }
}
