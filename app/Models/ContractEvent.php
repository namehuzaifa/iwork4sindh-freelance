<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a contract's Activity tab. The text is built when shown, so a renamed person shows their new name. */
class ContractEvent extends Model
{
    public const UPDATED_AT = null;

    /** type => [icon, green?] */
    public const TYPES = [
        'started' => ['bi-flag', true],
        'hired' => ['bi-flag', true],
        'submitted' => ['bi-upload', false],
        'changes' => ['bi-arrow-repeat', false],
        'approved' => ['bi-check2-circle', true],
        'files' => ['bi-paperclip', false],
        'ended' => ['bi-flag-fill', false],
        'auto_ended' => ['bi-flag-fill', false],
        'review' => ['bi-star', false],
        'cancelled' => ['bi-x-octagon', false],
    ];

    protected $fillable = ['type', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTextAttribute(): string
    {
        $who = $this->user?->display_name ?? 'Someone';
        $title = $this->data['title'] ?? '';
        $count = (int) ($this->data['count'] ?? 1);

        return match ($this->type) {
            'started' => "{$who} accepted the offer. The contract started.",
            'hired' => "{$who} accepted the proposal. The contract started.",
            'submitted' => "{$who} submitted “{$title}” for review".(($files = (int) ($this->data['count'] ?? 0)) ? " with {$files} ".($files === 1 ? 'file' : 'files') : ''),
            'changes' => "{$who} asked for changes to “{$title}”",
            'approved' => "{$who} approved “{$title}”",
            'files' => "{$who} shared {$count} ".($count === 1 ? 'file' : 'files'),
            'ended' => "{$who} ended the contract",
            'auto_ended' => 'The contract ended by itself, because all the work was approved',
            'review' => "{$who} left feedback",
            'cancelled' => 'The '.site('name').' team cancelled the contract',
            default => $who,
        };
    }

    /** The same for the activity log of admins, where the name of the person stands beside it. */
    public function describe(Contract $contract): string
    {
        $step = '“'.($this->data['title'] ?? '').'”';
        $count = (int) ($this->data['count'] ?? 0);
        $files = $count.' '.($count === 1 ? 'file' : 'files');

        return match ($this->type) {
            'started' => 'Accepted the offer for',
            'hired' => "Hired {$contract->freelancer->full_name} for {$contract->amount_label}:",
            'submitted' => "Submitted {$step}".($count ? " with {$files}" : '').' for review in',
            'changes' => "Asked for changes to {$step} in",
            'approved' => "Approved {$step} in",
            'files' => "Shared {$files} in",
            'ended' => 'Ended the contract',
            'review' => 'Left feedback for',
            default => 'Changed the contract',
        }." “{$contract->title}”";
    }

    public function getIconAttribute(): string
    {
        return self::TYPES[$this->type][0] ?? 'bi-clock-history';
    }

    public function getIsGreenAttribute(): bool
    {
        return self::TYPES[$this->type][1] ?? false;
    }
}
