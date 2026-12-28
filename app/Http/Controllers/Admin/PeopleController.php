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

/** Freelancers and clients with what they do: bids, contracts, milestones and money. All accounts together are in UserController. */
class PeopleController extends Controller
{
    /** What someone is busy with, for the filter "Activity": value => [label, column that must be above zero] */
    public const FREELANCER_BUSY = ['active' => ['Working now', 'active_contracts'], 'waiting' => ['Sent work, not approved yet', 'waiting_milestones'], 'bids' => ['Sent bids', 'bids_count'], 'none' => ['No bids yet', null]];

    public const CLIENT_BUSY = ['active' => ['Contract in progress', 'active_contracts'], 'waiting' => ['Work to review', 'waiting_milestones'], 'open' => ['Open projects', 'open_projects'], 'none' => ['No projects yet', null]];

    public function freelancers(Request $request): View
    {
        return view('admin.people.freelancers', [
            'people' => $this->filtered($request, User::FREELANCER)->paginate(25)->withQueryString(),
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id'),
        ]);
    }

    public function clients(Request $request): View
    {
        return view('admin.people.clients', ['people' => $this->filtered($request, User::CLIENT)->paginate(25)->withQueryString()]);
    }

    public function export(Request $request, string $role): StreamedResponse
    {
        $isClient = $role === 'clients';
        $query = $this->filtered($request, $isClient ? User::CLIENT : User::FREELANCER);
        AdminActivity::record('users.exported', "Downloaded the list of {$role} (".$query->clone()->count().' rows)');
        $shared = ['Active contracts', 'Completed contracts', 'Milestones approved', 'Milestones in all', $isClient ? 'Paid (about, PKR)' : 'Earned (about, PKR)', 'Rating', 'Reviews', 'Joined', 'Last online'];

        return Csv::download($role, ['ID', 'Name', 'Email', 'Phone', 'Country', 'City', ...($isClient ? ['Projects', 'Open projects', 'Bids received'] : ['Title', 'Bids sent', 'Bids won']), ...$shared], function ($add) use ($query, $isClient) {
            foreach ($query->reorder()->lazyById(300, 'users.id', 'id') as $user) {
                $add([
                    $user->id, $user->display_name, $user->email, $user->phone, $user->country_name, $user->city,
                    ...($isClient ? [$user->projects_count, $user->open_projects, $user->bids_count] : [$user->freelancerProfile?->title, $user->bids_count, $user->won_count]),
                    $user->active_contracts, $user->completed_contracts, $user->approved_milestones, $user->all_milestones, round($user->earned),
                    $user->reviews_count ? round($user->rating, 1) : '', $user->reviews_count, $user->created_at->format('Y-m-d'), $user->last_seen_at?->format('Y-m-d H:i'),
                ]);
            }
        });
    }

    private function filtered(Request $request, string $role): Builder
    {
        $isClient = $role === User::CLIENT;
        $sorts = $isClient ? People::CLIENT_SORTS : People::FREELANCER_SORTS;
        $busy = ($isClient ? self::CLIENT_BUSY : self::FREELANCER_BUSY)[(string) $request->query('busy')] ?? null;
        $sort = $sorts[(string) $request->query('sort')] ?? null;

        return UserController::search($isClient ? People::clients() : People::freelancers(), (string) $request->query('q'))
            ->when((int) $request->query('category'), fn ($q, $id) => $q->whereHas('freelancerProfile', fn ($p) => $p->where('category_id', $id)))
            ->when($busy, fn (Builder $q) => $busy[1] ? $q->having($busy[1], '>', 0) : $q->doesntHave($isClient ? 'projects' : 'proposals'))
            ->when($sort, fn ($q) => $q->orderByDesc($sort[1]))
            ->latest('users.id');
    }
}
