<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Audit trail: who did what in the admin panel. Rows are only ever added. */
class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'action', 'description', 'subject_type', 'subject_id', 'ip_address'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(string $action, string $description, ?Model $subject = null, ?Admin $admin = null): void
    {
        static::create([
            'admin_id' => ($admin ?? Auth::guard('admin')->user())?->id,
            'action' => $action,
            'description' => Str::limit($description, 490),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()->ip(),
        ]);
    }
}
