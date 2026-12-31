<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalRequest;
use App\Models\Conversation;
use App\Models\Invitation;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\ProposalAttachment;
use App\Models\Service;
use App\Models\Undertaking;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\Identity;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A freelancer sends, reads, changes the terms of and withdraws proposals, and sees invitations in one place. */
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
                ->whereHas('project', fn ($q) => $q->open()->shownTo($user))->with(['project' => $client])->latest()->latest('id')->get(),
        ];
        $proposals = $user->proposals()->with(['project' => $client, 'latestOffer.contract'])->latest()->latest('id')->get();
        [$lists['active'], $lists['archived']] = $proposals->partition(fn (Proposal $p) => $p->isActive() && $p->project->isOpen());

        // Clients now accept bids directly; the tab stays only while an offer sent before that waits for an answer
        $tabs = $lists['offers']->isEmpty() ? array_diff_key(self::TABS, ['offers' => 1]) : self::TABS;
        $tab = $request->query('tab');
        if (! array_key_exists($tab, $tabs)) {
            $tab = collect(['offers', 'invites'])->first(fn ($key) => isset($tabs[$key]) && $lists[$key]->isNotEmpty()) ?? 'active';
        }

        return view('proposals.index', ['lists' => $lists, 'tab' => $tab, 'tabs' => $tabs]);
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
        if ($problem = Identity::cannotBid($user)) {
            $request->session()->put(IdentityController::NEXT, [route('proposals.create', $project), $project->title]);

            return redirect()->route('identity')->with('error', $problem);
        }

        return view('proposals.create', [
            'project' => $project->load(['client.clientProfile', 'skills']),
            'invitation' => $user->invitations()->where('project_id', $project->id)->where('status', Invitation::PENDING)->first(),
            'draft' => $project->isReserved() ? $this->draft($project) : [],
        ]);
    }

    /** An order is answered with what the package promised; the freelancer can still change it. */
    private function draft(Project $project): array
    {
        $package = $project->package;
        $has = [Service::daysLabel($package['days']).' delivery', Service::revisionsLabel($package['revisions']), ...$package['features']];

        return [
            'duration' => Proposal::durationFor($package['days']),
            'cover_letter' => "Hello {$project->client->display_name}! Thank you for your order. I can do this for the price of the {$package['name']} package.\n\nIt includes:\n"
                .implode("\n", array_map(fn ($line) => "- {$line}", $has)),
        ];
    }

    public function store(ProposalRequest $request, Project $project): JsonResponse
    {
        $user = $request->user();
        if ($problem = $this->cannotApply($user, $project) ?? Identity::cannotBid($user)) {
            abort(422, $problem);
        }
        $data = $request->validated();

        [$old, $proposal] = DB::transaction(function () use ($user, $project, $data, $request) {
            Project::whereKey($project->id)->lockForUpdate()->first(); // one proposal per freelancer, even with two clicks
            $old = $user->proposals()->where('project_id', $project->id)->first();
            abort_if($old && $old->status !== Proposal::WITHDRAWN, 422, 'You already sent a proposal for this project.');
            $old?->load('attachments')->delete(); // a withdrawn proposal makes room for a new one

            $proposal = $user->proposals()->make(Arr::except($data, ['files', 'payment', 'milestones', ...array_keys(Undertaking::rules())]) + ['milestones' => ProposalRequest::milestones($data)]);
            $proposal->project()->associate($project)->save();
            $proposal->undertaking()->save(Undertaking::by($user, $request));
            $proposal->attachments()->createMany(array_map(
                fn (UploadedFile $file) => ProposalAttachment::fromUpload($file, 'proposal-files'), $data['files'] ?? []
            ));

            return [$old, $proposal];
        });
        $old?->attachments->each->delete(); // the rows went with the old proposal; this removes the files
        UserActivity::record('bid.sent', "Sent a bid of {$proposal->amount_label} on “{$project->title}”", $proposal);
        Notify::proposalReceived($proposal->setRelation('project', $project->load('client'))->setRelation('freelancer', $user));

        $request->session()->flash('status', $project->isReserved()
            ? "Your answer is sent. The contract starts as soon as {$project->client->display_name} accepts it."
            : 'Your proposal has been sent. The client sees it together with your profile.');

        return response()->json(['redirect' => route('proposals', ['tab' => 'active'])]);
    }

    public function show(Request $request, int $id): View
    {
        return view('proposals.show', [
            'proposal' => $request->user()->proposals()->with(['project.client.clientProfile', 'attachments', 'latestOffer.contract', 'undertaking'])->findOrFail($id),
        ]);
    }

    /** "Change terms": a new price, milestones or timeline while the client has not hired yet. */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $proposal = $request->user()->proposals()->with('project.client.clientProfile')->findOrFail($id);
        if ($problem = $this->cannotChange($proposal)) {
            return redirect()->route('proposals.show', $proposal->id)->with('error', $problem);
        }

        return view('proposals.create', ['project' => $proposal->project, 'proposal' => $proposal, 'invitation' => null]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $proposal = $user->proposals()->with('project.client')->findOrFail($id);
        if ($problem = $this->cannotChange($proposal)) {
            abort(422, $problem);
        }
        $project = $proposal->project;
        $sign = $proposal->undertaking()->doesntExist(); // a bid from before the undertaking existed
        $validator = Validator::make(
            $request->all(),
            ProposalRequest::termsRules($project) + ($sign ? Undertaking::rules() : []),
            ProposalRequest::termsMessages() + Undertaking::messages(),
        );
        $validator->after(fn ($v) => ProposalRequest::checkMilestones($v, $request->all(), $project));
        $data = $validator->validate();

        // Locked, because the client may be accepting the old terms at this moment
        $changed = DB::transaction(function () use ($proposal, $data, $sign, $user, $request) {
            Proposal::whereKey($proposal->id)->lockForUpdate()->first();
            if ($problem = $this->cannotChange($proposal->refresh()->load('project.client'))) {
                abort(422, $problem);
            }
            if ($sign && $proposal->undertaking()->doesntExist()) {
                $proposal->undertaking()->save(Undertaking::by($user, $request));
            }
            $before = $proposal->termsKey();
            $proposal->fill(Arr::only($data, ['amount', 'currency', 'duration', 'start_date']) + ['milestones' => ProposalRequest::milestones($data)]);

            return $proposal->termsKey() !== $before && $proposal->save();
        });
        if (! $changed) {
            $request->session()->flash('status', 'Nothing changed: these are already your terms.');

            return response()->json(['redirect' => route('proposals.show', $proposal->id)]);
        }
        Conversation::where('project_id', $project->id)->where('freelancer_id', $user->id)->first()
            ?->note("{$user->full_name} changed the terms of the proposal: {$proposal->amount_label}, {$proposal->duration_label}.");
        UserActivity::record('bid.changed', "Changed the bid on “{$project->title}” to {$proposal->amount_label}", $proposal);
        Notify::proposalChanged($proposal->setRelation('freelancer', $user));
        $request->session()->flash('status', 'Your new terms were sent. The client sees them now and can accept them.');

        return response()->json(['redirect' => route('proposals.show', $proposal->id)]);
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $proposal = $request->user()->proposals()->where('status', Proposal::ACTIVE)->findOrFail($id);
        $data = $request->validate(['reason' => ['required', Rule::in(config('marketplace.withdraw_reasons'))]]);
        if ($proposal->offers()->where('status', Offer::PENDING)->exists()) {
            return back()->with('error', 'The client sent you an offer for this project. Accept or decline it first.');
        }
        $proposal->forceFill(['status' => Proposal::WITHDRAWN, 'withdraw_reason' => $data['reason'], 'withdrawn_at' => now()])->save();
        UserActivity::record('bid.withdrawn', "Withdrew the bid on “{$proposal->project->title}”. Reason: {$data['reason']}", $proposal);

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

        return $attachment->download($request->boolean('view'));
    }

    private function cannotChange(Proposal $proposal): ?string
    {
        return match (true) {
            ! $proposal->isActive() => 'This proposal can no longer be changed.',
            ! $proposal->project->isOpen() => 'This project is no longer open.',
            $proposal->offers()->where('status', Offer::PENDING)->exists() => 'The client sent you an offer for this project. Accept or decline it first.',
            default => null,
        };
    }

    private function sent(User $user, Project $project): ?Proposal
    {
        return $user->proposals()->where('project_id', $project->id)->where('status', '!=', Proposal::WITHDRAWN)->first();
    }

    private function cannotApply(User $user, Project $project): ?string
    {
        return match (true) {
            ! $project->isLive(), ! $project->isOpen() => 'This project is no longer accepting proposals.',
            $project->isReserved() && $project->for_freelancer_id !== $user->id => 'The client ordered this from another freelancer.',
            ! $project->acceptsFreelancersFrom($user->country_code) => 'This project is only for freelancers based in Pakistan.',
            default => null,
        };
    }
}
