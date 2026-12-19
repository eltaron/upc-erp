<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Work shift definition with grace + overtime rules. */
class Shift extends Model
{
    use HasMeta;

    protected $table = 'shifts';

    protected $guarded = ['id'];

    protected $attributes = ['grace_minutes' => 10, 'overtime_multiplier' => 1.5, 'is_night' => false, 'status' => 'active'];

    protected function casts(): array
    {
        return ['grace_minutes' => 'integer', 'overtime_after_minutes' => 'integer',
            'overtime_multiplier' => 'decimal:2', 'is_night' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            foreach (['starts_at', 'ends_at'] as $f) {
                if (! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string) $m->{$f})) {
                    throw ValidationException::withMessages([$f => tr('وقت الوردية غير صالح', 'Invalid shift time')]);
                }
            }
            if ((int) $m->grace_minutes < 0 || (float) $m->overtime_multiplier < 1) {
                throw ValidationException::withMessages(['grace_minutes' => tr('قيم الوردية غير صالحة', 'Invalid shift values')]);
            }
            $m->is_night = $m->is_night || $m->ends_at <= $m->starts_at;
        });
    }

    /** Scheduled length in minutes (night shifts wrap past midnight). */
    public function scheduledMinutes(): int
    {
        $start = self::toMinutes($this->starts_at);
        $end = self::toMinutes($this->ends_at);
        if ($end <= $start) {
            $end += 1440;
        }

        return $end - $start;
    }

    public static function toMinutes(?string $time): int
    {
        if (! $time) {
            return 0;
        }
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class);
    }
}
