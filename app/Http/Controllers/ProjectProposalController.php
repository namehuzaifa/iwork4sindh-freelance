<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Proposal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A client reads the proposals for one of their projects, shortlists and archives them. */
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
            'current' => $current?->load(['attachments', 'freelancer.freelancerProfile.skills']),
        ]);
    }

    public function shortlist(Request $request, int $id): RedirectResponse
    {
        $proposal = $this->received($request, $id);
        $proposal->forceFill(['shortlisted_at' => $proposal->shortlisted_at ? null : now()])->save();

        return back()->with('status', $proposal->shortlisted_at ? 'Added to your shortlist.' : 'Removed from your shortlist.');
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        $proposal = $this->received($request, $id);
        $proposal->forceFill(['archived_at' => $proposal->archived_at ? null : now()])->save();

        return redirect()->route('projects.proposals', ['project' => $proposal->project, 'tab' => $proposal->archived_at ? 'archived' : null, 'proposal' => $proposal->id])
            ->with('status', $proposal->archived_at ? 'Proposal archived. The freelancer is not told.' : 'Proposal moved back to your list.');
    }

    /** A proposal for one of the client's own projects. */
    private function received(Request $request, int $id): Proposal
    {
        return Proposal::received()->whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }
}
