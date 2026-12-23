<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\ProposalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/** A freelancer applies to a project: a price, a timeline and a cover letter. */
class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use HasFactory;

    public const ACTIVE = 'active';

    public const WITHDRAWN = 'withdrawn';

    public const HIRED = 'hired';

    /** The one milestone of a fixed-price bid that is paid in one go. */
    public const ONE_PAYMENT = 'Complete the project';

    protected $fillable = ['amount', 'currency', 'milestones', 'duration', 'start_date', 'cover_letter', 'screening_answer'];

    protected $attributes = ['status' => self::ACTIVE];

    protected function casts(): array
    {
        return [
            'amount' => 'float', 'milestones' => 'array', 'start_date' => 'date', 'withdrawn_at' => 'datetime',
            'viewed_at' => 'datetime', 'shortlisted_at' => 'datetime', 'archived_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProposalAttachment::class)->orderBy('id');
    }

    /** Signed by the freelancer with the bid; bids from before December 2026 may not have one. */
    public function undertaking(): HasOne
    {
        return $this->hasOne(Undertaking::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function latestOffer(): HasOne
    {
        return $this->hasOne(Offer::class)->latestOfMany();
    }

    /** Proposals a client can read: not withdrawn, from a freelancer whose account is active. */
    public function scopeReceived(Builder $query): void
    {
        $query->where('proposals.status', '!=', self::WITHDRAWN)->whereHas('freelancer', fn ($user) => $user->visible());
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /** Fixed price: the freelancer's milestones, or one payment for the whole project. Hourly: none. */
    public function paymentMilestones(): array
    {
        if ($this->project->budget_type !== 'fixed') {
            return [];
        }

        return $this->milestones ?: [['title' => self::ONE_PAYMENT, 'amount' => $this->amount, 'due_on' => $this->deliveryDate()?->toDateString()]];
    }

    /** An order: the package's delivery time counts from the start, unless the freelancer chose another duration. */
    public function deliveryDate(): ?Carbon
    {
        $days = $this->project->package['days'] ?? null;

        return $days && $this->duration === self::durationFor($days) ? $this->start_date->max(today())->addDays($days) : null;
    }

    /** The choice of "Estimated duration" that a number of days falls in. */
    public static function durationFor(int $days): string
    {
        return match (true) {
            $days < 7 => 'under_1_week',
            $days <= 14 => '1_to_2_weeks',
            $days <= 30 => '2_to_4_weeks',
            $days <= 90 => '1_to_3_months',
            $days <= 180 => '3_to_6_months',
            default => 'over_6_months',
        };
    }

    /** Changes whenever the freelancer changes the price or timeline, so a client never accepts terms they did not see. */
    public function termsKey(): string
    {
        $milestones = array_map(fn ($m) => [(string) $m['title'], round((float) $m['amount'], 2), $m['due_on'] ?? null], $this->milestones ?? []);

        return sha1(json_encode([round((float) $this->amount, 2), $this->currency, $this->duration, $this->start_date?->toDateString(), $milestones]));
    }

    /**
     * The bid as the terms of a contract, not saved yet. The client accepts them as they are: the hourly limit is the
     * weekly time the client chose when posting, and a start date that has passed becomes today.
     */
    public function toOffer(): Offer
    {
        $project = $this->project;
        $hourly = $project->budget_type === 'hourly';
        $offer = $project->offers()->make([
            'title' => $project->title, 'budget_type' => $project->budget_type, 'currency' => $this->currency, 'amount' => $this->amount,
            'weekly_limit' => $hourly ? $project->weeklyLimit() : null,
            'start_date' => $this->start_date->lt(today()) ? today() : $this->start_date,
            'scope' => $project->description,
            'milestones' => $hourly ? null : $this->paymentMilestones(),
        ]);
        $offer->proposal()->associate($this);
        $offer->freelancer_id = $this->user_id;

        return $offer;
    }

    /** "Rs 30,000" or "$12/hr": a rate for hourly projects. */
    public function getAmountLabelAttribute(): string
    {
        return Money::format($this->amount, $this->currency).($this->project->budget_type === 'hourly' ? '/hr' : '');
    }

    public function getDurationLabelAttribute(): string
    {
        return config("marketplace.proposal_durations.{$this->duration}", '');
    }
}
