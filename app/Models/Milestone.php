<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One step of a fixed-price contract. The freelancer submits the work, the client approves it or asks for changes;
 * approving one milestone starts the next.
 */
class Milestone extends Model
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const SUBMITTED = 'submitted';

    public const CHANGES = 'changes';

    public const APPROVED = 'approved';

    /** status => [label, CSS class] */
    public const STATUSES = [
        self::PENDING => ['Not started', 'draft'],
        self::ACTIVE => ['In progress', 'progress'],
        self::SUBMITTED => ['Waiting for review', 'review'],
        self::CHANGES => ['Changes requested', 'changes'],
        self::APPROVED => ['Approved', 'done'],
    ];

    protected $fillable = ['position', 'title', 'amount', 'due_on', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'due_on' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ContractFile::class)->orderBy('id');
    }

    /** Submissions, change requests and the approval, oldest first. */
    public function updates(): HasMany
    {
        return $this->hasMany(MilestoneUpdate::class)->orderBy('id');
    }

    /** The newest step of the given type, from the loaded history. */
    public function lastUpdate(string $type): ?MilestoneUpdate
    {
        return $this->updates->where('type', $type)->last();
    }

    /** Records a step, e.g. the freelancer's submission with its note. */
    public function record(string $type, User $by, ?string $note = null): MilestoneUpdate
    {
        $update = $this->updates()->make(['type' => $type, 'note' => $note]);
        $update->user_id = $by->id;
        $update->save();

        return $update;
    }

    /** The freelancer can send work for it. */
    public function isOpenForWork(): bool
    {
        return in_array($this->status, [self::ACTIVE, self::CHANGES], true);
    }

    public function getAmountLabelAttribute(): string
    {
        return Money::format($this->amount, $this->contract->currency);
    }

    /** Left undone because the contract ended before it was approved. */
    public function isStopped(): bool
    {
        return $this->status !== self::APPROVED && ! $this->contract->isActive();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isStopped() ? 'Not finished' : (self::STATUSES[$this->status][0] ?? '');
    }

    public function getStatusClassAttribute(): string
    {
        return $this->isStopped() ? 'draft' : (self::STATUSES[$this->status][1] ?? 'draft');
    }

    /** Submitted work reads differently for the two sides. */
    public function labelFor(User $viewer): string
    {
        if ($this->status === self::SUBMITTED && ! $this->isStopped()) {
            return $viewer->id === $this->contract->client_id ? 'Awaiting your review' : 'Submitted · in review';
        }

        return $this->status_label;
    }
}
