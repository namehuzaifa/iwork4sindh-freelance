<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\UserActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** A client posts, edits, closes and reopens their own projects. */
class ManageProjectController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasProfile()) {
            return redirect()->route('client.profile.edit')->with('status', 'Complete your client profile first. Freelancers see it next to your project.');
        }

        return $this->form(new Project([
            'budget_type' => 'fixed', 'currency' => 'PKR', 'size' => 'small', 'duration' => 'under_1_month',
            'experience_level' => 'entry', 'commitment' => 'part_time', 'talent_scope' => 'worldwide',
        ]));
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        abort_unless($request->user()->hasProfile(), 403, 'Complete your client profile first.');
        $this->save($request, $project = $request->user()->projects()->make());
        UserActivity::record('project.posted', "Posted the project “{$project->title}” with a budget of {$project->budget_label}", $project);
        $request->session()->flash('status', 'Your project is live. Freelancers can find it now.');

        return response()->json(['redirect' => route('dashboard')]);
    }

    public function edit(Request $request, Project $project): View
    {
        $this->authorizeOwner($request, $project);
        $this->authorizeChange($project);

        return $this->form($project->load(['skills', 'category', 'attachments']));
    }

    public function update(ProjectRequest $request, Project $project): JsonResponse
    {
        $this->authorizeOwner($request, $project);
        $this->authorizeChange($project);
        $this->save($request, $project);
        UserActivity::record('project.updated', "Changed the project “{$project->title}”", $project);
        $request->session()->flash('status', 'Your changes are saved.');

        return response()->json(['redirect' => route('projects.show', $project)]);
    }

    public function close(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeOwner($request, $project);
        if ($project->isOpen()) {
            $project->forceFill(['status' => Project::CLOSED, 'closed_at' => now()])->save();
            $project->closePendingOffers();
            UserActivity::record('project.closed', ($project->isReserved() ? 'Cancelled the order' : 'Closed the project')." “{$project->title}”", $project);
        }

        return back()->with('status', $project->isReserved() ? 'Your order is cancelled.' : 'The project is closed. Freelancers no longer see it in search, and offers nobody answered can no longer be accepted.');
    }

    public function reopen(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeOwner($request, $project);
        if ($project->status === Project::CLOSED) {
            $project->forceFill(['status' => Project::OPEN, 'closed_at' => null])->save();
            UserActivity::record('project.reopened', "Opened the project “{$project->title}” again", $project);
        }

        return back()->with('status', 'The project is open again.');
    }

    private function authorizeChange(Project $project): void
    {
        abort_if($project->isHired(), 403, 'You hired a freelancer for this project, so it can no longer be changed.');
        abort_if($project->isReserved(), 403, 'You ordered this at a fixed price, so it cannot be changed. You can cancel it and order again.');
    }

    private function form(Project $project): View
    {
        return view('projects.form', [
            'project' => $project,
            'categories' => Category::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $project->category_id))
                ->orderBy('sort_order')->orderBy('name')
                ->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])->get(),
        ]);
    }

    private function save(ProjectRequest $request, Project $project): void
    {
        $data = $request->validated();
        // "Other": the days are kept, and the range they fall in, so the "Project length" filter finds the project
        $custom = $data['duration'] === 'custom';
        $data['duration_days'] = $custom ? (int) $data['duration_days'] : null;
        $data['duration'] = $custom ? Project::durationFor($data['duration_days']) : $data['duration'];
        $project->fill(Arr::except($data, ['category', 'skills', 'files', 'remove_files']));
        $project->category_id = Category::where('slug', $data['category'])->value('id');

        DB::transaction(function () use ($project, $data) {
            $project->save();
            $project->syncSkillNames($data['skills']);
            $project->attachments()->createMany(array_map(
                fn (UploadedFile $file) => ProjectAttachment::fromUpload($file, 'project-files'), $data['files'] ?? []
            ));
        });
        // After the save: a deleted file cannot be brought back if the save fails.
        $project->attachments()->whereKey($data['remove_files'] ?? [])->get()->each->delete();
    }

    /** Other people's projects "do not exist" here. A project an admin removed is locked for its owner too. */
    private function authorizeOwner(Request $request, Project $project): void
    {
        abort_unless($project->user_id === $request->user()->id, 404);
        abort_if($project->isRemoved(), 403, 'This project was removed by our team and cannot be changed.');
    }
}
