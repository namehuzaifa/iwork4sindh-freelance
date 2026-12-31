<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdentityRequest;
use App\Models\Country;
use App\Models\IdentityCheck;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\IdentityFiles;
use App\Support\Identity;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/** "Identity verification": a freelancer or client sends a CNIC or passport with a selfie and sees what became of it. */
class IdentityController extends Controller
{
    /** The page to go on with after sending the documents, e.g. the bid someone was about to write: [address, text] */
    public const NEXT = 'identity_next';

    public function show(Request $request): View
    {
        abort_unless(Identity::on(), 404);
        $user = $request->user();

        return view('identity.show', [
            'user' => $user,
            'check' => $user->identityCheck,
            'state' => Identity::state($user),
            'countries' => Country::options(),
            'next' => Identity::cannotBid($user) ? null : $request->session()->get(self::NEXT),
        ]);
    }

    public function store(IdentityRequest $request, IdentityFiles $files): RedirectResponse
    {
        abort_unless(Identity::on(), 404);
        $user = $request->user();
        if (in_array(Identity::state($user), ['verified', 'pending'], true)) {
            return to_route('identity');
        }

        $saved = [];
        try {
            foreach ($request->pictures() as $kind) {
                $saved[$kind] = $files->put($request->file($kind), $kind);
            }
            $check = DB::transaction(function () use ($user, $request, $saved) {
                User::whereKey($user->id)->lockForUpdate()->first(); // one request at a time, even with two clicks
                if ($user->identityChecks()->where('status', IdentityCheck::PENDING)->exists()) {
                    return null;
                }
                $check = $user->identityChecks()->make($request->details() + ['files' => $saved, 'consent' => Identity::consent()]);
                $check->forceFill(['ip_address' => $request->ip()])->save();

                return $check;
            });
        } catch (Throwable $e) {
            $files->delete($saved);
            throw $e;
        }
        if (! $check) {
            $files->delete($saved);

            return to_route('identity');
        }
        UserActivity::record('identity.sent', 'Sent documents to verify the identity');
        Notify::identityReceived($check->setRelation('user', $user));

        return to_route('identity')->with('status', 'Your documents were sent. We will tell you here and by email when they are checked.');
    }
}
