<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Site assignment: employee → project/crew/shift for a date range.
 * Active assignments for one employee may not overlap.
 */
class EmployeeAssignment extends Model
{
    use HasMeta;

    protected $table = 'employee_assignments';

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'active'];

    public const STATUSES = ['active', 'completed', 'cancelled'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة التكليف غير صالحة', 'Invalid assignment status')]);
            }
            if ($m->ends_on && $m->starts_on && $m->ends_on->lt($m->starts_on)) {
                throw ValidationException::withMessages(['ends_on' => tr('تاريخ النهاية قبل البداية', 'End date is before start date')]);
            }
            if ($m->status === 'active' && $m->starts_on) {
                $start = $m->starts_on->toDateString();
                $end = $m->ends_on?->toDateString() ?? '9999-12-31';
                $overlap = static::withoutTenantScope()
                    ->where('employee_id', $m->employee_id)->where('status', 'active')
                    ->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))
                    ->where('starts_on', '<=', $end)
                    ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $start))
                    ->exists();
                if ($overlap) {
                    throw ValidationException::withMessages([
                        'starts_on' => tr('يوجد تكليف نشط متداخل لهذا الموظف في نفس الفترة', 'Employee already has an overlapping active assignment'),
                    ]);
                }
            }
        });
    }

    public function isCurrent(?string $date = null): bool
    {
        $date ??= now()->toDateString();

        return $this->status === 'active'
            && $this->starts_on->toDateString() <= $date
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $date);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
