<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Conversation;
use App\Models\Review;
use App\Models\User;
use App\Services\EndContract;
use App\Support\Notify;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Contracts of the signed-in person. The page of one contract is its project workspace. */
class ContractController extends Controller
{
    public const TABS = ['ms' => 'Milestones', 'files' => 'Files', 'act' => 'Activity', 'terms' => 'Contract terms'];

    public function index(Request $request): View
    {
        $contracts = Contract::of($request->user())->with(['project', 'client.clientProfile', 'freelancer', 'milestones'])->latest()->latest('id')->get();

        return view('contracts.index', ['contracts' => $contracts->groupBy(fn (Contract $c) => $c->status === Contract::ACTIVE ? 'active' : 'ended')]);
    }

    public function show(Request $request, int $id, EndContract $end): View
    {
        $user = $request->user();
        if ($due = Contract::of($user)->dueToEnd()->find($id)) {
            $end->run($due); // its day has come and the hourly job has not run yet
        }
        $contract = Contract::of($user)->with([
            'project', 'client.clientProfile', 'freelancer.freelancerProfile', 'milestones.updates.files', 'milestones.updates.user.clientProfile', 'files.uploader.clientProfile',
            'files.milestone', 'events.user.clientProfile', 'reviews.reviewer.clientProfile', 'offer', 'undertakings',
        ])->findOrFail($id);
        $conversation = Conversation::forContract($contract); // contracts from before the chat existed get one now
        $tab = $request->query('tab');

        return view('contracts.show', [
            'contract' => $contract,
            'me' => $user,
            'isClient' => $contract->isClient($user),
            'other' => $contract->isClient($user) ? $contract->freelancer : $contract->client,
            'conversation' => $conversation,
            'unread' => $conversation->unreadFor($user),
            'endsOn' => $contract->endsItselfOn(),
            'reports' => $contract->reports()->where('user_id', $user->id)->with('files')->get(), // only one's own: the other side never sees a report
            'reasons' => ContractReport::reasonsFor($user),
            'tab' => array_key_exists($tab, self::TABS) ? $tab : 'ms',
        ]);
    }

    /** Either side ends the contract and leaves feedback in the same step. */
    public function end(Request $request, int $id, EndContract $end): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validateReview($request, 'end');

        $contract = Contract::of($user)->findOrFail($id);
        if (! $end->run($contract, $user)) { // it ended a moment earlier
            return back()->with('error', 'This contract has already ended.');
        }
        $this->saveReview($contract, $user, $data);

        return redirect()->route('contracts.show', $contract->id)->with('status', 'The contract has ended. Thank you for your feedback.');
    }

    /** Feedback from the side that did not end the contract. */
    public function review(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $contract = Contract::of($user)->with(['client.clientProfile', 'freelancer', 'reviews'])->findOrFail($id);
        $data = $this->validateReview($request, 'review');
        if ($contract->isActive()) {
            return back()->with('error', 'You can leave feedback when the contract has ended.');
        }
        if ($contract->reviewBy($user) || ! $this->saveReview($contract, $user, $data)) {
            return back()->with('error', 'You already left feedback for this contract.');
        }

        return redirect()->route('contracts.show', $contract->id)->with('status', 'Thank you for your feedback.');
    }

    private function validateReview(Request $request, string $bag): array
    {
        return $request->validateWithBag($bag, [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], ['rating.*' => 'Please choose a rating from 1 to 5 stars.']);
    }

    private function saveReview(Contract $contract, User $user, array $data): ?Review
    {
        $review = $contract->reviews()->make(['rating' => $data['rating'], 'comment' => trim($data['comment'] ?? '') ?: null]);
        $review->reviewer_id = $user->id;
        $review->reviewee_id = $contract->isClient($user) ? $contract->freelancer_id : $contract->client_id;
        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            return null; // sent twice
        }
        $contract->record('review', $user);
        Notify::reviewReceived($review->setRelation('reviewer', $user)->setRelation('reviewee', $contract->isClient($user) ? $contract->freelancer : $contract->client));

        return $review;
    }
}
