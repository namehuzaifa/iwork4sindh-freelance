<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['super_admin' => 'Super admin', 'moderator' => 'Moderator'];

    protected $fillable = ['name', 'email', 'password', 'role', 'checks_identity', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'moderator', 'is_active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'checks_identity' => 'boolean', 'two_factor' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function isSuper(): bool
    {
        return $this->role === 'super_admin';
    }

    /** May open identity documents and decide about them: super admins, and moderators who were given it. */
    public function checksIdentity(): bool
    {
        return $this->isSuper() || $this->checks_identity;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
