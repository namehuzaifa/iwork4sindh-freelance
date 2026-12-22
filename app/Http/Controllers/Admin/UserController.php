<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Country;
use App\Models\FreelancerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public const STATUSES = ['active' => 'Active', 'unverified' => 'Email not verified', 'suspended' => 'Suspended', 'no_profile' => 'Profile not finished'];

    public function index(Request $request): View
    {
        return view('admin.users.index', [
            'users' => $this->filtered($request)->with(['freelancerProfile', 'clientProfile'])->latest('id')->paginate(25)->withQueryString(),
            'statuses' => self::STATUSES,
            'countries' => User::whereNotNull('country_code')->distinct()->pluck('country_code')
                ->mapWithKeys(fn ($code) => [$code => Country::nameFor($code)])->sort(),
        ]);
    }

    public function show(User $user): View
    {
        $user->loadCount('projects')->load(['clientProfile', 'freelancerProfile' => fn ($q) => $q->with(FreelancerProfile::DETAILS)]);

        return view('admin.users.show', [
            'user' => $user,
            'contracts' => Contract::of($user)->selectRaw("count(*) as total, sum(status = 'active') as active")->first(),
            'reportsAgainst' => ContractReport::where('reported_user_id', $user->id)->count(),
            'reportsBy' => ContractReport::where('user_id', $user->id)->count(),
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $user)->latest('id')->limit(20)->get(),
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($user->isSuspended()) {
            return back()->with('error', 'This account is already suspended.');
        }

        // EnsureAccountIsActive logs the person out on their next click.
        $user->forceFill(['status' => 'suspended', 'suspended_reason' => $data['reason'], 'suspended_at' => now()])->save();
        AdminActivity::record('user.suspended', "Suspended {$user->email}. Reason: {$data['reason']}", $user);

        return back()->with('status', 'The account is suspended. Its public profile is hidden.');
    }

    public function reactivate(User $user): RedirectResponse
    {
        if (! $user->isSuspended()) {
            return back()->with('error', 'This account is not suspended.');
        }
        $user->forceFill(['status' => 'active', 'suspended_reason' => null, 'suspended_at' => null])->save();
        AdminActivity::record('user.reactivated', "Reactivated {$user->email}", $user);

        return back()->with('status', 'The account is active again.');
    }

    /** For people whose code never arrives. Check who they are before using it. */
    public function verifyEmail(User $user): RedirectResponse
    {
        if ($user->email_verified_at) {
            return back()->with('error', 'This email is already verified.');
        }
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->emailOtp()->delete();
        AdminActivity::record('user.email_verified', "Marked {$user->email} as verified", $user);

        return back()->with('status', 'The email is marked as verified. The person can log in now.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['freelancerProfile', 'clientProfile']);
        AdminActivity::record('users.exported', 'Downloaded the user list ('.$query->count().' rows)');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Urdu and Sindhi names correctly
            fputcsv($out, ['ID', 'Account', 'Name', 'Business', 'Email', 'Email verified', 'Phone', 'Country', 'City', 'Status', 'Joined', 'Last login'], escape: '');
            $query->lazyById(500)->each(fn (User $user) => fputcsv($out, array_map($this->csvCell(...), [
                $user->id, $user->role, $user->full_name, $user->clientProfile?->display_name, $user->email,
                $user->email_verified_at ? 'yes' : 'no', $user->phone, $user->country_name, $user->city, $user->status,
                $user->created_at->format('Y-m-d H:i'), $user->last_login_at?->format('Y-m-d H:i'),
            ]), escape: ''));
            fclose($out);
        }, 'users-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A name such as "=HYPERLINK(...)" would run as a formula in Excel; the quote stops that. Phone numbers are left alone. */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+\d+$/', $value) ? "'{$value}" : $value;
    }

    private function filtered(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));

        return User::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $digits = ltrim(preg_replace('/\D/', '', $search), '0');
                $query->where(fn (Builder $q) => $q
                    ->whereRaw("concat(first_name, ' ', last_name) like ?", [$like])
                    ->orWhere('email', 'like', $like)
                    ->orWhereHas('clientProfile', fn ($client) => $client->where('display_name', 'like', $like))
                    ->when(strlen($digits) >= 5, fn ($q) => $q->orWhere('phone', 'like', "%{$digits}%")));
            })
            ->when(in_array($request->query('role'), [User::CLIENT, User::FREELANCER], true), fn ($q) => $q->where('role', $request->query('role')))
            ->when(is_string($request->query('country')) && $request->query('country') !== '', fn ($q) => $q->where('country_code', $request->query('country')))
            ->when($request->query('status'), fn (Builder $q, $status) => match ($status) {
                'active' => $q->where('status', 'active')->whereNotNull('email_verified_at'),
                'unverified' => $q->whereNull('email_verified_at'),
                'suspended' => $q->where('status', 'suspended'),
                'no_profile' => $q->whereNotNull('email_verified_at')->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('role', User::FREELANCER)->doesntHave('freelancerProfile'))
                    ->orWhere(fn ($q) => $q->where('role', User::CLIENT)->whereDoesntHave('clientProfile', fn ($q) => $q->whereNotNull('completed_at')))),
                default => $q,
            });
    }
}
