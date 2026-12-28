<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Undertaking;
use App\Models\UserActivity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The signed undertaking of a contract: a page to print or save as PDF, and signing it later for contracts from before it existed. */
class UndertakingController extends Controller
{
    public function show(Request $request, int $id): View
    {
        $contract = Contract::of($request->user())->with(['client', 'freelancer', 'undertakings'])->findOrFail($id);

        return view('undertakings.print', ['contract' => $contract, 'back' => route('contracts.show', ['id' => $contract->id, 'tab' => 'terms'])]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $contract = Contract::of($user)->findOrFail($id);
        $request->validate(Undertaking::rules(), Undertaking::messages());
        try {
            $contract->undertakings()->save(Undertaking::by($user, $request));
            UserActivity::record('contract.signed', "Signed the undertaking of “{$contract->title}”", $contract);
        } catch (UniqueConstraintViolationException) {
            // Already signed, e.g. in another tab: the first signature counts
        }

        return redirect()->route('contracts.show', ['id' => $contract->id, 'tab' => 'terms'])->with('status', 'Thank you. Your signed undertaking is saved with this contract.');
    }
}
