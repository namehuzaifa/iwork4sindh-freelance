<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\Skill;
use App\Services\ProfileStrength;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** People can type any skill. New ones wait here until an admin approves, renames or merges them. */
class SkillController extends Controller
{
    public function __construct(private ProfileStrength $strength) {}

    public function index(Request $request): View
    {
        $pending = Skill::where('is_approved', false)->count();
        $tab = in_array($request->query('tab'), ['pending', 'approved'], true) ? $request->query('tab') : ($pending ? 'pending' : 'approved');
        $search = trim((string) $request->query('q'));
        $category = (int) $request->query('category');

        return view('admin.skills', [
            'tab' => $tab,
            'pending' => $pending,
            'approved' => Skill::approved()->count(),
            'categories' => Category::orderBy('sort_order')->get(['id', 'name']),
            'skills' => Skill::with('categories:id,name')->withCount(['freelancers', 'projects'])
                ->where('is_approved', $tab === 'approved')
                ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->when($category, fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereKey($category)))
                ->orderByRaw('freelancers_count + projects_count desc')->orderBy('name')
                ->paginate(30)->withQueryString(),
            'names' => Skill::approved()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $skill = Skill::create(['name' => $data['name'], 'is_approved' => true]);
        $skill->categories()->sync($data['categories'] ?? []);
        AdminActivity::record('skill.created', "Added skill “{$skill->name}”", $skill);

        return back()->with('status', 'Skill added.');
    }

    /** Saving a waiting skill also approves it. */
    public function update(Request $request, Skill $skill): RedirectResponse
    {
        $data = $this->validated($request, $skill);
        $wasPending = ! $skill->is_approved;
        $skill->update(['name' => $data['name'], 'is_approved' => true]);
        $skill->categories()->sync($data['categories'] ?? []);
        AdminActivity::record($wasPending ? 'skill.approved' : 'skill.updated', ($wasPending ? 'Approved' : 'Changed')." skill “{$skill->name}”", $skill);

        return back()->with('status', $wasPending ? 'Skill approved. It is now suggested to everyone.' : 'Skill saved.');
    }

    /** Moves every freelancer and project with this skill to another one, e.g. "Larvel" → "Laravel". */
    public function merge(Request $request, Skill $skill): RedirectResponse
    {
        $name = Str::squish((string) $request->validate(['into' => ['required', 'string', 'max:60']])['into']);
        $target = Skill::approved()->where('name', $name)->first();
        if (! $target || $target->is($skill)) {
            throw ValidationException::withMessages(['into' => 'Choose a different, approved skill from the list.']);
        }

        $this->withAffectedProfiles($skill, function () use ($skill, $target) {
            foreach (['freelancer_skill' => 'freelancer_profile_id', 'project_skill' => 'project_id'] as $table => $owner) {
                $has = DB::table($table)->where('skill_id', $target->id)->pluck($owner);
                DB::table($table)->where('skill_id', $skill->id)->whereNotIn($owner, $has)->update(['skill_id' => $target->id]);
            }
            $skill->delete(); // whoever had both keeps the target
        });
        AdminActivity::record('skill.merged', "Merged skill “{$skill->name}” into “{$target->name}”", $target);

        return back()->with('status', "“{$skill->name}” is now “{$target->name}” everywhere.");
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        $this->withAffectedProfiles($skill, fn () => $skill->delete());
        AdminActivity::record('skill.deleted', "Deleted skill “{$skill->name}”");

        return back()->with('status', 'Skill deleted.');
    }

    /** Profile strength depends on the number of skills, so it is recalculated afterwards. */
    private function withAffectedProfiles(Skill $skill, callable $change): void
    {
        $ids = $skill->freelancers()->pluck('freelancer_profiles.id');
        DB::transaction($change);
        FreelancerProfile::whereKey($ids)->lazyById(200)->each(fn (FreelancerProfile $profile) => $this->strength->refresh($profile));
    }

    private function validated(Request $request, ?Skill $skill = null): array
    {
        $request->merge(['name' => Str::squish((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('skills')->ignore($skill?->id)],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')],
        ], ['name.unique' => 'A skill with this name already exists. Use “Merge” to join the two.']);
    }
}
