<?php

namespace App\Services\Admin;

use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What freelancers and clients do on the site, in numbers, for the admin panel. The site moves no money: what a client
 * "paid" and a freelancer "earned" is the amount of the approved milestones. Hourly contracts have no milestones, so
 * their amount is not known here.
 */
class People
{
    /** Orders of the list of freelancers and of clients: value => [label, column] */
    public const FREELANCER_SORTS = ['earned' => ['Earned most', 'earned'], 'bids' => ['Most bids', 'bids_count'], 'active' => ['Most active contracts', 'active_contracts'],
        'completed' => ['Most completed', 'completed_contracts'], 'rating' => ['Best rated', 'rating'], 'online' => ['Last online', 'last_seen_at']];

    public const CLIENT_SORTS = ['spent' => ['Paid most', 'earned'], 'projects' => ['Most projects', 'projects_count'], 'active' => ['Most active contracts', 'active_contracts'],
        'review' => ['Most work to review', 'waiting_milestones'], 'rating' => ['Best rated', 'rating'], 'online' => ['Last online', 'last_seen_at']];

    /** Freelancers with the columns bids_count, won_count and those of withWork(). */
    public static function freelancers(): Builder
    {
        return self::withWork(User::query()->where('role', User::FREELANCER)->with('freelancerProfile.category')
            ->select('users.*')->withCount(['proposals as bids_count', 'proposals as won_count' => fn ($q) => $q->where('status', Proposal::HIRED)]), 'freelancer_id');
    }

    /** Clients with the columns projects_count, open_projects, bids_count (received) and those of withWork(). */
    public static function clients(): Builder
    {
        return self::withWork(User::query()->where('role', User::CLIENT)->with('clientProfile')
            ->select('users.*')->withCount(['projects', 'projects as open_projects' => fn ($q) => $q->where('status', Project::OPEN)])
            ->addSelect(['bids_count' => Proposal::query()->join('projects', 'projects.id', '=', 'proposals.project_id')->whereColumn('projects.user_id', 'users.id')
                ->where('proposals.status', '!=', Proposal::WITHDRAWN)->selectRaw('count(*)')]), 'client_id');
    }

    /** Adds contracts, milestones, money (earned, about, in rupees) and rating. $side: the column of contracts with the person. */
    private static function withWork(Builder $query, string $side): Builder
    {
        $contracts = fn (string $status) => Contract::query()->whereColumn("contracts.{$side}", 'users.id')->where('contracts.status', $status)->selectRaw('count(*)');
        $milestones = fn () => self::milestones()->whereColumn("contracts.{$side}", 'users.id');
        $reviews = fn () => Review::query()->visible()->whereColumn('reviews.reviewee_id', 'users.id');

        return $query->addSelect([
            'active_contracts' => $contracts(Contract::ACTIVE),
            'completed_contracts' => $contracts(Contract::COMPLETED),
            'all_milestones' => $milestones()->selectRaw('count(*)'),
            'approved_milestones' => $milestones()->where('milestones.status', Milestone::APPROVED)->selectRaw('count(*)'),
            'waiting_milestones' => $milestones()->where('milestones.status', Milestone::SUBMITTED)->where('contracts.status', Contract::ACTIVE)->selectRaw('count(*)'),
            'earned' => $milestones()->where('milestones.status', Milestone::APPROVED)->selectRaw('coalesce(sum('.self::rupees().'), 0)'),
            'rating' => $reviews()->selectRaw('avg(rating)'),
            'reviews_count' => $reviews()->selectRaw('count(*)'),
        ])->withCasts(['earned' => 'float', 'rating' => 'float']);
    }

    /** Milestones together with their contract, for conditions on both. */
    public static function milestones(): Builder
    {
        return Milestone::query()->join('contracts', 'contracts.id', '=', 'milestones.contract_id');
    }

    /** Milestones of running contracts whose date has passed without an approval. */
    public static function overdue(): Builder
    {
        return self::milestones()->where('contracts.status', Contract::ACTIVE)->where('milestones.status', '!=', Milestone::APPROVED)
            ->whereNotNull('milestones.due_on')->where('milestones.due_on', '<', today());
    }

    public static function rupees(): string
    {
        return Money::rupeesSql('milestones.amount', 'contracts.currency');
    }

    /**
     * Everything about one person.
     *
     * @return array{contracts: Collection, milestones: array, paid: array, open: array, overdue: int, bids: array, projects: array, invitations: int, months: Collection}
     */
    public static function numbers(User $user): array
    {
        $side = $user->isClient() ? 'client_id' : 'freelancer_id';
        $steps = self::milestones()->where("contracts.{$side}", $user->id)
            ->selectRaw('milestones.status as step, contracts.status as contract, contracts.currency, count(*) as total, sum(milestones.amount) as amount')
            ->groupBy('milestones.status', 'contracts.status', 'contracts.currency')->toBase()->get();
        $stages = self::stages($steps);
        $bids = $user->isClient()
            ? Proposal::whereHas('project', fn ($q) => $q->where('user_id', $user->id))->where('proposals.status', '!=', Proposal::WITHDRAWN)
            : $user->proposals()->getQuery();

        return [
            'contracts' => Contract::where($side, $user->id)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'milestones' => [
                'all' => (int) $steps->sum('total'),
                'approved' => $stages['approved']['count'],
                'waiting' => $stages['submitted']['count'],
                'working' => $stages['working']['count'],
                'later' => $stages['pending']['count'],
            ],
            'stages' => $stages,
            'overdue' => self::overdue()->where("contracts.{$side}", $user->id)->count(),
            'bids' => self::bidCounts($bids),
            'projects' => $user->isClient() ? $user->projects()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all() : [],
            'invitations' => $user->isClient() ? $user->projects()->withCount('invitations')->get(['id'])->sum('invitations_count') : $user->invitations()->count(),
            'months' => self::months(self::milestones()->where("contracts.{$side}", $user->id)),
        ];
    }

    /**
     * How far milestones are, with their money. What was left when a contract stopped is in none of them.
     *
     * @param  Collection  $rows  milestones() grouped by status, contract status and currency: step, contract, currency, total, amount
     * @return array<string, array{count: int, amounts: array<string, float>}> approved, submitted, working, pending
     */
    public static function stages(Collection $rows): array
    {
        $running = $rows->where('contract', Contract::ACTIVE);

        return array_map(fn (Collection $stage) => [
            'count' => (int) $stage->sum('total'),
            'amounts' => $stage->groupBy('currency')->map(fn ($group) => (float) $group->sum('amount'))->all(),
        ], [
            'approved' => $rows->where('step', Milestone::APPROVED),
            'submitted' => $running->where('step', Milestone::SUBMITTED),
            'working' => $running->whereIn('step', [Milestone::ACTIVE, Milestone::CHANGES]),
            'pending' => $running->where('step', Milestone::PENDING),
        ]);
    }

    /**
     * How bids ended: "lost" is a bid on a project that hired someone else or was closed.
     *
     * @return array{all: int, waiting: int, hired: int, lost: int, withdrawn: int}
     */
    public static function bidCounts(Builder $bids): array
    {
        $rows = $bids->clone()->join('projects as p', 'p.id', '=', 'proposals.project_id')
            ->selectRaw('proposals.status as bid, p.status as project, count(*) as total')->groupBy('proposals.status', 'p.status')->toBase()->get();
        $active = $rows->where('bid', Proposal::ACTIVE);

        return [
            'all' => (int) $rows->sum('total'),
            'waiting' => (int) $active->where('project', Project::OPEN)->sum('total'),
            'hired' => (int) $rows->where('bid', Proposal::HIRED)->sum('total'),
            'lost' => (int) $active->where('project', '!=', Project::OPEN)->sum('total'),
            'withdrawn' => (int) $rows->where('bid', Proposal::WITHDRAWN)->sum('total'),
        ];
    }

    /** Approved amount per month, about, in rupees, for the last 12 months. */
    public static function months(Builder $milestones): Collection
    {
        $from = today()->startOfMonth()->subMonths(11);
        $amounts = $milestones->where('milestones.status', Milestone::APPROVED)->where('milestones.approved_at', '>=', $from)
            ->selectRaw("date_format(milestones.approved_at, '%Y-%m') as month, sum(".self::rupees().') as amount')->groupBy('month')->toBase()->pluck('amount', 'month');

        return collect(range(0, 11))->map(function (int $i) use ($from, $amounts) {
            $month = $from->copy()->addMonths($i);

            return ['label' => $month->format('F Y'), 'short' => $month->format('M'), 'values' => [round((float) $amounts->get($month->format('Y-m')))]];
        });
    }
}
