<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use App\Support\Identity;
use App\Support\LocalTime;
use App\Support\Money;

/** What a freelancer can check about a client before applying. Only things this site knows for a fact. */
class ClientFacts
{
    public function for(User $client): array
    {
        $projects = $client->projects()->where('status', '!=', Project::REMOVED)->withExists('contract')->get(['id', 'status', 'for_freelancer_id']);
        $contracts = Contract::where('client_id', $client->id)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        [$rating, $reviews] = $client->ratingSummary();

        return [
            'verified' => Identity::badge($client),
            'rating' => $rating,
            'reviews' => $reviews,
            'posted' => $projects->count(),
            'open' => $projects->where('status', Project::OPEN)->whereNull('for_freelancer_id')->count(), // an order is not open to others
            'hires' => (int) $contracts->sum(),
            'active' => (int) $contracts->get(Contract::ACTIVE, 0),
            'hireRate' => $projects->isEmpty() ? null : (int) round($projects->where('contract_exists', true)->count() / $projects->count() * 100),
            'approved' => $this->approved($client),
            'localTime' => LocalTime::for($client->country_code, $client->city),
        ];
    }

    /** Milestones this client approved, as one amount. The site takes no payments, so it is not called "spent". */
    private function approved(User $client): ?string
    {
        $totals = Milestone::join('contracts', 'contracts.id', '=', 'milestones.contract_id')
            ->where('contracts.client_id', $client->id)->where('milestones.status', Milestone::APPROVED)
            ->groupBy('contracts.currency')->selectRaw('contracts.currency, sum(milestones.amount) as total')->pluck('total', 'currency')
            ->filter(fn ($total) => $total > 0);
        if ($totals->isEmpty()) {
            return null;
        }
        if ($totals->count() === 1) {
            return Money::format(round($totals->first()), $totals->keys()->first());
        }

        return 'About '.Money::format(round($totals->map(fn ($total, $currency) => Money::convert((float) $total, $currency, 'USD'))->sum()), 'USD');
    }
}
