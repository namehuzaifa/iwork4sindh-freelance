<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\Identity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** The numbers of the admin dashboard, for a period that ends today and compared with the period before it. */
class Overview
{
    /** Days => label. Long periods are shown per week or month. */
    public const PERIODS = [7 => '7 days', 30 => '30 days', 84 => '12 weeks', 365 => '12 months'];

    public readonly int $days;

    private Carbon $from;

    private Carbon $before;

    /** First and last day of every column of the charts. @var array<int, array{Carbon, Carbon}> */
    private array $parts = [];

    public function __construct(int $days = 30)
    {
        $this->days = isset(self::PERIODS[$days]) ? $days : 30;
        if ($this->days === 365) {
            $this->from = today()->startOfMonth()->subMonths(11);
            for ($i = 0; $i < 12; $i++) {
                $start = $this->from->copy()->addMonths($i);
                $this->parts[] = [$start, $start->copy()->endOfMonth()->startOfDay()];
            }
        } else {
            $size = $this->days === 84 ? 7 : 1;
            $this->from = today()->subDays($this->days - 1);
            for ($start = $this->from->copy(); $start->lte(today()); $start->addDays($size)) {
                $this->parts[] = [$start->copy(), $start->copy()->addDays($size - 1)];
            }
        }
        $this->before = $this->from->copy()->subDays((int) $this->from->diffInDays(today()) + 1);
    }

    /** "1 – 7 Dec", "Dec 2026" or "Mon, 7 Dec" for each column. @return array<int, array{string, string}> [long, short] */
    public function labels(): array
    {
        return array_map(fn ($part) => match (true) {
            $this->days === 365 => [$part[0]->format('F Y'), $part[0]->format('M')],
            $this->days === 84 => [$part[0]->format('j M').' – '.$part[1]->format('j M'), $part[0]->format('j M')],
            default => [$part[0]->format('D, j M'), $part[0]->format('j M')],
        }, $this->parts);
    }

    /** @return array<string, array{total: float, before: float, parts: array<int, float>}> */
    public function series(): array
    {
        return [
            'paid' => $this->count(People::milestones()->where('milestones.status', Milestone::APPROVED), 'milestones.approved_at', 'sum('.People::rupees().')'),
            'approved' => $this->count(Milestone::where('status', Milestone::APPROVED), 'approved_at'),
            'contracts' => $this->count(Contract::query(), 'created_at'),
            'completed' => $this->count(Contract::where('status', Contract::COMPLETED), 'ended_at'),
            'projects' => $this->count(Project::query(), 'created_at'),
            'bids' => $this->count(Proposal::query(), 'created_at'),
            'freelancers' => $this->count(User::where('role', User::FREELANCER), 'created_at'),
            'clients' => $this->count(User::where('role', User::CLIENT), 'created_at'),
        ];
    }

    /** What is going on at this moment. */
    public function now(): array
    {
        $running = People::milestones()->where('contracts.status', Contract::ACTIVE)->where('milestones.status', '!=', Milestone::APPROVED);

        return [
            'users' => User::count(),
            'freelancers' => User::where('role', User::FREELANCER)->count(),
            'clients' => User::where('role', User::CLIENT)->count(),
            'online' => User::online()->count(),
            'online_freelancers' => User::online()->where('role', User::FREELANCER)->count(),
            'open_projects' => Project::open()->count(),
            'waiting_bids' => Proposal::where('status', Proposal::ACTIVE)->whereHas('project', fn ($q) => $q->where('status', Project::OPEN))->count(),
            'active_contracts' => Contract::where('status', Contract::ACTIVE)->count(),
            'open_value' => (float) $running->clone()->selectRaw('sum('.People::rupees().') as value')->value('value'),
            'to_review' => $running->clone()->where('milestones.status', Milestone::SUBMITTED)->count(),
            'paid_ever' => (float) People::milestones()->where('milestones.status', Milestone::APPROVED)->selectRaw('sum('.People::rupees().') as value')->value('value'),
        ];
    }

    /** Things an admin may have to act on: [label, number, icon, address, urgent]. Only what is not zero. */
    public function attention(): Collection
    {
        return collect([
            ['New reports on contracts', ContractReport::where('status', ContractReport::NEW)->count(), 'bi-shield-exclamation', route('admin.reports.index', ['status' => ContractReport::NEW]), true],
            ['Reports under review', ContractReport::where('status', ContractReport::REVIEWING)->count(), 'bi-hourglass-split', route('admin.reports.index', ['status' => ContractReport::REVIEWING]), false],
            ['Identities to check', auth('admin')->user()?->checksIdentity() ? Identity::waiting() : 0, 'bi-person-vcard', route('admin.identity.index'), true],
            ['New messages', ContactMessage::where('status', 'new')->count(), 'bi-envelope', route('admin.messages.index', ['status' => 'new']), true],
            ['Milestones past their date', People::overdue()->count(), 'bi-calendar-x', route('admin.payments.index', ['status' => 'overdue']), true],
            ['Work waiting for the client for over 3 days', People::milestones()->where('contracts.status', Contract::ACTIVE)->where('milestones.status', Milestone::SUBMITTED)->where('milestones.submitted_at', '<', now()->subDays(3))->count(), 'bi-hourglass', route('admin.payments.index', ['status' => 'submitted']), false],
            ['1–2 star reviews in 30 days', Review::visible()->where('rating', '<=', 2)->where('created_at', '>=', today()->subDays(29))->count(), 'bi-star-half', route('admin.reviews.index', ['rating' => 'low', 'state' => 'visible']), false],
            ['New skills to check', Skill::where('is_approved', false)->count(), 'bi-stars', route('admin.skills.index'), false],
            ['Freelancers with an email not verified', User::where('role', User::FREELANCER)->whereNull('email_verified_at')->count(), 'bi-envelope-exclamation', route('admin.freelancers', ['status' => 'unverified']), false],
            ['Clients with an email not verified', User::where('role', User::CLIENT)->whereNull('email_verified_at')->count(), 'bi-envelope-exclamation', route('admin.clients', ['status' => 'unverified']), false],
            ['Suspended freelancers', User::where('role', User::FREELANCER)->where('status', 'suspended')->count(), 'bi-slash-circle', route('admin.freelancers', ['status' => 'suspended']), false],
            ['Suspended clients', User::where('role', User::CLIENT)->where('status', 'suspended')->count(), 'bi-slash-circle', route('admin.clients', ['status' => 'suspended']), false],
        ])->filter(fn ($item) => $item[1])->values();
    }

    /** What became of the projects posted in this period: [label, number]. */
    public function funnel(): array
    {
        $posted = fn () => Project::where('created_at', '>=', $this->from);

        return [
            ['Projects posted', $posted()->count()],
            ['Got at least one bid', $posted()->where(fn ($q) => $q->has('proposals')->orHas('contract'))->count()],
            ['Hired a freelancer', $posted()->has('contract')->count()],
            ['Contract completed', $posted()->whereHas('contract', fn ($q) => $q->where('status', Contract::COMPLETED))->count()],
        ];
    }

    /** Milestones of running contracts: status => [number, about in rupees]. */
    public function milestones(): array
    {
        $rows = People::milestones()->where('contracts.status', Contract::ACTIVE)->selectRaw('milestones.status as step, count(*) as total, sum('.People::rupees().') as value')
            ->groupBy('milestones.status')->toBase()->get()->keyBy('step');

        return array_map(fn ($step) => [(int) ($rows[$step]->total ?? 0), (float) ($rows[$step]->value ?? 0)], array_combine(array_keys(Milestone::STATUSES), array_keys(Milestone::STATUSES)));
    }

    /** People with the highest approved amount in this period; they carry "period_value" and "period_count". */
    public function best(string $role): Collection
    {
        $side = $role === User::CLIENT ? 'client_id' : 'freelancer_id';
        $rows = People::milestones()->where('milestones.status', Milestone::APPROVED)->where('milestones.approved_at', '>=', $this->from)
            ->selectRaw("contracts.{$side} as person, count(*) as total, sum(".People::rupees().') as value')
            ->groupBy('person')->orderByDesc('value')->limit(5)->toBase()->get();
        $users = User::with(['freelancerProfile', 'clientProfile'])->findMany($rows->pluck('person'))->keyBy('id');

        return $rows->filter(fn ($row) => $users->has($row->person))->map(fn ($row) => [$users[$row->person], (int) $row->total, (float) $row->value])->values();
    }

    /** Contracts with the highest approved amount in this period. */
    public function bestProjects(): Collection
    {
        return Earnings::sort(Earnings::contracts($this->from), 'earned')->with(['client.clientProfile', 'freelancer'])->limit(5)->get();
    }

    public function categories(): Collection
    {
        return Category::withCount(['freelancers', 'projects', 'projects as open_count' => fn ($q) => $q->where('status', Project::OPEN)])
            ->orderByDesc('projects_count')->orderByDesc('freelancers_count')->orderBy('name')->get();
    }

    /** The latest work and new accounts, newest first. */
    public function feed(int $limit = 12): Collection
    {
        return UserActivity::with(['user.clientProfile', 'subject'])->important()->latest('id')->limit($limit)->get();
    }

    /** One number per day from the database, added up per column; days before the period count as "before". */
    private function count(Builder $query, string $column, string $what = 'count(*)'): array
    {
        $days = $query->where($column, '>=', $this->before)->selectRaw("date({$column}) as day, {$what} as total")->groupBy('day')->toBase()->pluck('total', 'day');
        $from = $this->from->toDateString();
        $sum = fn (string $start, string $end) => (float) $days->filter(fn ($total, $day) => $day >= $start && $day <= $end)->sum();

        return [
            'total' => (float) $days->filter(fn ($total, $day) => $day >= $from)->sum(),
            'before' => (float) $days->filter(fn ($total, $day) => $day < $from)->sum(),
            'parts' => array_map(fn ($part) => $sum($part[0]->toDateString(), $part[1]->toDateString()), $this->parts),
        ];
    }
}
