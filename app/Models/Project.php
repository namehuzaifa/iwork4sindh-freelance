<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const REMOVED = 'removed';

    /** A freelancer accepted an offer: the work goes on in the contract. */
    public const HIRED = 'hired';

    /** talent_scope: only freelancers based in Pakistan see the project and can send a bid */
    public const PAKISTAN_ONLY = 'pakistan';

    public const STATUSES = [self::OPEN => 'Open', self::HIRED => 'Hired', self::CLOSED => 'Closed', self::REMOVED => 'Removed'];

    /** What a project card shows. */
    public const CARD = ['client.clientProfile', 'skills'];

    protected $fillable = [
        'category_id', 'title', 'description', 'budget_type', 'currency', 'budget_min', 'budget_max',
        'size', 'duration', 'duration_days', 'experience_level', 'commitment', 'talent_scope', 'screening_question',
    ];

    protected $attributes = ['status' => self::OPEN, 'is_featured' => false];

    protected function casts(): array
    {
        return [
            'budget_min' => 'float', 'budget_max' => 'float', 'is_featured' => 'boolean', 'package' => 'array',
            'closed_at' => 'datetime', 'removed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The slug never changes, so shared links keep working after an edit.
        static::creating(fn (Project $project) => $project->slug ??= static::makeSlug($project->title));
    }

    private static function makeSlug(string $title): string
    {
        $base = trim(Str::limit(Str::slug(str_replace('/', ' ', $title)), 80, ''), '-') ?: 'project';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The service this project was ordered from; it may be deleted since. The ordered package is in "package". */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** An order waits for this freelancer's answer: nobody else sees the project. */
    public function forFreelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'for_freelancer_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('position')->orderByPivot('position');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class)->orderBy('id');
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_projects');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class)->latestOfMany();
    }

    /** Offers nobody answered can no longer be accepted once the project is closed, removed or filled. */
    public function closePendingOffers(): void
    {
        $this->offers()->where('status', Offer::PENDING)->update(['status' => Offer::CLOSED, 'responded_at' => now()]);
    }

    /** @param array<int, string> $names */
    public function syncSkillNames(array $names): void
    {
        $this->skills()->sync(
            collect(Skill::idsFor($names))->mapWithKeys(fn ($id, $position) => [$id => ['position' => $position]])->all()
        );
    }

    /** Projects that freelancers can find: open, from a client whose account is active. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('projects.status', self::OPEN)->whereHas('client', fn ($client) => $client->visible());
    }

    /**
     * Leaves out orders for another freelancer, and "Pakistan only" projects unless the viewer is a freelancer in
     * Pakistan. The person who posted a project always sees it.
     */
    public function scopeShownTo(Builder $query, ?User $viewer): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('projects.for_freelancer_id')
            ->when($viewer, fn (Builder $q) => $q->orWhere('projects.for_freelancer_id', $viewer->id)->orWhere('projects.user_id', $viewer->id)));
        if (! $viewer?->seesPakistanOnly()) {
            $query->where(fn (Builder $q) => $q->where('projects.talent_scope', '!=', self::PAKISTAN_ONLY)
                ->when($viewer, fn (Builder $q) => $q->orWhere('projects.user_id', $viewer->id)->orWhere('projects.for_freelancer_id', $viewer->id)));
        }
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::REMOVED;
    }

    public function isHired(): bool
    {
        return $this->status === self::HIRED;
    }

    /** Ordered from a service, and still only for the freelancer who offers it. */
    public function isReserved(): bool
    {
        return $this->for_freelancer_id !== null;
    }

    /** Not removed, and the account of the client is active. */
    public function isLive(): bool
    {
        return ! $this->isRemoved() && ! $this->client->isSuspended() && $this->client->email_verified_at !== null;
    }

    /**
     * Closed projects stay readable for people who have the link. Once someone is hired, only the client and that
     * freelancer can open the project. Removed ones are only for their owner. "Pakistan only" projects are for
     * freelancers in Pakistan, and for someone who sent a bid before the client chose that. An order is for the
     * freelancer who offers the service.
     */
    public function isVisibleTo(?User $user): bool
    {
        return match (true) {
            $user?->id === $this->user_id => true,
            ! $this->isLive() => false,
            $this->isHired() => $user !== null && $this->contract?->freelancer_id === $user->id,
            $this->isReserved() => $this->for_freelancer_id === $user?->id,
            $this->talent_scope !== self::PAKISTAN_ONLY => true,
            default => $user !== null && ($user->seesPakistanOnly()
                || $user->proposals()->where('project_id', $this->id)->where('status', '!=', Proposal::WITHDRAWN)->exists()),
        };
    }

    public function acceptsFreelancersFrom(?string $countryCode): bool
    {
        return $this->isReserved() || $this->talent_scope !== self::PAKISTAN_ONLY || $countryCode === 'PK';
    }

    /** "Rs 35,000" or "Rs 1,200 – Rs 2,000/hr" */
    /** The weekly hour limit of an hourly contract, from the time the client asked for when posting. */
    public function weeklyLimit(): int
    {
        return $this->commitment === 'full_time' ? 40 : 30;
    }

    public function getBudgetLabelAttribute(): string
    {
        $from = Money::format($this->budget_min, $this->currency);

        return $this->budget_type === 'hourly' ? "{$from} – ".Money::format($this->budget_max, $this->currency).'/hr' : $from;
    }

    public function getTypeLabelAttribute(): string
    {
        return config("marketplace.budget_types.{$this->budget_type}", '');
    }

    public function getSizeLabelAttribute(): string
    {
        return config("marketplace.project_sizes.{$this->size}", '');
    }

    public function getDurationLabelAttribute(): string
    {
        if ($this->duration_days) {
            return $this->duration_days === 1 ? '1 day' : "{$this->duration_days} days";
        }

        return config("marketplace.durations.{$this->duration}", '');
    }

    /** The range a length in days falls in, for the "Project length" filter. */
    public static function durationFor(int $days): string
    {
        return match (true) {
            $days <= 30 => 'under_1_month',
            $days <= 90 => '1_to_3_months',
            $days <= 180 => '3_to_6_months',
            default => 'over_6_months',
        };
    }

    public function getLevelLabelAttribute(): string
    {
        return config("marketplace.levels.{$this->experience_level}", '');
    }

    public function getCommitmentLabelAttribute(): string
    {
        return config("marketplace.commitments.{$this->commitment}", '');
    }

    public function getTalentLabelAttribute(): string
    {
        return config("marketplace.talent_scopes.{$this->talent_scope}", '');
    }
}
