<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Stock item. */
class InventoryItem extends Model
{
    use HasMeta;

    protected $table = 'inventory_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'min_qty' => 'decimal:2', 'cost' => 'decimal:2'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Running balance: legacy opening qty + signed movements.
     * With a warehouse, opening qty counts toward that warehouse when the
     * item belongs to it or has no warehouse assigned yet (legacy rows).
     */
    public function balance(?int $warehouseId = null, ?int $excludeMovementId = null): float
    {
        $q = $this->movements()->withoutGlobalScope('tenant');
        if ($warehouseId !== null) {
            $q->where('warehouse_id', $warehouseId);
        }
        if ($excludeMovementId) {
            $q->whereKeyNot($excludeMovementId);
        }
        $opening = ($warehouseId === null || $this->warehouse_id === null || (int) $this->warehouse_id === $warehouseId)
            ? (float) $this->qty : 0.0;

        return round($opening + (float) $q->sum('qty'), 2);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLow(): bool
    {
        return $this->qty <= $this->min_qty;
    }
}
