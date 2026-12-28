<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The search box at the top of the admin panel: people, projects, bids and contracts at once. */
class SearchController extends Controller
{
    private const EACH = 8;

    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $like = '%'.addcslashes($search, '%_\\').'%';
        $id = ctype_digit(ltrim($search, '#')) ? (int) ltrim($search, '#') : 0;

        return view('admin.search', ['q' => $search] + ($search === '' ? [] : [
            'users' => UserController::search(User::with(['freelancerProfile', 'clientProfile']), $search)->latest('id')->limit(self::EACH)->get(),
            'projects' => Project::with('client.clientProfile')->where('title', 'like', $like)->latest('id')->limit(self::EACH)->get(),
            'contracts' => Contract::with(['client.clientProfile', 'freelancer'])->where(fn ($q) => $q->where('title', 'like', $like)->when($id, fn ($q) => $q->orWhere('id', $id))
                ->orWhereHas('client', fn ($u) => UserController::search($u, $search))->orWhereHas('freelancer', fn ($u) => UserController::search($u, $search)))->latest('id')->limit(self::EACH)->get(),
            'bids' => Proposal::with(['freelancer', 'project'])->where(fn ($q) => $q->whereHas('project', fn ($p) => $p->where('title', 'like', $like))
                ->orWhereHas('freelancer', fn ($u) => UserController::search($u, $search)))->latest('id')->limit(self::EACH)->get(),
        ]));
    }
}
