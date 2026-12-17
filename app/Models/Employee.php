<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Employee. */
class Employee extends Model
{
    use HasMeta;

    protected $table = 'employees';

    protected $guarded = ['id'];

    protected $attributes = ['workforce_type' => 'other', 'employment_type' => 'full_time', 'status' => 'active'];

    public const WORKFORCE_TYPES = ['engineer', 'supervisor', 'technician', 'worker', 'driver', 'admin', 'other'];

    public const EMPLOYMENT_TYPES = ['full_time', 'daily', 'contract'];

    public const STATUSES = ['active', 'on_leave', 'suspended', 'left', 'inactive'];

    protected function casts(): array
    {
        return ['hire_date' => 'date', 'iqama_expiry' => 'date', 'passport_expiry' => 'date', 'contract_end_date' => 'date', 'annual_leave_entitlement' => 'integer', 'salary' => 'decimal:2', 'housing' => 'decimal:2', 'transport' => 'decimal:2', 'daily_rate' => 'decimal:2', 'hourly_rate' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->workforce_type ?? 'other', self::WORKFORCE_TYPES, true)) {
                throw ValidationException::withMessages(['workforce_type' => tr('نوع القوى العاملة غير صالح', 'Invalid workforce type')]);
            }
            if (! in_array($m->employment_type ?? 'full_time', self::EMPLOYMENT_TYPES, true)) {
                throw ValidationException::withMessages(['employment_type' => tr('نوع التوظيف غير صالح', 'Invalid employment type')]);
            }
            if ((float) $m->daily_rate < 0 || (float) $m->hourly_rate < 0) {
                throw ValidationException::withMessages(['daily_rate' => tr('الأجر لا يمكن أن يكون سالبًا', 'Rate cannot be negative')]);
            }
            if ($m->supervisor_id && (int) $m->supervisor_id === (int) $m->id) {
                throw ValidationException::withMessages(['supervisor_id' => tr('لا يمكن أن يكون الموظف مشرف نفسه', 'Employee cannot supervise themselves')]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(EmployeeSkill::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class);
    }

    public function currentAssignment(?string $date = null): ?EmployeeAssignment
    {
        $date ??= now()->toDateString();

        return $this->assignments()->where('status', 'active')
            ->where('starts_on', '<=', $date)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $date))
            ->orderByDesc('starts_on')->first();
    }

    public function crewMemberships(): HasMany
    {
        return $this->hasMany(CrewMember::class);
    }

    public function ledCrews(): HasMany
    {
        return $this->hasMany(Crew::class, 'leader_employee_id');
    }

    public function custodyRecords(): HasMany
    {
        return $this->hasMany(CustodyRecord::class);
    }

    public function workforceTasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    /** Approved annual-leave days taken in a year. */
    public function leaveTaken(int $year): int
    {
        return (int) $this->leaves()->where('type', 'annual')->where('status', 'approved')
            ->whereYear('from_date', $year)->sum('days');
    }

    public function leaveBalance(int $year): int
    {
        return (int) ($this->annual_leave_entitlement ?? 21) - $this->leaveTaken($year);
    }

    public function gross(): float
    {
        return (float) $this->salary + (float) $this->housing + (float) $this->transport;
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'en' && $this->name_en ? $this->name_en : $this->name;
    }
}
