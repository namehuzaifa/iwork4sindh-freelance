<?php

namespace App\Services\Admin;

use App\Models\Contract;
use App\Models\Milestone;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Money per project, for the admin panel. Earned: the milestones that the client approved. Waiting: sent and not yet
 * approved. To do: the rest of a running contract. Hourly contracts have no milestones, so only their rate is known.
 */
class Earnings
{
    /** Orders of the list of projects: value => label */
    public const SORTS = ['earned' => 'Earned most', 'agreed' => 'Highest price', 'waiting' => 'Most waiting for review', 'new' => 'Newest first'];

    /**
     * Contracts with the columns earned, paid_steps and last_paid (between the dates, when given), waiting, to_do, all_steps and done_steps.
     * With dates only contracts that earned something between them.
     */
    public static function contracts(?Carbon $from = null, ?Carbon $to = null): Builder
    {
        $steps = fn () => Milestone::query()->whereColumn('milestones.contract_id', 'contracts.id');
        $approved = fn () => $steps()->where('milestones.status', Milestone::APPROVED)
            ->when($from, fn ($q) => $q->where('milestones.approved_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('milestones.approved_at', '<', $to));
        $open = fn () => $steps()->where('contracts.status', Contract::ACTIVE)->selectRaw('coalesce(sum(milestones.amount), 0)');

        return Contract::query()->select('contracts.*')->addSelect([
            'earned' => $approved()->selectRaw('coalesce(sum(milestones.amount), 0)'),
            'paid_steps' => $approved()->selectRaw('count(*)'),
            'last_paid' => $approved()->selectRaw('max(milestones.approved_at)'),
            'waiting' => $open()->where('milestones.status', Milestone::SUBMITTED),
            'to_do' => $open()->whereNotIn('milestones.status', [Milestone::APPROVED, Milestone::SUBMITTED]),
            'all_steps' => $steps()->selectRaw('count(*)'),
            'done_steps' => $steps()->where('milestones.status', Milestone::APPROVED)->selectRaw('count(*)'),
        ])->withCasts(['earned' => 'float', 'waiting' => 'float', 'to_do' => 'float', 'last_paid' => 'datetime'])
            ->when($from || $to, fn ($q) => $q->whereExists($approved()));
    }

    /** Puts the list in one of the SORTS, by value in rupees. */
    public static function sort(Builder $contracts, string $by): Builder
    {
        $value = fn (string $column) => Money::rupeesSql($column, 'contracts.currency').' desc';

        return (match ($by) {
            'agreed' => $contracts->orderByRaw("contracts.budget_type = 'fixed' desc")->orderByRaw($value('contracts.amount')),
            'waiting' => $contracts->orderByRaw($value('waiting')),
            'new' => $contracts,
            default => $contracts->orderByRaw($value('earned')),
        })->orderByDesc('contracts.id');
    }

    /**
     * What a list of contracts() adds up to: amounts per currency, and about, in rupees.
     *
     * @return array{projects: int, paid_projects: int, steps: int, agreed: array, earned: array, waiting: array, to_do: array, rupees: array<string, float>}
     */
    public static function totals(Builder $contracts): array
    {
        $rows = self::from($contracts)->groupBy('c.currency')->selectRaw("c.currency, count(*) as projects, sum(c.earned > 0) as paid_projects, sum(c.paid_steps) as steps,
            sum(case when c.budget_type = 'fixed' then c.amount else 0 end) as agreed, sum(c.earned) as earned, sum(c.waiting) as waiting, sum(c.to_do) as to_do")->get();
        $amounts = [];
        foreach (['agreed', 'earned', 'waiting', 'to_do'] as $key) {
            $amounts[$key] = $rows->pluck($key, 'currency')->map(fn ($amount) => (float) $amount)->filter()->sortKeysDesc()->all();
            $amounts['rupees'][$key] = collect($amounts[$key])->map(fn ($amount, $currency) => Money::convert($amount, $currency, 'PKR'))->sum();
        }

        return ['projects' => (int) $rows->sum('projects'), 'paid_projects' => (int) $rows->sum('paid_projects'), 'steps' => (int) $rows->sum('steps')] + $amounts;
    }

    /** The same per person, about, in rupees. $side: freelancer_id or client_id. Rows: person, projects, steps, earned, waiting, to_do, last_paid. */
    public static function people(Builder $contracts, string $side): Query
    {
        $sum = fn (string $key) => 'sum('.Money::rupeesSql("c.{$key}", 'c.currency').") as {$key}";

        return self::from($contracts)->groupBy("c.{$side}")
            ->selectRaw("c.{$side} as person, count(*) as projects, sum(c.earned > 0) as paid_projects, sum(c.paid_steps) as steps, max(c.last_paid) as last_paid, {$sum('earned')}, {$sum('waiting')}, {$sum('to_do')}")
            ->orderByDesc('earned')->orderByDesc('projects')->orderBy('person');
    }

    private static function from(Builder $contracts): Query
    {
        return DB::query()->fromSub($contracts->clone()->reorder()->toBase(), 'c');
    }
}
