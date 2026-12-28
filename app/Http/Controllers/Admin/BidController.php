<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Proposal;
use App\Services\Admin\People;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Every bid that freelancers sent. */
class BidController extends Controller
{
    public const STATES = ['waiting' => 'Waiting for the client', 'hired' => 'Hired', 'lost' => 'Not chosen', 'withdrawn' => 'Withdrawn'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $state = (string) $request->query('status');

        return view('admin.bids.index', [
            'counts' => People::bidCounts(Proposal::query()),
            'bids' => Proposal::with(['freelancer.freelancerProfile', 'project.client.clientProfile'])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn ($q) => $q->whereHas('project', fn ($p) => $p->where('title', 'like', $like))
                        ->orWhereHas('freelancer', fn ($u) => $u->where('email', 'like', $like)->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$like])));
                })
                ->tap(fn ($q) => self::inState($q, $state))
                ->when((int) $request->query('user'), fn ($q, $id) => $q->where('user_id', $id))
                ->when((int) $request->query('project'), fn ($q, $id) => $q->where('project_id', $id))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Proposal $bid): View
    {
        return view('admin.bids.show', [
            'bid' => $bid->load(['freelancer.freelancerProfile', 'project.client.clientProfile', 'project.contract', 'attachments', 'undertaking']),
            'others' => Proposal::with('freelancer.freelancerProfile')->where('project_id', $bid->project_id)->whereKeyNot($bid->id)->latest('id')->limit(20)->get(),
        ]);
    }

    public static function inState($query, string $state): void
    {
        match ($state) {
            'waiting' => $query->where('proposals.status', Proposal::ACTIVE)->whereHas('project', fn ($p) => $p->where('status', Project::OPEN)),
            'lost' => $query->where('proposals.status', Proposal::ACTIVE)->whereHas('project', fn ($p) => $p->where('status', '!=', Project::OPEN)),
            'hired', 'withdrawn' => $query->where('proposals.status', $state),
            default => null,
        };
    }
}
