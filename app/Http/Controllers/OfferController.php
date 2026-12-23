<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Offer;
use App\Models\Project;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Offers clients sent before bids were accepted directly. They keep working: the freelancer accepts one (a contract
 * starts) or declines it, and the client can take it back. New contracts start from ProjectProposalController::accept.
 */
class OfferController extends Controller
{
    /** For the client who sent it and the freelancer who received it. */
    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $offer = Offer::with(['project.client.clientProfile', 'freelancer.freelancerProfile', 'proposal.latestOffer', 'contract'])
            ->where(fn ($q) => $q->where('freelancer_id', $user->id)->orWhereHas('project', fn ($p) => $p->where('user_id', $user->id)))
            ->findOrFail($id);
        $conversation = Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)
            ->whereNotNull('contract_id')->first(); // the chat opens with the contract
        $isClient = $offer->project->user_id === $user->id;

        return view('offers.show', [
            'offer' => $offer,
            'isClient' => $isClient,
            'conversation' => $conversation,
        ]);
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $offer = Offer::where('status', Offer::PENDING)->whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
        $offer->forceFill(['status' => Offer::WITHDRAWN, 'responded_at' => now()])->save();
        Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first()
            ?->note("{$request->user()->display_name} withdrew the offer “{$offer->title}”.");
        Notify::offerWithdrawn($offer->setRelation('project', $offer->project->setRelation('client', $request->user())));

        return back()->with('status', 'The offer was withdrawn. You can still accept the freelancer’s bid from the proposals page.');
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
            'reason_code.*' => 'Please choose why you are declining, so the client knows.',
            'reason.required_if' => 'Please tell the client your reason.',
            'reason.max' => 'Please keep the reason under 250 characters.',
        ]);
        $details = Str::squish($data['reason'] ?? '');
        $reason = $data['reason_code'] === 'other' ? $details : Offer::DECLINE_REASONS[$data['reason_code']].($details !== '' ? ": {$details}" : '');
        $offer->forceFill(['status' => Offer::DECLINED, 'decline_reason' => Str::limit($reason, 297), 'responded_at' => now()])->save();
        Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first()
            ?->note("{$user->full_name} declined the offer “{$offer->title}”. Reason: {$offer->decline_reason}");
        Notify::offerDeclined($offer->setRelation('freelancer', $user));

        return redirect()->route('proposals', ['tab' => 'offers'])->with('status', 'You declined the offer. Your proposal stays with the client, who can still accept it.');
    }
}
