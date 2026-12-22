<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One step in a milestone's history: work submitted (with its files), changes asked for, or approval. */
class MilestoneUpdate extends Model
{
    public const UPDATED_AT = null;

    public const SUBMITTED = 'submitted';

    public const CHANGES = 'changes';

    public const APPROVED = 'approved';

    protected $fillable = ['type', 'note'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ContractFile::class)->orderBy('id');
    }
}
