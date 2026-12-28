<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\Day;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Who did what: freelancers and clients on the website, and admins (?by=admins) in this panel. Super admins only. */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $by = $request->query('by') === 'admins' ? 'admins' : 'users';

        return view('admin.activity', [
            'by' => $by,
            'admins' => $by === 'admins' ? Admin::orderBy('name')->pluck('name', 'id') : [],
            'entries' => $by === 'admins' ? $this->admins($request) : $this->users($request),
        ]);
    }

    private function users(Request $request): LengthAwarePaginator
    {
        $search = trim((string) $request->query('q'));
        $role = $request->query('role');
        $type = (string) $request->query('type');

        return UserActivity::with(['user.clientProfile', 'user.freelancerProfile', 'subject'])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('description', 'like', $this->like($search))
                ->orWhereHas('user', fn ($user) => UserController::search($user, $search))))
            ->when(in_array($role, [User::CLIENT, User::FREELANCER], true), fn ($q) => $q->whereRelation('user', 'role', $role))
            ->when(isset(UserActivity::GROUPS[$type]), fn ($q) => $q->inGroup($type))
            ->tap(fn ($q) => $this->between($q, $request))
            ->latest('id')->paginate(40)->withQueryString();
    }

    private function admins(Request $request): LengthAwarePaginator
    {
        $search = trim((string) $request->query('q'));

        return AdminActivity::with(['admin', 'subject'])
            ->when($search !== '', fn ($q) => $q->where('description', 'like', $this->like($search)))
            ->when((int) $request->query('admin'), fn ($q, $id) => $q->where('admin_id', $id))
            ->tap(fn ($q) => $this->between($q, $request))
            ->latest('id')->paginate(40)->withQueryString();
    }

    private function between($query, Request $request): void
    {
        $query->when(Day::from($request, 'from'), fn ($q, $day) => $q->where('created_at', '>=', $day))
            ->when(Day::from($request, 'to'), fn ($q, $day) => $q->where('created_at', '<', $day->addDay()));
    }

    private function like(string $search): string
    {
        return '%'.addcslashes($search, '%_\\').'%';
    }
}
