<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The agreed terms behind a contract. Today they are made when a client accepts a bid (Proposal::toOffer).
 * Offers clients sent before that, with their own terms, can still be accepted or declined by the freelancer.
 */
class Offer extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const DECLINED = 'declined';

    public const WITHDRAWN = 'withdrawn';

    /** Another freelancer was hired, or the project was closed or removed. */
    public const CLOSED = 'closed';

    public const STATUSES = [
        self::PENDING => ['Waiting for an answer', 'review'],
        self::ACCEPTED => ['Accepted', 'open'],
        self::DECLINED => ['Declined', 'done'],
        self::WITHDRAWN => ['Withdrawn by the client', 'done'],
        self::CLOSED => ['No longer available', 'done'],
    ];

    /** Why a freelancer declines: code => what the client reads. */
    public const DECLINE_REASONS = [
        'budget' => 'The budget is too low',
        'timeline' => 'The timeline does not work for me',
        'scope' => 'The scope is not clear or is too large',
        'busy' => 'I am not available right now',
        'fit' => 'This work is not a good fit for me',
        'other' => 'Another reason',
    ];

    protected $fillable = [
        'title', 'budget_type', 'currency', 'amount', 'weekly_limit', 'start_date', 'end_date', 'scope', 'message', 'milestones',
    ];

    protected $attributes = ['status' => self::PENDING];

    protected function casts(): array
    {
        return [
            'amount' => 'float', 'weekly_limit' => 'integer', 'start_date' => 'date', 'end_date' => 'date',
            'milestones' => 'array', 'responded_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /**
     * The contract starts with these terms: the first milestone is under way, other offers for the project close,
     * the project counts as hired and the chat opens. $hiredBy is the client who accepted a bid; without it the
     * freelancer accepted an offer. Run it in a transaction.
     */
    public function startContract(?User $hiredBy = null): Contract
    {
        $project = $this->project;

        $contract = new Contract($this->only((new Contract)->getFillable()));
        $contract->forceFill(['offer_id' => $this->id, 'project_id' => $project->id, 'client_id' => $project->user_id, 'freelancer_id' => $this->freelancer_id])->save();
        $contract->milestones()->createMany(array_map(fn ($m, $i) => [
            'position' => $i + 1, 'title' => $m['title'], 'amount' => $m['amount'], 'due_on' => $m['due_on'], 'status' => $i === 0 ? 'active' : 'pending',
        ], $this->milestones ?? [], array_keys($this->milestones ?? [])));

        $this->forceFill(['status' => self::ACCEPTED, 'responded_at' => now()])->save();
        $project->closePendingOffers(); // offers to other freelancers
        $this->proposal?->forceFill(['status' => Proposal::HIRED])->save();
        $this->proposal?->undertaking()->update(['contract_id' => $contract->id]); // the freelancer signed it with the bid
        $project->forceFill(['status' => Project::HIRED])->save();
        if ($hiredBy) {
            $contract->record('hired', $hiredBy);
            Conversation::forContract($contract, "{$hiredBy->display_name} accepted {$this->freelancer->full_name}’s proposal. The contract has started.");
        } else {
            $contract->record('started', $this->freelancer);
            Conversation::forContract($contract);
        }

        return $contract;
    }

    public function getAmountLabelAttribute(): string
    {
        return Money::format($this->amount, $this->currency).($this->budget_type === 'hourly' ? '/hr' : '');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0];
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUSES[$this->status][1];
    }
}
