<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalRequest;
use App\Models\Invitation;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\ProposalAttachment;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A freelancer sends, reads and withdraws proposals, and sees offers and invitations in one place. */
class ProposalController extends Controller
{
    public const TABS = ['offers' => 'Offers', 'invites' => 'Invitations', 'active' => 'Active proposals', 'archived' => 'Archived'];

    /** "Proposals & offers" */
    public function index(Request $request): View
    {
        $user = $request->user();
        $client = fn ($q) => $q->with('client.clientProfile');
        $applied = $user->proposals()->where('status', '!=', Proposal::WITHDRAWN)->select('project_id');

        $lists = [
            'offers' => $user->offers()->where('status', Offer::PENDING)->with(['project' => $client])->latest()->latest('id')->get(),
            'invites' => $user->invitations()->where('status', Invitation::PENDING)->whereNotIn('project_id', $applied)
                ->whereHas('project', fn ($q) => $q->open())->with(['project' => $client])->latest()->latest('id')->get(),
        ];
        $proposals = $user->proposals()->with(['project' => $client, 'latestOffer.contract'])->latest()->latest('id')->get();
        [$lists['active'], $lists['archived']] = $proposals->partition(fn (Proposal $p) => $p->isActive() && $p->project->isOpen());

        $tab = $request->query('tab');
        if (! array_key_exists($tab, self::TABS)) {
            $tab = collect(['offers', 'invites'])->first(fn ($key) => $lists[$key]->isNotEmpty()) ?? 'active';
        }

        return view('proposals.index', ['lists' => $lists, 'tab' => $tab]);
    }

    public function create(Request $request, Project $project): View|RedirectResponse
    {
        $user = $request->user();
        if ($sent = $this->sent($user, $project)) {
            return redirect()->route('proposals.show', $sent)->with('status', 'You already sent a proposal for this project.');
        }
        if ($problem = $this->cannotApply($user, $project)) {
            return redirect()->route('projects.show', $project)->with('error', $problem);
        }

        return view('proposals.create', [
            'project' => $project->load(['client.clientProfile', 'skills']),
            'invitation' => $user->invitations()->where('project_id', $project->id)->where('status', Invitation::PENDING)->first(),
        ]);
    }

    public function store(ProposalRequest $request, Project $project): JsonResponse
    {
        $user = $request->user();
        if ($problem = $this->cannotApply($user, $project)) {
            abort(422, $problem);
        }
        $data = $request->validated();

        [$old, $proposal] = DB::transaction(function () use ($user, $project, $data) {
            Project::whereKey($project->id)->lockForUpdate()->first(); // one proposal per freelancer, even with two clicks
            $old = $user->proposals()->where('project_id', $project->id)->first();
            abort_if($old && $old->status !== Proposal::WITHDRAWN, 422, 'You already sent a proposal for this project.');
            $old?->load('attachments')->delete(); // a withdrawn proposal makes room for a new one

            $proposal = $user->proposals()->make(Arr::except($data, ['files']));
            $proposal->project()->associate($project)->save();
            $proposal->attachments()->createMany(array_map(
                fn (UploadedFile $file) => ProposalAttachment::fromUpload($file, 'proposal-files'), $data['files'] ?? []
            ));

            return [$old, $proposal];
        });
        $old?->attachments->each->delete(); // the rows went with the old proposal; this removes the files
        Notify::proposalReceived($proposal->setRelation('project', $project->load('client'))->setRelation('freelancer', $user));

        $request->session()->flash('status', 'Your proposal has been sent. The client sees it together with your profile.');

        return response()->json(['redirect' => route('proposals', ['tab' => 'active'])]);
    }

    public function show(Request $request, int $id): View
    {
        return view('proposals.show', [
            'proposal' => $request->user()->proposals()->with(['project.client.clientProfile', 'attachments', 'latestOffer.contract'])->findOrFail($id),
        ]);
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $proposal = $request->user()->proposals()->where('status', Proposal::ACTIVE)->findOrFail($id);
        $data = $request->validate(['reason' => ['required', Rule::in(config('marketplace.withdraw_reasons'))]]);
        if ($proposal->offers()->where('status', Offer::PENDING)->exists()) {
            return back()->with('error', 'The client sent you an offer for this project. Accept or decline it first.');
        }
        $proposal->forceFill(['status' => Proposal::WITHDRAWN, 'withdraw_reason' => $data['reason'], 'withdrawn_at' => now()])->save();

        return redirect()->route('proposals', ['tab' => 'archived'])->with('status', 'Your proposal was withdrawn. The client no longer sees it.');
    }

    /** Files of a proposal: for the freelancer who sent it, the client of the project, and admins. */
    public function file(Request $request, ProposalAttachment $attachment): StreamedResponse
    {
        $proposal = $attachment->proposal;
        $user = $request->user();
        $allowed = (bool) Auth::guard('admin')->user()?->is_active
            || ($user && $proposal->user_id === $user->id)
            || ($user && $proposal->project->user_id === $user->id && $proposal->status !== Proposal::WITHDRAWN);
        abort_unless($allowed, 404);

        return $attachment->download();
    }

    private function sent(User $user, Project $project): ?Proposal
    {
        return $user->proposals()->where('project_id', $project->id)->where('status', '!=', Proposal::WITHDRAWN)->first();
    }

    private function cannotApply(User $user, Project $project): ?string
    {
        return match (true) {
            ! $project->isVisibleTo($user), ! $project->isOpen() => 'This project is no longer accepting proposals.',
            ! $project->acceptsFreelancersFrom($user->country_code) => 'The client is looking for freelancers based in Pakistan.',
            default => null,
        };
    }
}
