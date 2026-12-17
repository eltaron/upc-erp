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

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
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
