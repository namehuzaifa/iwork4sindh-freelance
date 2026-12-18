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

/** A freelancer applies to a project: a price, a timeline and a cover letter. */
class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use HasFactory;

    public const ACTIVE = 'active';

    public const WITHDRAWN = 'withdrawn';

    public const HIRED = 'hired';

    protected $fillable = ['amount', 'currency', 'duration', 'start_date', 'cover_letter', 'screening_answer'];

    protected $attributes = ['status' => self::ACTIVE];

    protected function casts(): array
    {
        return [
            'amount' => 'float', 'start_date' => 'date', 'withdrawn_at' => 'datetime',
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
