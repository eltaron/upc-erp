<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Daily attendance. Late/early/worked/overtime minutes are computed from
 * the employee's shift (assignment shift → employee shift → row shift)
 * whenever check-in/out or shift changes. Locked rows are immutable
 * (payroll-ready) except by forceFill in approval flows.
 */
class Attendance extends Model
{
    use HasMeta;

    protected $table = 'attendances';

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'present', 'source' => 'manual', 'approval_status' => 'draft'];

    public const STATUSES = ['present', 'late', 'absent', 'leave', 'half_day'];

    public const SOURCES = ['manual', 'supervisor', 'self', 'pwa'];

    public const APPROVALS = ['draft', 'approved', 'locked'];

    protected function casts(): array
    {
        return ['date' => 'date', 'approved_at' => 'datetime',
            'late_minutes' => 'integer', 'early_leave_minutes' => 'integer',
            'worked_minutes' => 'integer', 'overtime_minutes' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة الحضور غير صالحة', 'Invalid attendance status')]);
            }
            if (! in_array($m->source ?? 'manual', self::SOURCES, true)) {
                throw ValidationException::withMessages(['source' => tr('مصدر الحضور غير صالح', 'Invalid attendance source')]);
            }
            if ($m->exists && $m->getOriginal('approval_status') === 'locked'
                && $m->approval_status === 'locked'
                && collect($m->getDirty())->except(['updated_at'])->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'approval_status' => tr('سجل الحضور مقفل للرواتب ولا يمكن تعديله', 'Attendance is locked for payroll and cannot be edited'),
                ]);
            }
            $m->computeMinutes();
        });
    }

    /** Resolve the shift that applies to this row. */
    public function resolveShift(): ?Shift
    {
        if ($this->shift_id) {
            return Shift::find($this->shift_id);
        }
        $employee = $this->employee_id ? Employee::find($this->employee_id) : null;
        if (! $employee) {
            return null;
        }
        $assignment = $this->date ? $employee->currentAssignment($this->date->toDateString()) : null;
        if ($assignment?->shift_id) {
            return Shift::find($assignment->shift_id);
        }

        return $employee->shift_id ? Shift::find($employee->shift_id) : null;
    }

    public function computeMinutes(): void
    {
        $shift = $this->resolveShift();
        if (! $shift || ! $this->check_in) {
            $this->late_minutes = 0;
            $this->early_leave_minutes = 0;
            $this->worked_minutes = 0;
            $this->overtime_minutes = 0;

            return;
        }
        $start = Shift::toMinutes($shift->starts_at);
        $end = Shift::toMinutes($shift->ends_at);
        if ($end <= $start) {
            $end += 1440; // night shift
        }
        $in = Shift::toMinutes(substr((string) $this->check_in, 0, 5));
        // Night shift: an early-morning check-in belongs to the previous evening's shift
        if ($end > 1440 && $in < $start - 720) {
            $in += 1440;
        }
        $this->late_minutes = max(0, $in - ($start + (int) $shift->grace_minutes));
        if ($this->check_out) {
            $out = Shift::toMinutes(substr((string) $this->check_out, 0, 5));
            if ($out <= $in) {
                $out += 1440;
            }
            $this->worked_minutes = max(0, $out - $in);
            $this->early_leave_minutes = max(0, $end - $out);
            $threshold = $shift->overtime_after_minutes ?? $shift->scheduledMinutes();
            $this->overtime_minutes = max(0, $this->worked_minutes - (int) $threshold);
        } else {
            $this->worked_minutes = 0;
            $this->early_leave_minutes = 0;
            $this->overtime_minutes = 0;
        }
        if (in_array($this->status, ['present', 'late'], true)) {
            $this->status = $this->late_minutes > 0 ? 'late' : 'present';
        }
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
