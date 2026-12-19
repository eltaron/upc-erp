<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Staff account (ERP). Access is controlled by the role's module list. */
class User extends Authenticatable
{
    use HasFactory, HasMeta, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'session_version' => 'integer',
        ];
    }

    /** Linked workforce/HR record (self-service), if any. */
    public function employee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Platform team account (manages tenants/plans) vs tenant staff. */
    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    public function canAccess(string $module): bool
    {
        return $this->status === 'active' && (bool) $this->role?->allows($module);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
    }
}
