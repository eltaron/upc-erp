<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Maintenance work order for equipment; completing a preventive order
 *  rolls its schedule forward. */
class EquipmentWorkOrder extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const STATUSES = ['open', 'in_progress', 'done', 'cancelled'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'completed_at' => 'datetime', 'cost' => 'decimal:2'];
    }

    public function complete(?float $cost = null, ?string $notes = null): void
    {
        $this->forceFill([
            'status' => 'done', 'completed_at' => now(),
            'cost' => $cost ?? $this->cost, 'notes' => $notes ?? $this->notes,
        ])->save();
        $this->schedule?->markDone();
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EquipmentMaintenanceSchedule::class, 'schedule_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'technician_id');
    }
}
