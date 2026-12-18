<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailOtp extends Model
{
    use MassPrunable;

    protected $fillable = ['user_id', 'purpose', 'target', 'code_hash', 'attempts', 'expires_at', 'sent_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'sent_at' => 'datetime', 'attempts' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Deleted by the daily clean-up (routes/console.php) a day after they expire. */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<', now()->subDay());
    }
}
