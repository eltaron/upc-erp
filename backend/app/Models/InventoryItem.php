<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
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

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLow(): bool
    {
        return $this->qty <= $this->min_qty;
    }
}
