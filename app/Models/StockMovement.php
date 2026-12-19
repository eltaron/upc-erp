<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Stock in / out / goods receipt. qty is signed (+ in, − out); type
 * in|receipt forces +, out forces −, adjustment keeps the given sign.
 * Issues driving the running balance (opening qty + movements, per
 * warehouse when set) below zero are rejected unless
 * config('upc.inventory.allow_negative_stock'). A movement linked to a
 * purchase-order item is a goods receipt: it increments received_qty
 * and refreshes the PO receipt status.
 */
class StockMovement extends Model
{
    use HasMeta;

    protected $table = 'stock_movements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'date' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (StockMovement $m) {
            $m->type = in_array($m->type, ['in', 'out', 'receipt', 'adjustment'], true)
                ? $m->type
                : ((float) $m->qty < 0 ? 'out' : 'in');
            if (in_array($m->type, ['in', 'receipt'], true)) {
                $m->qty = abs((float) $m->qty);
            } elseif ($m->type === 'out') {
                $m->qty = -abs((float) $m->qty);
            }
            $m->date ??= now()->toDateString();

            if (! config('upc.inventory.allow_negative_stock', false) && (float) $m->qty < 0) {
                $item = $m->item()->withoutGlobalScope('tenant')->first();
                if ($item) {
                    $exclude = $m->exists ? $m->id : null;
                    $total = $item->balance(null, $exclude) + (float) $m->qty;
                    $wh = $m->warehouse_id ? $item->balance((int) $m->warehouse_id, $exclude) + (float) $m->qty : $total;
                    if ($total < 0 || $wh < 0) {
                        throw ValidationException::withMessages([
                            'qty' => tr('الكمية غير كافية في المخزون', 'Insufficient stock for this issue'),
                        ]);
                    }
                }
            }

            if ($m->purchase_order_item_id && (float) $m->qty > 0) {
                $line = $m->purchaseOrderItem()->withoutGlobalScope('tenant')->first();
                if ($line) {
                    $already = (float) $line->received_qty
                        - ($m->exists ? max(0, (float) $m->getOriginal('qty')) : 0);
                    if ($already + (float) $m->qty > (float) $line->qty) {
                        throw ValidationException::withMessages([
                            'qty' => tr('كمية الاستلام أكبر من الكمية المطلوبة', 'Received quantity exceeds the ordered quantity'),
                        ]);
                    }
                }
            }
        });

        static::created(fn (StockMovement $m) => $m->applyReceipt((float) $m->qty));
        static::updated(function (StockMovement $m) {
            if ($m->wasChanged('qty')) {
                $m->applyReceipt((float) $m->qty - (float) $m->getOriginal('qty'));
            }
        });
        static::deleted(fn (StockMovement $m) => $m->applyReceipt(-(float) $m->qty));
    }

    /** Adjust the PO line received qty + PO status by a signed delta. */
    private function applyReceipt(float $delta): void
    {
        if (! $this->purchase_order_item_id || $delta === 0.0) {
            return;
        }
        $line = $this->purchaseOrderItem()->withoutGlobalScope('tenant')->first();
        if (! $line) {
            return;
        }
        $line->received_qty = max(0, round((float) $line->received_qty + $delta, 2));
        $line->saveQuietly();
        $line->purchaseOrder()->withoutGlobalScope('tenant')->first()?->refreshReceiptStatus();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }
}
