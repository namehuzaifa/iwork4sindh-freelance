<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A client asks a freelancer to send a proposal for a project. */
class Invitation extends Model
{
    public const PENDING = 'pending';

    public const DECLINED = 'declined';

    protected $fillable = ['project_id', 'freelancer_id', 'message'];

    protected $attributes = ['status' => self::PENDING];

    protected function casts(): array
    {
        return ['declined_at' => 'datetime'];
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }
}
