<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\FreelancerProfile;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\Admin\Earnings;
use App\Services\Admin\People;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public const STATUSES = ['active' => 'Active', 'online' => 'Online now', 'unverified' => 'Email not verified', 'suspended' => 'Suspended', 'no_profile' => 'Profile not finished'];

    public function index(Request $request): View
    {
        return view('admin.users.index', [
            'users' => $this->filtered($request)->with(['freelancerProfile', 'clientProfile'])->latest('id')->paginate(25)->withQueryString(),
            'statuses' => self::STATUSES,
            'countries' => User::whereNotNull('country_code')->groupBy('country_code')->selectRaw('country_code, count(*) as total')->pluck('total', 'country_code')->all(),
        ]);
    }

    /** One account in tabs; each tab loads only what it shows. */
    public function show(Request $request, User $user): View
    {
        $tabs = $user->isClient()
            ? ['overview' => 'Overview', 'projects' => 'Projects', 'bids' => 'Bids received', 'contracts' => 'Contracts', 'earnings' => 'Spending', 'payments' => 'Milestones & payments', 'reviews' => 'Reviews & reports', 'profile' => 'Profile', 'history' => 'Activity']
            : ['overview' => 'Overview', 'bids' => 'Bids', 'contracts' => 'Contracts', 'earnings' => 'Earnings', 'payments' => 'Milestones & payments', 'services' => 'Services', 'reviews' => 'Reviews & reports', 'profile' => 'Profile', 'history' => 'Activity'];
        $tab = isset($tabs[$request->query('tab')]) ? $request->query('tab') : 'overview';
        $user->load(['clientProfile', 'freelancerProfile']);
        $numbers = People::numbers($user);
        $contracts = Contract::of($user)->with(['client.clientProfile', 'freelancer', 'milestones'])->latest('id');
        $bids = Proposal::with(['freelancer.freelancerProfile', 'project.client.clientProfile'])->latest('proposals.id')
            ->tap(fn ($q) => $user->isClient() ? $q->whereHas('project', fn ($p) => $p->where('user_id', $user->id)) : $q->where('user_id', $user->id));
        $milestones = People::milestones()->select('milestones.*')->where($user->isClient() ? 'contracts.client_id' : 'contracts.freelancer_id', $user->id)
            ->with(['contract.client.clientProfile', 'contract.freelancer'])->orderByRaw('coalesce(milestones.approved_at, milestones.submitted_at, milestones.created_at) desc')->orderByDesc('milestones.id');

        return view('admin.users.show', ['user' => $user, 'tab' => $tab, 'tabs' => $tabs, 'numbers' => $numbers] + match ($tab) {
            'overview' => ['running' => $contracts->where('status', Contract::ACTIVE)->limit(6)->get(), 'latestBids' => $bids->limit(6)->get()],
            'projects' => ['projects' => $user->projects()->with(['category', 'contract.freelancer'])->withCount(['proposals' => fn ($q) => $q->where('status', '!=', Proposal::WITHDRAWN)])->latest('id')->paginate(20)->withQueryString()],
            'bids' => ['bids' => $bids->paginate(20)->withQueryString()],
            'contracts' => ['contracts' => $contracts->paginate(20)->withQueryString()],
            'earnings' => ['totals' => Earnings::totals($earned = Earnings::contracts()->of($user)), 'earned' => Earnings::sort($earned, 'earned')->with(['client.clientProfile', 'freelancer'])->paginate(25)->withQueryString()],
            'payments' => ['milestones' => $milestones->paginate(20)->withQueryString()],
            'services' => ['services' => $user->services()->withStats()->with('category')->latest('id')->get()],
            'reviews' => [
                'received' => $user->reviewsReceived()->with(['reviewer.clientProfile', 'contract'])->latest('id')->limit(50)->get(),
                'given' => Review::where('reviewer_id', $user->id)->with(['reviewee.clientProfile', 'contract'])->latest('id')->limit(50)->get(),
                'reports' => ContractReport::with(['contract', 'reporter.clientProfile', 'reported.clientProfile'])->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('reported_user_id', $user->id))->latest('id')->limit(50)->get(),
            ],
            'profile' => ['profile' => $user->freelancerProfile?->load(FreelancerProfile::DETAILS)],
            default => ['activities' => UserActivity::with('subject')->where('user_id', $user->id)->latest('id')->paginate(40)->withQueryString(), 'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $user)->latest('id')->limit(100)->get()],
        });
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

        return Csv::download('users', ['ID', 'Account', 'Name', 'Business', 'Email', 'Email verified', 'Phone', 'Country', 'City', 'Status', 'Joined', 'Last login'], function ($add) use ($query) {
            foreach ($query->lazyById(500) as $user) {
                $add([
                    $user->id, $user->role, $user->full_name, $user->clientProfile?->display_name, $user->email,
                    $user->email_verified_at ? 'yes' : 'no', $user->phone, $user->country_name, $user->city, $user->status,
                    $user->created_at->format('Y-m-d H:i'), $user->last_login_at?->format('Y-m-d H:i'),
                ]);
            }
        });
    }

    /** By name, business, email or phone. */
    public static function search(Builder $query, string $search): Builder
    {
        $search = trim($search);

        return $query->when($search !== '', function (Builder $query) use ($search) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $digits = ltrim(preg_replace('/\D/', '', $search), '0');
            $query->where(fn (Builder $q) => $q
                ->whereRaw("concat(users.first_name, ' ', users.last_name) like ?", [$like])
                ->orWhere('users.email', 'like', $like)
                ->orWhereHas('clientProfile', fn ($client) => $client->where('display_name', 'like', $like))
                ->when(strlen($digits) >= 5, fn ($q) => $q->orWhere('users.phone', 'like', "%{$digits}%")));
        });
    }

    private function filtered(Request $request): Builder
    {
        return self::search(User::query(), (string) $request->query('q'))
            ->when(in_array($request->query('role'), [User::CLIENT, User::FREELANCER], true), fn ($q) => $q->where('role', $request->query('role')))
            ->when(is_string($request->query('country')) && $request->query('country') !== '', fn ($q) => $q->where('country_code', $request->query('country')))
            ->when($request->query('status'), fn (Builder $q, $status) => match ($status) {
                'active' => $q->where('status', 'active')->whereNotNull('email_verified_at'),
                'online' => $q->online(),
                'unverified' => $q->whereNull('email_verified_at'),
                'suspended' => $q->where('status', 'suspended'),
                'no_profile' => $q->whereNotNull('email_verified_at')->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('role', User::FREELANCER)->doesntHave('freelancerProfile'))
                    ->orWhere(fn ($q) => $q->where('role', User::CLIENT)->whereDoesntHave('clientProfile', fn ($q) => $q->whereNotNull('completed_at')))),
                default => $q,
            });
    }
}
