<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Milestone;
use App\Models\MilestoneUpdate;
use App\Models\User;

/** What a client can check about a freelancer before hiring. Only things this site knows for a fact. */
class FreelancerFacts
{
    /** With fewer finished milestones a share of work on time says little. */
    private const ENOUGH = 3;

    public function for(User $freelancer): array
    {
        $contracts = Contract::where('freelancer_id', $freelancer->id);
        [$rating, $reviews] = $freelancer->ratingSummary();
        $completed = (clone $contracts)->where('status', Contract::COMPLETED)->count();

        return [
            'rating' => $rating,
            'reviews' => $reviews,
            'stars' => $reviews ? $freelancer->reviewsReceived()->visible()->groupBy('rating')->selectRaw('rating, count(*) as total')->pluck('total', 'rating')->all() : [],
            'completed' => $completed,
            'active' => (clone $contracts)->where('status', Contract::ACTIVE)->count(),
            'returning' => (clone $contracts)->where('status', '!=', Contract::CANCELLED)->groupBy('client_id')->havingRaw('count(*) > 1')->pluck('client_id')->count(),
            'onTime' => $this->onTime($freelancer),
            'new' => ! $completed && ! $reviews,
        ];
    }

    /** Percent of approved milestones whose work was first submitted by the due date; null when there are too few. */
    private function onTime(User $freelancer): ?int
    {
        $first = MilestoneUpdate::where('type', MilestoneUpdate::SUBMITTED)->groupBy('milestone_id')->selectRaw('milestone_id, min(created_at) as sent_at');
        $row = Milestone::join('contracts', 'contracts.id', '=', 'milestones.contract_id')
            ->leftJoinSub($first, 'first', 'first.milestone_id', '=', 'milestones.id')
            ->where('contracts.freelancer_id', $freelancer->id)->where('milestones.status', Milestone::APPROVED)->whereNotNull('milestones.due_on')
            ->selectRaw('count(*) as total, sum(date(coalesce(first.sent_at, milestones.submitted_at, milestones.approved_at)) <= milestones.due_on) as on_time')->toBase()->first();

        return $row->total >= self::ENOUGH ? (int) round($row->on_time / $row->total * 100) : null;
    }
}
