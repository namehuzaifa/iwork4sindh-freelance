<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * What freelancers and clients do on the website, for admins only (AdminActivity is the same for the admin panel).
 * Chat messages are not in it. Deleted after config('marketplace.activity_keep_days').
 */
class UserActivity extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** First part of an action => [name in the filter, icon] */
    public const GROUPS = [
        'account' => ['Account & logins', 'bi-person-lock'],
        'profile' => ['Profile', 'bi-person-vcard'],
        'project' => ['Projects', 'bi-megaphone'],
        'bid' => ['Bids & invitations', 'bi-send'],
        'contract' => ['Contracts & milestones', 'bi-kanban'],
        'service' => ['Services', 'bi-box-seam'],
        'report' => ['Reports', 'bi-shield-exclamation'],
        'identity' => ['Identity checks', 'bi-person-vcard'],
    ];

    /** Actions with an icon of their own */
    private const ICONS = [
        'account.signed_up' => 'bi-person-plus', 'account.logged_in' => 'bi-box-arrow-in-right', 'account.logged_out' => 'bi-box-arrow-right',
        'account.login_failed' => 'bi-exclamation-triangle', 'account.contacted' => 'bi-envelope', 'service.ordered' => 'bi-bag-check',
        'contract.hired' => 'bi-person-check', 'contract.started' => 'bi-person-check', 'contract.submitted' => 'bi-upload', 'contract.changes' => 'bi-arrow-repeat',
        'contract.approved' => 'bi-check2-circle', 'contract.files' => 'bi-paperclip', 'contract.ended' => 'bi-flag', 'contract.review' => 'bi-star', 'contract.signed' => 'bi-pen',
    ];

    /** What an entry can be about => its page in the admin panel */
    private const PAGES = [
        Project::class => 'admin.projects.show', Proposal::class => 'admin.bids.show', Contract::class => 'admin.contracts.show',
        Service::class => 'admin.services.show', ContractReport::class => 'admin.reports.show',
    ];

    protected $fillable = ['action', 'description', 'ip_address'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Never stops what the person is doing: a failure is only reported. The same thing again within ten minutes
     * (saving a profile a few times, a wrong password) is one entry.
     */
    public static function record(string $action, string $description, ?Model $subject = null, ?User $user = null): void
    {
        try {
            $user ??= Auth::guard('web')->user();
            if (! $user) {
                return;
            }
            $entry = new static(['action' => $action, 'description' => Str::limit($description, 480), 'ip_address' => request()->ip()]);
            $entry->user()->associate($user);
            $entry->forceFill(['subject_type' => $subject?->getMorphClass(), 'subject_id' => $subject?->getKey()]);
            $last = static::where('user_id', $user->id)->latest('id')->first();
            $isSame = $last && $last->created_at->gt(now()->subMinutes(10))
                && $last->only(['action', 'description', 'subject_type', 'subject_id']) == $entry->only(['action', 'description', 'subject_type', 'subject_id']);
            if (! $isSame) {
                $entry->save();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** One part of the list: a key of GROUPS. */
    public function scopeInGroup(Builder $query, string $group): void
    {
        $query->where('user_activities.action', 'like', "{$group}.%");
    }

    /** Work and new accounts, without logins and changes to profiles. */
    public function scopeImportant(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('action', 'account.signed_up')->orWhere(fn ($q) => $q->where('action', 'not like', 'account.%')->where('action', 'not like', 'profile.%')));
    }

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->action] ?? self::GROUPS[Str::before($this->action, '.')][1] ?? 'bi-clock-history';
    }

    /** The page in the admin panel, while what it is about still exists. */
    public function getUrlAttribute(): ?string
    {
        $page = self::PAGES[$this->subject_type] ?? null;

        return $page && $this->subject ? route($page, $this->subject) : null;
    }

    /** Deleted by the daily clean-up (routes/console.php). */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('marketplace.activity_keep_days', 365)));
    }
}
