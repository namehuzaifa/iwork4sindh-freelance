<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Support\Site;
use App\Support\SiteForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Website > Site settings: name, logo, colours, fonts, texts and rules. config/site.php lists the fields. Super admins only. */
class SettingsController extends Controller
{
    public function edit(SiteForm $form, string $group = 'general'): View
    {
        abort_unless(config("site.groups.{$group}"), 404);

        return view('admin.settings.edit', ['group' => $group, 'groups' => config('site.groups'), 'form' => $form]);
    }

    public function update(Request $request, Site $site, SiteForm $form, string $group): RedirectResponse
    {
        abort_unless(config("site.groups.{$group}"), 404);
        $fields = $site->fields($group);
        $before = collect($fields)->map(fn ($field, $key) => $site->get($key))->all();
        $values = $form->read($request, $fields);
        $changed = array_filter($values, fn ($value, $key) => $value !== $before[$key], ARRAY_FILTER_USE_BOTH);
        if (! $changed) {
            return back()->with('status', 'Nothing was changed.');
        }
        $this->store($site, $form, $fields, $before, $changed);
        AdminActivity::record('settings.updated', $this->describe($group, $fields, $changed));

        return back()->with('status', 'Saved. The website shows it now.');
    }

    /** Back to how the site came. */
    public function reset(Site $site, SiteForm $form, string $group): RedirectResponse
    {
        abort_unless(config("site.groups.{$group}"), 404);
        $fields = $site->fields($group);
        $before = collect($fields)->map(fn ($field, $key) => $site->get($key))->all();
        $this->store($site, $form, $fields, $before, array_map(fn ($field) => $field[2], $fields));
        AdminActivity::record('settings.reset', 'Set “'.config("site.groups.{$group}")[0].'” back to the original values');

        return back()->with('status', 'The original values are back.');
    }

    private function store(Site $site, SiteForm $form, array $fields, array $before, array $values): void
    {
        $site->save($values);
        $form->deleteReplaced(array_filter($before, fn ($key) => $fields[$key][0] === 'image', ARRAY_FILTER_USE_KEY), $values);
        Cache::forget('sitemap.xml');
    }

    private function describe(string $group, array $fields, array $changed): string
    {
        return 'Changed '.config("site.groups.{$group}")[0].': '.implode(', ', array_map(fn ($key) => $fields[$key][1], array_keys($changed)));
    }
}
