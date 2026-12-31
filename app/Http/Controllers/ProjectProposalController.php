<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Undertaking;
use App\Models\UserActivity;
use App\Support\Identity;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * A client reads the proposals for one of their projects, shortlists and archives them, messages a freelancer,
 * and hires by accepting a bid as it is: the contract starts with the freelancer's own terms.
 */
class ProjectProposalController extends Controller
{
    public const TABS = ['all' => 'All proposals', 'shortlisted' => 'Shortlisted', 'archived' => 'Archived'];

    public function index(Request $request, Project $project): View
    {
        abort_unless($project->user_id === $request->user()->id, 404);
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';
        $received = fn () => $project->proposals()->received();

        $proposals = $received()
            ->when($tab === 'archived', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($tab === 'shortlisted', fn ($q) => $q->whereNotNull('shortlisted_at'))
            ->with(['freelancer.freelancerProfile', 'latestOffer'])
            ->orderByRaw("proposals.status = 'hired' desc")->latest()->latest('id')->get();

        $current = $proposals->firstWhere('id', (int) $request->query('proposal')) ?? $proposals->first();
        if ($current && ! $current->viewed_at) {
            $current->forceFill(['viewed_at' => now()])->save(); // the freelancer sees "Viewed by client"
        }

        return view('proposals.review', [
            'project' => $project->load('contract'),
            'tab' => $tab,
            'counts' => [
                'all' => $received()->whereNull('archived_at')->count(),
                'shortlisted' => $received()->whereNull('archived_at')->whereNotNull('shortlisted_at')->count(),
                'archived' => $received()->whereNotNull('archived_at')->count(),
            ],
            'proposals' => $proposals,
            'current' => $current?->load(['attachments', 'freelancer.freelancerProfile.skills', 'undertaking']),
            'unverified' => $current ? Identity::missingToHire($request->user(), $current->freelancer) : null,
            'chat' => $current ? Conversation::where('project_id', $project->id)->where('freelancer_id', $current->user_id)->whereNotNull('contract_id')->first() : null,
        ]);
    }

    /** "Accept bid": the client signs the undertaking and the contract starts with the terms they saw on the page. */
    public function accept(Request $request, int $id): RedirectResponse
    {
        $client = $request->user();
        $proposal = $this->received($request, $id);
        $request->validate(Undertaking::rules(), Undertaking::messages());
        $seen = (string) $request->input('terms');

        $result = DB::transaction(function () use ($proposal, $client, $seen, $request) {
            $project = Project::whereKey($proposal->project_id)->lockForUpdate()->firstOrFail();
            $proposal = Proposal::received()->with('freelancer')->lockForUpdate()->findOrFail($proposal->id)->setRelation('project', $project);
            $problem = match (true) {
                $project->isHired() => 'You already hired a freelancer for this project.',
                ! $project->isOpen() || ! $project->isLive() => 'This project is closed. Open it again from your dashboard to hire.',
                ! $proposal->isActive() => 'This proposal is no longer active.',
                $proposal->termsKey() !== $seen => "{$proposal->freelancer->first_name} has just changed the terms. Please check the new terms, then accept again.",
                default => Identity::cannotHire($client, $proposal->freelancer, $client),
            };
            if ($problem) {
                return $problem;
            }
            $offer = $proposal->toOffer();
            $offer->save();

            $contract = $offer->setRelation('project', $project)->setRelation('freelancer', $proposal->freelancer)->startContract($client);
            $contract->undertakings()->save(Undertaking::by($client, $request));

            return $contract;
        });

        if (is_string($result)) {
            return redirect()->route('projects.proposals', ['project' => $proposal->project, 'proposal' => $proposal->id])->with('error', $result);
        }
        Notify::proposalAccepted($result->load(['client', 'freelancer']));

        return redirect()->route('contracts.show', $result)->with('status', "You hired {$result->freelancer->full_name}! The contract has started.");
    }

    /** "Ask to verify": the client wants to hire, only the freelancer's identity check is missing. */
    public function askIdentity(Request $request, int $id): RedirectResponse
    {
        $proposal = $this->received($request, $id)->load(['project.client', 'freelancer']);
        if ($proposal->isActive() && Identity::missingToHire($proposal->project->client, $proposal->freelancer) === 'freelancer') {
            Notify::identityNeeded($proposal);
        }

        return back()->with('status', "We told {$proposal->freelancer->first_name} that you want to accept the bid.");
    }

    public function shortlist(Request $request, int $id): RedirectResponse
    {
        $proposal = $this->received($request, $id);
        $proposal->forceFill(['shortlisted_at' => $proposal->shortlisted_at ? null : now()])->save();
        UserActivity::record('bid.shortlisted', ($proposal->shortlisted_at ? 'Shortlisted' : 'Removed from the shortlist')." the bid of {$proposal->freelancer->full_name} on “{$proposal->project->title}”", $proposal);

        return back()->with('status', $proposal->shortlisted_at ? 'Added to your shortlist.' : 'Removed from your shortlist.');
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        $proposal = $this->received($request, $id);
        $proposal->forceFill(['archived_at' => $proposal->archived_at ? null : now()])->save();
        UserActivity::record('bid.archived', ($proposal->archived_at ? 'Archived' : 'Took back from the archive')." the bid of {$proposal->freelancer->full_name} on “{$proposal->project->title}”", $proposal);

        return redirect()->route('projects.proposals', ['project' => $proposal->project, 'tab' => $proposal->archived_at ? 'archived' : null, 'proposal' => $proposal->id])
            ->with('status', $proposal->archived_at ? 'Proposal archived. The freelancer is not told.' : 'Proposal moved back to your list.');
    }

    /** A proposal for one of the client's own projects. */
    private function received(Request $request, int $id): Proposal
    {
        return Proposal::received()->whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }
}
