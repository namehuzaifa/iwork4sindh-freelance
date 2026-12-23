<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Contract;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProjectSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What everyone can see: "Find Work" and the project page. */
class ProjectController extends Controller
{
    public function index(Request $request, ProjectSearch $search): View
    {
        $filters = $search->filters($request);
        $user = $request->user();
        $hasMatches = $user?->isFreelancer() && $user->freelancerProfile;
        $sort = $hasMatches && $request->query('sort') !== 'recent' ? 'best' : 'recent';
        $query = $search->query($filters, $user);
        $categories = Category::active()->get();

        return view('projects.index', [
            'filters' => $filters,
            'active' => $search->active($filters, $categories),
            'counts' => $hasMatches ? $this->counts($user) : [],
            'sort' => $sort,
            'hasMatches' => $hasMatches,
            'categoryNames' => $categories->pluck('name', 'slug')->prepend('All categories', ''),
            'found' => $search->counts($filters, $categories, $user),
            'projects' => ($hasMatches && $sort === 'recent' ? $query->latest()->latest('id') : $search->bestFirst($query, $user))
                ->with(Project::CARD)->withCount(['proposals' => fn ($q) => $q->received()])->paginate(10)->withQueryString(),
        ]);
    }

    /** For the freelancer's card next to the list. */
    private function counts(User $user): array
    {
        $applied = $user->proposals()->where('status', '!=', Proposal::WITHDRAWN)->select('project_id');

        return [
            'proposals' => $user->proposals()->where('status', Proposal::ACTIVE)->whereHas('project', fn ($q) => $q->where('status', Project::OPEN))->count(),
            'invites' => $user->invitations()->where('status', Invitation::PENDING)->whereNotIn('project_id', $applied)->whereHas('project', fn ($q) => $q->open()->shownTo($user))->count(),
            'contracts' => Contract::of($user)->where('status', Contract::ACTIVE)->count(),
            'saved' => $user->savedProjects()->shownTo($user)->whereNotIn('projects.status', [Project::REMOVED, Project::HIRED])->whereHas('client', fn ($client) => $client->visible())->count(),
        ];
    }

    public function show(Request $request, Project $project): View|RedirectResponse
    {
        $user = $request->user();
        if (! $project->isVisibleTo($user)) {
            abort_unless($project->isHired() || ($project->isLive() && ! $project->isReserved()), 404);

            // An old link or bookmark, or a "Pakistan only" project
            return match (true) {
                $project->isHired() => redirect()->route('find-work')->with('status', 'That project is filled: the client hired a freelancer. Here are other projects.'),
                $user === null => redirect()->guest(route('login'))->with('status', 'This project is only for freelancers based in Pakistan. Log in to see it.'),
                default => redirect()->route('find-work')->with('status', 'That project is only for freelancers based in Pakistan. Here are other projects.'),
            };
        }

        $mine = $user?->isFreelancer() ? $user->proposals()->where('project_id', $project->id)->where('status', '!=', Proposal::WITHDRAWN)->first() : null;

        return view('projects.show', [
            'project' => $project->load([...Project::CARD, 'category', 'attachments', 'contract', 'service', 'forFreelancer']),
            'order' => $project->isReserved() && $project->isOpen() && $project->user_id === $user?->id ? $this->orderState($project) : null,
            'client' => $project->client,
            'own' => $project->user_id === $user?->id,
            'proposalCount' => $project->proposals()->received()->count(),
            'myProposal' => $mine,
            'invitation' => $user?->isFreelancer() && ! $mine ? $user->invitations()->where('project_id', $project->id)->where('status', Invitation::PENDING)->first() : null,
            'similar' => $project->isReserved() ? collect() : Project::open()->shownTo($user)->whereNull('for_freelancer_id')->whereKeyNot($project->id)->with(Project::CARD)
                ->orderByRaw('category_id = ? desc', [$project->category_id])->latest()->latest('id')->limit(2)->get(),
        ]);
    }

    /** What the client of an order waits for: [state, invitation, bid]. States: waiting, declined, withdrawn, answered. */
    private function orderState(Project $project): array
    {
        $bid = $project->proposals()->where('user_id', $project->for_freelancer_id)->first();
        $invitation = $project->invitations()->where('freelancer_id', $project->for_freelancer_id)->first();

        return [match (true) {
            $bid !== null => $bid->status === Proposal::WITHDRAWN ? 'withdrawn' : 'answered',
            $invitation?->isPending() => 'waiting',
            default => 'declined',
        }, $invitation, $bid];
    }

    /** Attachments are for signed-in people who can see the project, and for admins. */
    public function file(Request $request, ProjectAttachment $attachment): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $isAdmin = (bool) Auth::guard('admin')->user()?->is_active;
        abort_unless($isAdmin || $attachment->project->isVisibleTo($user), 404);
        if (! $isAdmin && ! $user) {
            return redirect()->guest(route('login'));
        }

        return $attachment->download($request->boolean('view'));
    }
}
