<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use App\Models\Concerns\LineItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Purchase-order line item (received_qty tracked by goods receipts). */
class PurchaseOrderItem extends Model
{
    use HasMeta, LineItem;

    protected $table = 'purchase_order_items';

    protected $guarded = ['id'];

    protected string $parentRelation = 'purchaseOrder';

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2', 'received_qty' => 'decimal:2'];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function outstandingQty(): float
    {
        return max(0, (float) $this->qty - (float) $this->received_qty);
    }

}
