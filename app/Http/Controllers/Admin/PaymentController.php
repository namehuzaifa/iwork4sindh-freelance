<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\Milestone;
use App\Services\Admin\People;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** All milestones with their amounts: what was approved, what is being worked on, what is late. */
class PaymentController extends Controller
{
    /** Filter: value => label */
    public const STATES = ['approved' => 'Approved', 'submitted' => 'Waiting for review', 'working' => 'In progress', 'pending' => 'Not started', 'overdue' => 'Past the date', 'stopped' => 'Not finished'];

    public function index(Request $request): View
    {
        $all = $this->filtered($request, false)->selectRaw('milestones.status as step, contracts.status as contract, contracts.currency, count(*) as total, sum(milestones.amount) as amount, sum('.People::rupees().') as rupees')
            ->groupBy('milestones.status', 'contracts.status', 'contracts.currency')->toBase()->get();
        $running = $all->where('contract', Contract::ACTIVE);
        $sums = [
            'Approved' => $all->where('step', Milestone::APPROVED),
            'Waiting for review' => $running->where('step', Milestone::SUBMITTED),
            'In progress' => $running->whereIn('step', [Milestone::ACTIVE, Milestone::CHANGES]),
            'Not started' => $running->where('step', Milestone::PENDING),
        ];

        return view('admin.payments', [
            'sums' => array_map(fn ($rows) => ['count' => (int) $rows->sum('total'), 'rupees' => (float) $rows->sum('rupees'), 'amounts' => $rows->groupBy('currency')->map(fn ($r) => (float) $r->sum('amount'))->sortKeysDesc()->all()], $sums),
            'milestones' => $this->filtered($request)->select('milestones.*')->with(['contract.client.clientProfile', 'contract.freelancer'])
                ->when($request->query('status') === 'overdue', fn ($q) => $q->orderBy('milestones.due_on'), fn ($q) => $q->orderByRaw('coalesce(milestones.approved_at, milestones.submitted_at, milestones.created_at) desc'))
                ->orderByDesc('milestones.id')->paginate(25)->withQueryString(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->select('milestones.*')->with(['contract.client.clientProfile', 'contract.freelancer']);
        AdminActivity::record('payments.exported', 'Downloaded the list of milestones ('.$query->clone()->count().' rows)');

        return Csv::download('milestones', ['ID', 'Contract', 'Contract title', 'Milestone', 'Client', 'Freelancer', 'Amount', 'Currency', 'Status', 'Due', 'Submitted', 'Approved'], function ($add) use ($query) {
            foreach ($query->lazyById(300, 'milestones.id', 'id') as $m) {
                $add([$m->id, $m->contract_id, $m->contract->title, $m->title, $m->contract->client->display_name, $m->contract->freelancer->full_name, $m->amount, $m->contract->currency,
                    $m->status_label, $m->due_on?->format('Y-m-d'), $m->submitted_at?->format('Y-m-d H:i'), $m->approved_at?->format('Y-m-d H:i')]);
            }
        });
    }

    private function filtered(Request $request, bool $withStatus = true): Builder
    {
        $search = trim((string) $request->query('q'));
        $date = function (string $key) use ($request): ?Carbon {
            try {
                return $request->filled($key) ? Carbon::createFromFormat('!Y-m-d', (string) $request->query($key)) : null;
            } catch (Throwable) {
                return null;
            }
        };

        return People::milestones()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $person = fn ($user) => $user->where('email', 'like', $like)->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$like])
                    ->orWhereHas('clientProfile', fn ($p) => $p->where('display_name', 'like', $like));
                $query->where(fn ($q) => $q->where('milestones.title', 'like', $like)->orWhere('contracts.title', 'like', $like)
                    ->orWhereHas('contract', fn ($c) => $c->whereHas('client', $person)->orWhereHas('freelancer', $person)));
            })
            ->when($withStatus, fn ($q) => match ((string) $request->query('status')) {
                'approved' => $q->where('milestones.status', Milestone::APPROVED),
                'submitted' => $q->where('milestones.status', Milestone::SUBMITTED)->where('contracts.status', Contract::ACTIVE),
                'working' => $q->whereIn('milestones.status', [Milestone::ACTIVE, Milestone::CHANGES])->where('contracts.status', Contract::ACTIVE),
                'pending' => $q->where('milestones.status', Milestone::PENDING)->where('contracts.status', Contract::ACTIVE),
                'stopped' => $q->where('milestones.status', '!=', Milestone::APPROVED)->where('contracts.status', '!=', Contract::ACTIVE),
                'overdue' => $q->where('contracts.status', Contract::ACTIVE)->where('milestones.status', '!=', Milestone::APPROVED)->where('milestones.due_on', '<', today()),
                default => $q,
            })
            ->when(array_key_exists((string) $request->query('currency'), config('marketplace.currencies')), fn ($q) => $q->where('contracts.currency', $request->query('currency')))
            ->when((int) $request->query('user'), fn ($q, $id) => $q->where(fn ($w) => $w->where('contracts.client_id', $id)->orWhere('contracts.freelancer_id', $id)))
            // Dates are those of the approval
            ->when($date('from'), fn ($q, $day) => $q->where('milestones.approved_at', '>=', $day))
            ->when($date('to'), fn ($q, $day) => $q->where('milestones.approved_at', '<', $day->addDay()));
    }
}
