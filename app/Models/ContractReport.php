<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A problem on a contract, reported by the client or the freelancer with proof. Only the person who reported it
 * and the iWork4Sindh team see it; the other side is not told. The team answers with a note when it is resolved.
 */
class ContractReport extends Model
{
    public const NEW = 'new';

    public const REVIEWING = 'reviewing';

    public const RESOLVED = 'resolved';

    public const STATUSES = [self::NEW => ['New', 'progress'], self::REVIEWING => ['Under review', 'review'], self::RESOLVED => ['Resolved', 'open']];

    /** reason => [label, who can choose it (null: both)] */
    public const REASONS = [
        'payment' => ['Not paying for approved work', User::FREELANCER],
        'delivery' => ['Work not delivered', User::CLIENT],
        'commitment' => ['Not doing what was agreed (deadlines, scope or quality)', null],
        'unresponsive' => ['Stopped responding', null],
        'off_platform' => ['Asked to work, talk or pay outside this website', null],
        'abuse' => ['Rude, abusive or threatening', null],
        'fraud' => ['Scam or fake work', null],
        'other' => ['Something else', null],
    ];

    protected $fillable = ['reason', 'details'];

    protected $attributes = ['status' => self::NEW];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    /** The reasons a client or a freelancer can choose. */
    public static function reasonsFor(User $user): array
    {
        return array_map(fn ($r) => $r[0], array_filter(self::REASONS, fn ($r) => $r[1] === null || $r[1] === $user->role));
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'handled_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ContractReportFile::class);
    }

    public function isOpen(): bool
    {
        return $this->status !== self::RESOLVED;
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason][0] ?? $this->reason;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'review';
    }
}
