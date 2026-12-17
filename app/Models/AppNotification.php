<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/** In-app notification for staff. */
class AppNotification extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'app_notifications';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Notifications visible to a staff member (direct, by role, or broadcast). */
    public function scopeFor($q, User $user)
    {
        return $q->where(fn ($w) => $w->where('user_id', $user->id)
            ->orWhere('role_slug', $user->role?->slug)
            ->orWhere(fn ($b) => $b->whereNull('user_id')->whereNull('role_slug')));
    }
}
