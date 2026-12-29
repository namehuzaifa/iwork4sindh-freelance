<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/** An accepted offer: who works for whom, on what terms. Its page is the project workspace. */
class Contract extends Model
{
    public const ACTIVE = 'active';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::ACTIVE => ['In progress', 'progress'], self::COMPLETED => ['Completed', 'done'], self::CANCELLED => ['Cancelled', 'done']];

    protected $fillable = ['title', 'budget_type', 'currency', 'amount', 'weekly_limit', 'start_date', 'end_date', 'scope'];

    protected $attributes = ['status' => self::ACTIVE];

    protected function casts(): array
    {
        return [
            'amount' => 'float', 'weekly_limit' => 'integer', 'start_date' => 'date', 'end_date' => 'date', 'ended_at' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position')->chaperone(); // each milestone knows its contract without a query
    }

    public function files(): HasMany
    {
        return $this->hasMany(ContractFile::class)->latest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ContractEvent::class)->latest('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ContractReport::class)->latest('id');
    }

    public function undertakings(): HasMany
    {
        return $this->hasMany(Undertaking::class);
    }

    public function undertakingOf(User $user): ?Undertaking
    {
        return $this->undertakings->firstWhere('user_id', $user->id);
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /** Problems can be reported while the contract runs and for a while after it ends (e.g. when payment does not come). */
    public function canBeReported(): bool
    {
        return $this->isActive() || ($this->ended_at && $this->ended_at->gt(now()->subDays((int) config('marketplace.report_days'))));
    }

    public function isFixed(): bool
    {
        return $this->budget_type === 'fixed';
    }

    public function isClient(User $user): bool
    {
        return $user->id === $this->client_id;
    }

    /** A line for the Activity tab. */
    public function record(string $type, ?User $user, array $data = []): void
    {
        $event = $this->events()->make(['type' => $type, 'data' => $data ?: null]);
        $event->user_id = $user?->id;
        $event->save();
        if ($user) {
            UserActivity::record("contract.{$type}", $event->describe($this), $this, $user);
        }
    }

    /** An admin stops the contract, e.g. after a dispute or abuse. Both sides can still leave feedback. */
    public function cancel(string $reason): void
    {
        $this->forceFill(['status' => self::CANCELLED, 'ended_at' => now(), 'ended_by' => null, 'cancel_reason' => $reason])->save();
        $this->record('cancelled', null);
    }

    /** One side ends the contract, or nobody: it ended by itself. App\Services\EndContract does the rest. Feedback is saved separately. */
    public function end(?User $by): void
    {
        $this->forceFill(['status' => self::COMPLETED, 'ended_at' => now(), 'ended_by' => $by?->id])->save();
        $this->record($by ? 'ended' : 'auto_ended', $by);
    }

    /**
     * Contracts that end by themselves now: all milestones were approved at least marketplace.auto_end_days ago.
     * Not hourly ones, which have no milestones, and not while the team looks into a report about the contract.
     */
    public function scopeDueToEnd(Builder $query): void
    {
        $before = now()->subDays((int) config('marketplace.auto_end_days'));
        $query->where('status', self::ACTIVE)->where('budget_type', 'fixed')->whereHas('milestones')
            ->whereDoesntHave('milestones', fn ($m) => $m->where(fn ($m) => $m
                ->where('status', '!=', Milestone::APPROVED)->orWhereNull('approved_at')->orWhere('approved_at', '>', $before)))
            ->whereDoesntHave('reports', fn ($report) => $report->where('status', '!=', ContractReport::RESOLVED));
    }

    /** All the work of a running contract is approved, so it only has to be ended. */
    public function isFinished(): bool
    {
        return $this->isActive() && $this->isFixed() && $this->milestones->isNotEmpty()
            && $this->milestones->every(fn (Milestone $m) => $m->status === Milestone::APPROVED);
    }

    /** The day a finished contract ends by itself; null while there is work left. */
    public function endsItselfOn(): ?Carbon
    {
        return $this->isFinished() ? $this->milestones->max('approved_at')?->copy()->addDays((int) config('marketplace.auto_end_days')) : null;
    }

    public function endedByItself(): bool
    {
        return $this->status === self::COMPLETED && ! $this->ended_by && $this->events->contains('type', 'auto_ended');
    }

    public function reviewBy(User $user): ?Review
    {
        return $this->reviews->firstWhere('reviewer_id', $user->id);
    }

    /** [approved milestones, all milestones, approved amount] */
    public function progress(): array
    {
        $approved = $this->milestones->where('status', Milestone::APPROVED);

        return [$approved->count(), $this->milestones->count(), $approved->sum('amount')];
    }

    /** Contracts where the person is the client or the freelancer. */
    public function scopeOf(Builder $query, User $user): void
    {
        $query->where($user->isClient() ? 'client_id' : 'freelancer_id', $user->id);
    }

    /** The person on the other side. */
    public function otherParty(User $user): User
    {
        return $user->is($this->client) ? $this->freelancer : $this->client;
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
