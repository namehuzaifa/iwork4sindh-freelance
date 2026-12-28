<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\Project;
use App\Models\Proposal;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        return view('admin.projects.index', [
            'categories' => Category::orderBy('sort_order')->get(['id', 'name']),
            'projects' => Project::with(['client.clientProfile', 'category', 'contract.freelancer.freelancerProfile'])->withCount(['proposals' => fn ($q) => $q->where('status', '!=', Proposal::WITHDRAWN)])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn ($q) => $q->whereAny(['title', 'description'], 'like', $like)
                        ->orWhereHas('client', fn ($client) => $client->where('email', 'like', $like)
                            ->orWhereHas('clientProfile', fn ($profile) => $profile->where('display_name', 'like', $like)))
                        ->orWhereHas('contract.freelancer', fn ($freelancer) => UserController::search($freelancer, $search)));
                })
                ->when(array_key_exists($status, Project::STATUSES), fn ($q) => $q->where('status', $status))
                ->when($status === 'featured', fn ($q) => $q->where('is_featured', true))
                ->when((int) $request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
                ->when((int) $request->query('client'), fn ($q, $id) => $q->where('user_id', $id))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Project $project): View
    {
        return view('admin.projects.show', [
            'project' => $project->load(['client.clientProfile', 'category', 'skills', 'attachments', 'contract.freelancer'])
                ->loadCount(['savedBy', 'proposals' => fn ($q) => $q->where('status', '!=', 'withdrawn'), 'invitations']),
            'bids' => $project->proposals()->with('freelancer.freelancerProfile')->latest('id')->limit(100)->get(),
            'invitations' => $project->invitations()->with('freelancer')->latest('id')->limit(100)->get(),
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $project)->latest('id')->limit(20)->get(),
        ]);
    }

    /** Hides a project that breaks the rules. The client sees the reason. */
    public function remove(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($project->isRemoved()) {
            return back()->with('error', 'This project is already removed.');
        }
        $project->forceFill(['status' => Project::REMOVED, 'removed_reason' => $data['reason'], 'removed_at' => now(), 'is_featured' => false])->save();
        $project->closePendingOffers();
        AdminActivity::record('project.removed', "Removed project “{$project->title}”. Reason: {$data['reason']}", $project);
        Notify::projectRemoved($project, $data['reason']);

        return back()->with('status', 'The project is removed from the website. The client can see the reason.');
    }

    /** Back to what it was: a project the client had closed stays closed, a project with a contract stays hired. */
    public function restore(Project $project): RedirectResponse
    {
        if (! $project->isRemoved()) {
            return back()->with('error', 'This project is not removed.');
        }
        $project->forceFill([
            'status' => match (true) {
                $project->contract()->exists() => Project::HIRED,
                (bool) $project->closed_at => Project::CLOSED,
                default => Project::OPEN,
            },
            'removed_reason' => null, 'removed_at' => null,
        ])->save();
        AdminActivity::record('project.restored', "Restored project “{$project->title}”", $project);

        return back()->with('status', 'The project is back on the website.');
    }

    public function feature(Request $request, Project $project): RedirectResponse
    {
        $featured = $request->validate(['featured' => ['required', 'boolean']])['featured'];
        if ($featured && ! $project->isOpen()) {
            return back()->with('error', 'Only open projects can be featured.');
        }
        $project->forceFill(['is_featured' => $featured])->save();
        AdminActivity::record($featured ? 'project.featured' : 'project.unfeatured', ($featured ? 'Featured' : 'Stopped featuring')." project “{$project->title}”", $project);

        return back()->with('status', $featured ? 'The project is featured now.' : 'The project is no longer featured.');
    }
}
