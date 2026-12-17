<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Preventive-maintenance schedule driven by calendar days and/or
 * operating hours — whichever comes first makes it due.
 */
class EquipmentMaintenanceSchedule extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected $table = 'equipment_maintenance_schedules';

    protected function casts(): array
    {
        return ['last_done_on' => 'date', 'next_due_on' => 'date',
            'interval_hours' => 'decimal:2', 'next_due_hours' => 'decimal:2', 'last_done_hours' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $m->recomputeNextDue();
        });
    }

    public function recomputeNextDue(): void
    {
        if ($this->interval_days) {
            $base = $this->last_done_on ?? now();
            $this->next_due_on = $base->copy()->addDays((int) $this->interval_days)->toDateString();
        }
        if ($this->interval_hours) {
            $this->next_due_hours = round((float) ($this->last_done_hours ?? 0) + (float) $this->interval_hours, 2);
        }
    }

    public function isDue(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->next_due_on && $this->next_due_on->lte(now())) {
            return true;
        }
        $hours = (float) ($this->equipment?->operating_hours ?? 0);

        return $this->next_due_hours !== null && $hours >= (float) $this->next_due_hours;
    }

    public function dueInDays(): ?int
    {
        return $this->next_due_on ? (int) now()->startOfDay()->diffInDays($this->next_due_on, false) : null;
    }

    public function markDone(?float $atHours = null): void
    {
        $this->forceFill([
            'last_done_on' => now()->toDateString(),
            'last_done_hours' => $atHours ?? (float) ($this->equipment?->operating_hours ?? 0),
        ])->save(); // saving hook recomputes next due
        $this->equipment?->forceFill(['next_service' => $this->next_due_on])->save();
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(EquipmentWorkOrder::class, 'schedule_id');
    }
}
