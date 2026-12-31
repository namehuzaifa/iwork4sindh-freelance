<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\User;
use App\Services\Admin\People;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Freelancers and clients with what they do: bids, contracts, milestones and money. One person is in UserController. */
class PeopleController extends Controller
{
    /** What someone is busy with, for the filter "Activity": value => [label, column that must be above zero] */
    public const FREELANCER_BUSY = ['active' => ['Working now', 'active_contracts'], 'waiting' => ['Sent work, not approved yet', 'waiting_milestones'], 'bids' => ['Sent bids', 'bids_count'], 'none' => ['No bids yet', null]];

    public const CLIENT_BUSY = ['active' => ['Contract in progress', 'active_contracts'], 'waiting' => ['Work to review', 'waiting_milestones'], 'open' => ['Open projects', 'open_projects'], 'none' => ['No projects yet', null]];

    /** Tabs above the lists */
    public const STATUSES = ['active' => 'Active', 'online' => 'Online now', 'unverified' => 'Email not verified', 'no_profile' => 'Profile not finished', 'suspended' => 'Suspended'];

    public function freelancers(Request $request): View
    {
        return view('admin.people.freelancers', $this->shared($request, User::FREELANCER) + [
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id'),
        ]);
    }

    public function clients(Request $request): View
    {
        return view('admin.people.clients', $this->shared($request, User::CLIENT));
    }

    public function export(Request $request, string $role): StreamedResponse
    {
        $isClient = $role === 'clients';
        $query = $this->filtered($request, $isClient ? User::CLIENT : User::FREELANCER);
        AdminActivity::record('users.exported', "Downloaded the list of {$role} (".$query->clone()->count().' rows)');
        $shared = ['Active contracts', 'Completed contracts', 'Milestones approved', 'Milestones in all', $isClient ? 'Paid (about, PKR)' : 'Earned (about, PKR)', 'Rating', 'Reviews', 'Joined', 'Last online'];

        return Csv::download($role, ['ID', 'Name', 'Email', 'Email verified', 'Status', 'Phone', 'Country', 'City', ...($isClient ? ['Projects', 'Open projects', 'Bids received'] : ['Title', 'Bids sent', 'Bids won']), ...$shared], function ($add) use ($query, $isClient) {
            foreach ($query->reorder()->lazyById(300, 'users.id', 'id') as $user) {
                $add([
                    $user->id, $user->display_name, $user->email, $user->email_verified_at ? 'yes' : 'no', $user->status, $user->phone, $user->country_name, $user->city,
                    ...($isClient ? [$user->projects_count, $user->open_projects, $user->bids_count] : [$user->freelancerProfile?->title, $user->bids_count, $user->won_count]),
                    $user->active_contracts, $user->completed_contracts, $user->approved_milestones, $user->all_milestones, round($user->earned),
                    $user->reviews_count ? round($user->rating, 1) : '', $user->reviews_count, $user->created_at->format('Y-m-d'), $user->last_seen_at?->format('Y-m-d H:i'),
                ]);
            }
        });
    }

    private function shared(Request $request, string $role): array
    {
        $all = fn () => User::where('role', $role);

        return [
            'people' => $this->filtered($request, $role)->paginate(25)->withQueryString(),
            'status' => isset(self::STATUSES[(string) $request->query('status')]) ? $request->query('status') : '',
            'counts' => ['' => $all()->count()] + collect(self::STATUSES)->map(fn ($label, $status) => self::withStatus($all(), $status)->count())->all(),
            'countries' => $all()->whereNotNull('country_code')->groupBy('country_code')->selectRaw('country_code, count(*) as total')->pluck('total', 'country_code')->all(),
        ];
    }

    private static function withStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'active' => $query->where('users.status', 'active')->whereNotNull('users.email_verified_at'),
            'online' => $query->online(),
            'unverified' => $query->whereNull('users.email_verified_at'),
            'suspended' => $query->where('users.status', 'suspended'),
            'no_profile' => $query->whereNotNull('users.email_verified_at')->where(fn (Builder $q) => $q
                ->where(fn ($q) => $q->where('users.role', User::FREELANCER)->doesntHave('freelancerProfile'))
                ->orWhere(fn ($q) => $q->where('users.role', User::CLIENT)->whereDoesntHave('clientProfile', fn ($q) => $q->whereNotNull('completed_at')))),
            default => $query,
        };
    }

    private function filtered(Request $request, string $role): Builder
    {
        $isClient = $role === User::CLIENT;
        $sorts = $isClient ? People::CLIENT_SORTS : People::FREELANCER_SORTS;
        $busy = ($isClient ? self::CLIENT_BUSY : self::FREELANCER_BUSY)[(string) $request->query('busy')] ?? null;
        $sort = $sorts[(string) $request->query('sort')] ?? null;

        return UserController::search($isClient ? People::clients() : People::freelancers(), (string) $request->query('q'))
            ->tap(fn (Builder $q) => self::withStatus($q, (string) $request->query('status')))
            ->when((string) $request->query('country'), fn ($q, $country) => $q->where('users.country_code', $country))
            ->when((int) $request->query('category'), fn ($q, $id) => $q->whereHas('freelancerProfile', fn ($p) => $p->where('category_id', $id)))
            ->when($busy, fn (Builder $q) => $busy[1] ? $q->having($busy[1], '>', 0) : $q->doesntHave($isClient ? 'projects' : 'proposals'))
            ->when($sort, fn ($q) => $q->orderByDesc($sort[1]))
            ->latest('users.id');
    }
}
