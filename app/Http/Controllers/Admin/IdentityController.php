<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\IdentityCheck;
use App\Models\User;
use App\Services\IdentityFiles;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Trust > Identity checks: compare the document, the selfie and the account, then approve or reject. Only for super admins
 * and the moderators they chose (Admin::checksIdentity). Every time the documents are opened it is written in the activity log.
 */
class IdentityController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', IdentityCheck::PENDING);
        $status = array_key_exists((string) $status, IdentityCheck::STATUSES) ? $status : null;
        $search = trim((string) $request->query('q'));

        return view('admin.identity.index', [
            'status' => $status,
            'counts' => IdentityCheck::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'checks' => IdentityCheck::with(['user.clientProfile', 'user.freelancerProfile', 'reviewer'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->whereHas('user', fn ($user) => $user->where(fn ($q) => $q->where('email', 'like', $like)->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$like])
                        ->orWhereHas('clientProfile', fn ($p) => $p->where('display_name', 'like', $like))));
                })
                ->when($status === IdentityCheck::PENDING, fn ($q) => $q->oldest('id'), fn ($q) => $q->latest('id')) // who waits longest comes first
                ->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Request $request, IdentityCheck $check): View
    {
        $check->load(['user.clientProfile', 'user.freelancerProfile', 'reviewer']);
        $key = "identity_opened.{$check->id}";
        if (! $check->isPurged() && now()->timestamp - $request->session()->get($key, 0) > 600) {
            AdminActivity::record('identity.opened', "Opened the identity documents of {$check->user->email}", $check);
            $request->session()->put($key, now()->timestamp);
        }

        return view('admin.identity.show', [
            'check' => $check,
            'user' => $check->user,
            'same' => $check->sameDocument()->with(['user.clientProfile'])->get(),
            'earlier' => $check->user->identityChecks()->whereKeyNot($check->id)->with('reviewer')->latest('id')->limit(10)->get(),
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $check)->latest('id')->limit(30)->get(),
        ]);
    }

    /** One picture, only after the page above was opened: that is what the log records. */
    public function picture(Request $request, IdentityCheck $check, string $kind, IdentityFiles $files): Response
    {
        abort_unless($request->session()->has("identity_opened.{$check->id}"), 403);
        $path = $check->files[$kind] ?? null;
        $picture = $path ? $files->read($path) : null;
        abort_if($picture === null, 404);

        return response($picture, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="'.$kind.'.jpg"',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    public function approve(Request $request, IdentityCheck $check): RedirectResponse
    {
        $suspended = $check->sameDocument()->whereHas('user', fn ($q) => $q->where('status', 'suspended'))->with('user')->first();
        if ($suspended) {
            return back()->with('error', "This document belongs to the suspended account {$suspended->user->email}. Reject this request, or reactivate that account first.");
        }
        if ($check->user->isSuspended()) {
            return back()->with('error', 'This account is suspended. Reactivate it before you verify the identity.');
        }
        if (! $this->decide($request, $check, IdentityCheck::PENDING, ['status' => IdentityCheck::APPROVED, 'reasons' => null, 'note' => null])) {
            return back()->with('error', 'Someone else has already decided about this request.');
        }
        AdminActivity::record('identity.approved', "Verified the identity of {$check->user->email}", $check);
        Notify::identityApproved($check->user);

        return to_route('admin.identity.index')->with('status', "The identity of {$check->user->full_name} is verified. The badge is on the profile now.");
    }

    /** Also takes a verified badge back, e.g. when the document turns out to be false. */
    public function reject(Request $request, IdentityCheck $check): RedirectResponse
    {
        $data = $request->validate([
            'reasons' => ['required_without:note', 'nullable', 'array'],
            'reasons.*' => [Rule::in(array_keys(IdentityCheck::REASONS))],
            'note' => ['nullable', 'string', 'max:1000'],
        ], ['reasons.required_without' => 'Choose at least one reason, or write what the person has to do.']);
        $was = $check->status;
        $reasons = array_values(array_unique($data['reasons'] ?? []));
        $note = trim((string) ($data['note'] ?? '')) ?: null;
        if ($was === IdentityCheck::REJECTED || ! $this->decide($request, $check, $was, ['status' => IdentityCheck::REJECTED, 'reasons' => $reasons, 'note' => $note])) {
            return back()->with('error', 'Someone else has already decided about this request.');
        }
        $why = implode(', ', array_filter([...array_map(fn ($reason) => IdentityCheck::REASONS[$reason][0], $reasons), $note]));
        AdminActivity::record('identity.rejected', ($was === IdentityCheck::APPROVED ? 'Took back the verified identity of ' : 'Rejected the identity documents of ')."{$check->user->email}: ".Str::limit($why, 300), $check);
        Notify::identityRejected($check, $was === IdentityCheck::APPROVED);

        return to_route('admin.identity.index')->with('status', "{$check->user->full_name} was told what to correct.");
    }

    /** False when another admin was faster. */
    private function decide(Request $request, IdentityCheck $check, string $from, array $values): bool
    {
        return DB::transaction(function () use ($request, $check, $from, $values) {
            $user = User::whereKey($check->user_id)->lockForUpdate()->firstOrFail();
            $check->refresh();
            if ($check->status !== $from || ($from === IdentityCheck::APPROVED && ! $check->is($user->identityCheck))) {
                return false;
            }
            $check->forceFill($values + ['reviewed_by' => $request->user('admin')->id, 'reviewed_at' => now()])->save();
            $user->forceFill(['identity_verified_at' => $check->isApproved() ? now() : null])->save();
            $check->setRelation('user', $user);

            return true;
        });
    }
}
