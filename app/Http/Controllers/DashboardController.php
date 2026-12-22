<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\FreelancerProfile;
use App\Models\Invitation;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProfileStrength;
use App\Services\ProjectSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProfileStrength $strength, ProjectSearch $search): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasProfile()) {
            return redirect()->route($user->isFreelancer() ? 'freelancer.profile.create' : 'client.profile.edit');
        }

        return $user->isFreelancer() ? $this->freelancer($request, $user, $strength, $search) : $this->client($request, $user);
    }

    private function freelancer(Request $request, User $user, ProfileStrength $strength, ProjectSearch $search): View
    {
        $applied = $user->proposals()->where('status', '!=', Proposal::WITHDRAWN)->select('project_id');

        return view('freelancer.dashboard', [
            'user' => $user,
            'welcome' => $request->boolean('welcome'),
            'strength' => $strength->for($user->freelancerProfile),
            'counts' => [
                'proposals' => $user->proposals()->where('status', Proposal::ACTIVE)->whereHas('project', fn ($q) => $q->where('status', Project::OPEN))->count(),
                'offers' => $user->offers()->where('status', Offer::PENDING)->count(),
                'invites' => $user->invitations()->where('status', Invitation::PENDING)->whereNotIn('project_id', $applied)->whereHas('project', fn ($q) => $q->open())->count(),
                'contracts' => Contract::of($user)->where('status', Contract::ACTIVE)->count(),
            ],
            'contracts' => $this->activeContracts($user),
            // Approved milestones per currency: the site takes no payments, so this is work the clients accepted
            'earnings' => Milestone::join('contracts', 'contracts.id', '=', 'milestones.contract_id')
                ->where('contracts.freelancer_id', $user->id)->where('milestones.status', Milestone::APPROVED)
                ->groupBy('contracts.currency')->selectRaw('contracts.currency, sum(milestones.amount) as total')
                ->pluck('total', 'currency')->sortDesc(),
            'matches' => $search->bestFirst(Project::open()->whereNotIn('id', $applied), $user)->with(Project::CARD)->limit(3)->get(),
        ]);
    }

    private function client(Request $request, User $user): View
    {
        $counts = $user->projects()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tab = in_array($request->query('tab'), ['progress', 'closed'], true) ? $request->query('tab') : 'open';
        $received = fn ($q) => $q->received()->whereNull('archived_at');

        return view('client.dashboard', [
            'user' => $user,
            'tab' => $tab,
            'counts' => [
                'open' => (int) $counts->get(Project::OPEN, 0),
                'closed' => (int) $counts->get(Project::CLOSED, 0) + (int) $counts->get(Project::REMOVED, 0),
                'posted' => $counts->sum(),
                'proposals' => Proposal::where($received)->whereHas('project', fn ($q) => $q->where('user_id', $user->id)->where('status', Project::OPEN))->count(),
                'progress' => Contract::of($user)->where('status', Contract::ACTIVE)->count(),
            ],
            'projects' => $tab === 'progress' ? null : $user->projects()
                ->whereIn('status', $tab === 'open' ? [Project::OPEN] : [Project::CLOSED, Project::REMOVED])
                ->withCount(['proposals' => $received, 'proposals as shortlisted_count' => fn ($q) => $received($q)->whereNotNull('shortlisted_at')])
                ->latest()->latest('id')->paginate(10)->withQueryString(),
            'contracts' => $tab === 'progress' ? $this->activeContracts($user) : collect(),
            'welcome' => $request->boolean('welcome'),
            'declined' => $this->declinedOffers($user),
            'recommended' => FreelancerProfile::whereHas('user', fn ($q) => $q->visible())
                ->with('user')->where('availability', '!=', 'unavailable')->orderByDesc('strength')->latest('id')->limit(3)->get(),
        ]);
    }

    /** Offers freelancers said no to lately, while the client can still change them and send them again. */
    private function declinedOffers(User $user)
    {
        return Offer::where('status', Offer::DECLINED)->where('responded_at', '>=', now()->subDays(30))
            ->whereHas('project', fn ($q) => $q->where('user_id', $user->id)->where('status', Project::OPEN))
            ->with(['freelancer', 'proposal.latestOffer'])->latest('responded_at')->limit(10)->get()
            ->filter(fn (Offer $offer) => $offer->proposal?->isActive() && $offer->proposal->latestOffer?->is($offer))
            ->take(3)->values();
    }

    private function activeContracts(User $user)
    {
        return Contract::of($user)->where('status', Contract::ACTIVE)
            ->with(['project', 'client.clientProfile', 'freelancer', 'milestones'])->latest()->latest('id')->limit(20)->get();
    }
}
