<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\User;
use App\Services\Admin\Earnings;
use App\Services\Admin\People;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** What every project earned, and the same added up per freelancer and per client. */
class EarningController extends Controller
{
    /** ?by=: value => [label, column of contracts] */
    public const VIEWS = ['project' => ['By project', null], 'freelancer' => ['By freelancer', 'freelancer_id'], 'client' => ['By client', 'client_id']];

    public function index(Request $request): View
    {
        $by = $this->by($request);
        $contracts = $this->filtered($request);
        $currency = $this->currency($request);

        return view('admin.earnings', [
            'by' => $by,
            'totals' => Earnings::totals($contracts),
            'months' => People::months(People::milestones()->when($currency, fn ($q) => $q->where('contracts.currency', $currency))),
        ] + ($by === 'project' ? [
            'contracts' => Earnings::sort($contracts, (string) $request->query('sort'))->with(['client.clientProfile', 'freelancer.freelancerProfile'])->paginate(25)->withQueryString(),
        ] : [
            'rows' => $rows = Earnings::people($contracts, self::VIEWS[$by][1])->paginate(25)->withQueryString(),
            'people' => User::with(['clientProfile', 'freelancerProfile'])->findMany($rows->pluck('person'))->keyBy('id'),
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        $by = $this->by($request);
        $contracts = $this->filtered($request);
        AdminActivity::record('earnings.exported', 'Downloaded the earnings '.strtolower(self::VIEWS[$by][0]));

        if ($by === 'project') {
            return Csv::download('earnings-by-project', ['Contract', 'Project', 'Client', 'Freelancer', 'Status', 'Type', 'Currency', 'Agreed', 'Earned', 'Waiting', 'To do', 'Milestones approved', 'Milestones in all', 'Last approved'], function ($add) use ($contracts) {
                foreach ($contracts->with(['client.clientProfile', 'freelancer'])->lazyById(300, 'contracts.id', 'id') as $c) {
                    $add([$c->id, $c->title, $c->client->display_name, $c->freelancer->full_name, $c->status_label, $c->isFixed() ? 'Fixed price' : 'Hourly', $c->currency, $c->amount,
                        $c->isFixed() ? $c->earned : '', $c->waiting, $c->to_do, $c->done_steps, $c->all_steps, $c->last_paid?->format('Y-m-d')]);
                }
            });
        }

        $rows = Earnings::people($contracts, self::VIEWS[$by][1])->get();

        return Csv::download("earnings-by-{$by}", ['ID', ucfirst($by), 'Email', 'Projects', 'Milestones approved', ($by === 'client' ? 'Paid' : 'Earned').' (about, PKR)', 'Waiting (about, PKR)', 'To do (about, PKR)', 'Last approved'], function ($add) use ($rows) {
            foreach ($rows->chunk(300) as $part) {
                $people = User::with('clientProfile')->findMany($part->pluck('person'))->keyBy('id');
                foreach ($part as $row) {
                    $person = $people->get($row->person);
                    $add([$row->person, $person?->display_name, $person?->email, $row->projects, $row->steps, round($row->earned), round($row->waiting), round($row->to_do), $row->last_paid ? substr($row->last_paid, 0, 10) : '']);
                }
            }
        });
    }

    private function filtered(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));
        $like = '%'.addcslashes($search, '%_\\').'%';
        $status = (string) $request->query('status');
        $currency = $this->currency($request);

        return Earnings::contracts($this->day($request, 'from'), $this->day($request, 'to')?->addDay())
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('contracts.title', 'like', $like)
                ->orWhereHas('client', fn ($u) => UserController::search($u, $search))->orWhereHas('freelancer', fn ($u) => UserController::search($u, $search))))
            ->when(array_key_exists($status, Contract::STATUSES), fn ($q) => $q->where('contracts.status', $status))
            ->when($status === 'waiting', fn ($q) => $q->where('contracts.status', Contract::ACTIVE)->whereHas('milestones', fn ($m) => $m->where('status', Milestone::SUBMITTED)))
            ->when($currency, fn ($q) => $q->where('contracts.currency', $currency));
    }

    private function by(Request $request): string
    {
        return isset(self::VIEWS[(string) $request->query('by')]) ? (string) $request->query('by') : 'project';
    }

    private function currency(Request $request): ?string
    {
        return array_key_exists((string) $request->query('currency'), config('marketplace.currencies')) ? (string) $request->query('currency') : null;
    }

    private function day(Request $request, string $key): ?Carbon
    {
        try {
            return $request->filled($key) ? Carbon::createFromFormat('!Y-m-d', (string) $request->query($key)) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
