<?php

namespace App\Http\Controllers;

use App\Http\Requests\OfferRequest;
use App\Models\Conversation;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** A client sends an offer for a proposal; the freelancer accepts it (a contract starts) or declines it. */
class OfferController extends Controller
{
    public function create(Request $request, int $proposal): View|RedirectResponse
    {
        $proposal = $this->receivedProposal($request, $proposal);
        if ($problem = $this->cannotOffer($proposal)) {
            return redirect()->route('projects.proposals', ['project' => $proposal->project, 'proposal' => $proposal->id])->with('error', $problem);
        }

        // "Edit and send again": the form starts with the terms of an offer the freelancer declined or the client withdrew
        $from = $request->integer('from') ? $proposal->offers()->whereKey($request->integer('from'))->first() : null;

        return view('offers.create', [
            'proposal' => $proposal->load('freelancer.freelancerProfile'),
            'project' => $proposal->project,
            'from' => $from?->canBeRevised() ? $from : null,
        ]);
    }

    public function store(OfferRequest $request, int $proposal): JsonResponse
    {
        $proposal = $this->receivedProposal($request, $proposal);
        if ($problem = $this->cannotOffer($proposal)) {
            abort(422, $problem);
        }
        $data = $request->validated();
        $fixed = $data['budget_type'] === 'fixed';

        $offer = $proposal->project->offers()->make(Arr::except($data, ['agree', 'milestones']));
        $offer->milestones = $fixed ? array_map(fn ($m) => [
            'title' => trim($m['title']), 'amount' => round((float) $m['amount'], 2), 'due_on' => $m['due_on'] ?? null,
        ], array_values($data['milestones'])) : null;
        $offer->proposal()->associate($proposal);
        $offer->freelancer_id = $proposal->user_id;
        $offer->save();
        Conversation::forOffer($offer, $request->user());
        Notify::offerReceived($offer->setRelation('freelancer', $proposal->freelancer)->setRelation('project', $proposal->project->setRelation('client', $request->user())));

        $request->session()->flash('status', "Offer sent. The contract with {$proposal->freelancer->full_name} starts when they accept it.");

        return response()->json(['redirect' => route('offers.show', $offer)]);
    }

    /** For the client who sent it and the freelancer who received it. */
    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $offer = Offer::with(['project.client.clientProfile', 'freelancer.freelancerProfile', 'proposal.latestOffer', 'contract'])
            ->where(fn ($q) => $q->where('freelancer_id', $user->id)->orWhereHas('project', fn ($p) => $p->where('user_id', $user->id)))
            ->findOrFail($id);
        $conversation = Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first();
        if (! $conversation && $offer->isPending()) {
            $conversation = Conversation::forOffer($offer, $offer->project->client); // offers sent before the chat opened with them
        }
        $isClient = $offer->project->user_id === $user->id;

        return view('offers.show', [
            'offer' => $offer,
            'isClient' => $isClient,
            'conversation' => $conversation,
            // only the newest offer for a proposal can be sent again, and only while the project is hiring
            'canRevise' => $isClient && $offer->canBeRevised() && $offer->proposal?->latestOffer?->is($offer) && ! $this->cannotOffer($offer->proposal->setRelation('project', $offer->project)),
        ]);
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $offer = Offer::where('status', Offer::PENDING)->whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
        $offer->forceFill(['status' => Offer::WITHDRAWN, 'responded_at' => now()])->save();
        Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first()
            ?->note("{$request->user()->display_name} withdrew the offer “{$offer->title}”.");
        Notify::offerWithdrawn($offer->setRelation('project', $offer->project->setRelation('client', $request->user())));

        return back()->with('status', 'The offer was withdrawn. You can send a new one.');
    }

    public function accept(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $result = DB::transaction(function () use ($user, $id) {
            $offer = $user->offers()->lockForUpdate()->findOrFail($id);
            $project = Project::whereKey($offer->project_id)->lockForUpdate()->firstOrFail();
            if (! $offer->isPending()) {
                return 'This offer is no longer available.';
            }
            if (! $project->isOpen() || ! $project->isVisibleTo(null)) {
                return 'This project is no longer open, so the offer cannot be accepted.';
            }

            return $offer->setRelation('project', $project)->startContract();
        });

        if (is_string($result)) {
            return back()->with('error', $result);
        }
        Notify::offerAccepted($result->load(['client', 'freelancer']));

        return redirect()->route('contracts.show', $result)->with('status', 'You accepted the offer. The contract has started. Good luck with the work!');
    }

    public function decline(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $offer = $user->offers()->where('status', Offer::PENDING)->findOrFail($id);
        $data = $request->validateWithBag('decline', [
            'reason_code' => ['required', Rule::in(array_keys(Offer::DECLINE_REASONS))],
            'reason' => ['nullable', 'required_if:reason_code,other', 'string', 'max:250'],
        ], [
            'reason_code.*' => 'Please choose why you are declining, so the client can send a better offer.',
            'reason.required_if' => 'Please tell the client your reason.',
            'reason.max' => 'Please keep the reason under 250 characters.',
        ]);
        $details = Str::squish($data['reason'] ?? '');
        $reason = $data['reason_code'] === 'other' ? $details : Offer::DECLINE_REASONS[$data['reason_code']].($details !== '' ? ": {$details}" : '');
        $offer->forceFill(['status' => Offer::DECLINED, 'decline_reason' => Str::limit($reason, 297), 'responded_at' => now()])->save();
        Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first()
            ?->note("{$user->full_name} declined the offer “{$offer->title}”. Reason: {$offer->decline_reason}");
        Notify::offerDeclined($offer->setRelation('freelancer', $user));

        return redirect()->route('proposals', ['tab' => 'offers'])->with('status', 'You declined the offer. The client can send you a new one.');
    }

    /** A proposal for one of the client's own projects. */
    private function receivedProposal(Request $request, int $id): Proposal
    {
        return Proposal::received()->with(['project', 'freelancer'])
            ->whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }

    private function cannotOffer(Proposal $proposal): ?string
    {
        $project = $proposal->project;

        return match (true) {
            $project->isHired() => 'You already hired a freelancer for this project.',
            ! $project->isOpen() => 'This project is closed. Open it again before you send an offer.',
            ! $proposal->isActive() => 'This proposal is no longer active.',
            $proposal->offers()->where('status', Offer::PENDING)->exists() => 'An offer is already waiting for this freelancer.',
            default => null,
        };
    }
}
