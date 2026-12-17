<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Employee skill / certification with expiry (alerts reuse HR expiry flow). */
class EmployeeSkill extends Model
{
    use HasMeta;

    protected $table = 'employee_skills';

    protected $guarded = ['id'];

    protected $attributes = ['level' => 'intermediate', 'status' => 'active'];

    public const LEVELS = ['beginner', 'intermediate', 'advanced', 'expert'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->level, self::LEVELS, true)) {
                throw ValidationException::withMessages(['level' => tr('مستوى المهارة غير صالح', 'Invalid skill level')]);
            }
            if ($m->issued_on && $m->expires_on && $m->expires_on->lt($m->issued_on)) {
                throw ValidationException::withMessages(['expires_on' => tr('تاريخ الانتهاء قبل الإصدار', 'Expiry is before issue date')]);
            }
        });
    }

    public function isExpiringWithin(int $days): bool
    {
        return $this->expires_on !== null && $this->status === 'active'
            && $this->expires_on->lte(now()->addDays($days)->startOfDay());
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
