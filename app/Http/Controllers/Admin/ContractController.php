<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Contracts between clients and freelancers: for support when something goes wrong. */
class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        return view('admin.contracts.index', [
            'contracts' => Contract::with(['client.clientProfile', 'freelancer', 'milestones'])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $person = fn ($user) => $user->whereAny(['email', 'first_name', 'last_name'], 'like', $like);
                    $query->where(fn ($q) => $q->where('title', 'like', $like)
                        ->orWhereHas('freelancer', $person)
                        ->orWhereHas('client', fn ($client) => $person($client)->orWhereHas('clientProfile', fn ($p) => $p->where('display_name', 'like', $like))));
                })
                ->when(array_key_exists($status, Contract::STATUSES), fn ($q) => $q->where('status', $status))
                ->when((int) $request->query('user'), fn ($q, $id) => $q->where(fn ($w) => $w->where('client_id', $id)->orWhere('freelancer_id', $id)))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Contract $contract): View
    {
        $contract->load([
            'project', 'client.clientProfile', 'freelancer', 'milestones', 'files.uploader.clientProfile', 'files.milestone',
            'events.user.clientProfile', 'reviews.reviewer.clientProfile', 'conversation', 'reports.reporter.clientProfile', 'undertakings',
        ]);

        return view('admin.contracts.show', [
            'contract' => $contract,
            'messageCount' => $contract->conversation?->messages()->whereNotNull('user_id')->count() ?? 0,
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $contract)->latest('id')->limit(20)->get(),
        ]);
    }

    /** The signed undertaking, to print or save as PDF. */
    public function undertaking(Contract $contract): View
    {
        return view('undertakings.print', ['contract' => $contract->load(['client', 'freelancer', 'undertakings']), 'back' => route('admin.contracts.show', $contract)]);
    }

    /** Super admins only. A private chat: every reading is written to the activity log. */
    public function messages(Contract $contract): View
    {
        $conversation = $contract->conversation ?? abort(404);
        AdminActivity::record('contract.messages_viewed', "Read the messages of contract #{$contract->id} “{$contract->title}”", $contract);

        return view('admin.contracts.messages', [
            'contract' => $contract->load(['client.clientProfile', 'freelancer']),
            'messages' => $conversation->messages()->with(['file', 'sender.clientProfile'])->limit(1000)->get(),
        ]);
    }

    /** Stops a contract, e.g. after a dispute or abuse. Both sides see the reason and can still leave feedback. */
    public function cancel(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $reason = trim($data['reason']);
        $cancelled = DB::transaction(function () use ($contract, $reason) {
            $locked = Contract::lockForUpdate()->findOrFail($contract->id);
            if (! $locked->isActive()) {
                return false;
            }
            $locked->cancel($reason);

            return true;
        });
        if (! $cancelled) {
            return back()->with('error', 'This contract has already ended.');
        }

        $contract->refresh()->load(['client.clientProfile', 'freelancer', 'conversation']);
        $contract->conversation?->note('The '.site('name').' team cancelled this contract. Reason: '.rtrim($reason, '. ').'. This chat is now closed. You can read it until '.now()->addDays((int) config('marketplace.chat_keep_days'))->format('j M Y').', then its messages and the files shared in it are deleted.');
        AdminActivity::record('contract.cancelled', "Cancelled contract #{$contract->id} “{$contract->title}”. Reason: {$reason}", $contract);
        Notify::contractCancelled($contract, $reason);

        return back()->with('status', 'The contract is cancelled. The client and the freelancer were told the reason.');
    }
}
