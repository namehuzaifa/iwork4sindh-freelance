<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Something a freelancer offers at a fixed price, in one to three packages. An order becomes a project that only this
 * freelancer sees (ServiceOrderController); from there on it works like any other project: bid, accept, contract.
 */
class Service extends Model
{
    public const ACTIVE = 'active';

    public const PAUSED = 'paused';

    public const REMOVED = 'removed';

    /** status => [label, CSS class] */
    public const STATUSES = [self::ACTIVE => ['Live', 'open'], self::PAUSED => ['Paused', 'draft'], self::REMOVED => ['Removed', 'bad']];

    /** What a service card shows. */
    public const CARD = ['user.freelancerProfile', 'category'];

    protected $fillable = [
        'category_id', 'title', 'description', 'currency', 'packages', 'features', 'price_from', 'days_from', 'skills', 'needs', 'faqs', 'images', 'thumbnail',
    ];

    protected $attributes = ['status' => self::ACTIVE];

    protected function casts(): array
    {
        return [
            'packages' => 'array', 'features' => 'array', 'skills' => 'array', 'faqs' => 'array', 'images' => 'array',
            'price_from' => 'float', 'days_from' => 'integer', 'removed_at' => 'datetime', 'rating' => 'float', 'reviews_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The slug never changes, so shared links keep working after an edit.
        static::creating(function (Service $service) {
            $base = trim(Str::limit(Str::slug(str_replace('/', ' ', $service->title)), 80, ''), '-') ?: 'service';
            do {
                $service->slug = $base.'-'.Str::lower(Str::random(6));
            } while (static::where('slug', $service->slug)->exists());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Services this person may find in lists: live, from an active freelancer whose profile they may find too. */
    public function scopeListed(Builder $query, ?User $viewer): void
    {
        $query->where('services.status', self::ACTIVE)
            ->whereHas('user', fn ($user) => $user->visible()->whereHas('freelancerProfile', fn ($profile) => $profile->listed($viewer)));
    }

    /** Adds rating, reviews_count and orders_count: finished orders of this service. */
    public function scopeWithStats(Builder $query): void
    {
        $orders = fn (Builder $from) => $from->join('projects', 'projects.id', '=', 'contracts.project_id')->whereColumn('projects.service_id', 'services.id');
        $reviews = fn () => $orders(Review::visible()->join('contracts', 'contracts.id', '=', 'reviews.contract_id'))->whereColumn('reviews.reviewee_id', 'services.user_id');
        $query->addSelect([
            'rating' => $reviews()->selectRaw('round(avg(reviews.rating), 1)'),
            'reviews_count' => $reviews()->selectRaw('count(*)'),
            'orders_count' => $orders(Contract::query())->whereColumn('contracts.freelancer_id', 'services.user_id')
                ->where('contracts.status', Contract::COMPLETED)->selectRaw('count(*)'),
        ]);
    }

    /** Feedback clients left after ordering this service. */
    public function reviews(): Builder
    {
        return Review::visible()->where('reviewee_id', $this->user_id)
            ->whereHas('contract.project', fn ($project) => $project->where('service_id', $this->id));
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::REMOVED;
    }

    /** "Delivery in 3 days" */
    public static function daysLabel(int $days): string
    {
        return $days.' '.Str::plural('day', $days);
    }

    /** "2 revisions", "Unlimited revisions" */
    public static function revisionsLabel(?int $revisions): string
    {
        return match ($revisions) {
            null => 'Unlimited revisions',
            0 => 'No revisions',
            default => $revisions.' '.Str::plural('revision', $revisions),
        };
    }

    public function priceOf(array $package): string
    {
        return Money::format($package['price'], $this->currency);
    }

    public function getPriceFromLabelAttribute(): string
    {
        return Money::format($this->price_from, $this->currency);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0];
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUSES[$this->status][1];
    }

    public function getUrlAttribute(): string
    {
        return route('services.show', $this->slug);
    }

    /** @return array<int, string> */
    public function getImageUrlsAttribute(): array
    {
        return array_map(fn ($path) => Storage::disk('public')->url($path), $this->images ?? []);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->thumbnail ? Storage::disk('public')->url($this->thumbnail) : ($this->image_urls[0] ?? null);
    }

    /** Every file of this service on the public disk. */
    public function getPathsAttribute(): array
    {
        return array_filter([...($this->images ?? []), $this->thumbnail]);
    }
}
