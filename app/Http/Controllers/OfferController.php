<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Offer;
use App\Models\Project;
use App\Models\UserActivity;
use App\Support\DeclineReason;
use App\Support\Identity;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        UserActivity::record('bid.offer_withdrawn', "Withdrew the offer “{$offer->title}”", $offer->project);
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
            if (! $project->isOpen() || ! $project->isLive()) {
                return 'This project is no longer open, so the offer cannot be accepted.';
            }
            if ($problem = Identity::cannotHire($project->client, $user, $user)) {
                return $problem;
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
        $offer->forceFill(['status' => Offer::DECLINED, 'decline_reason' => DeclineReason::from($request), 'responded_at' => now()])->save();
        Conversation::where('project_id', $offer->project_id)->where('freelancer_id', $offer->freelancer_id)->first()
            ?->note("{$user->full_name} declined the offer “{$offer->title}”. Reason: {$offer->decline_reason}");
        UserActivity::record('bid.offer_declined', "Declined the offer “{$offer->title}”. Reason: {$offer->decline_reason}", $offer->project);
        Notify::offerDeclined($offer->setRelation('freelancer', $user));

        return redirect()->route('proposals', ['tab' => 'offers'])->with('status', 'You declined the offer. Your proposal stays with the client, who can still accept it.');
    }
}
