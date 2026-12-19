<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasLineItems;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Purchase order. */
class PurchaseOrder extends Model
{
    use HasCurrency, HasLineItems, HasMeta;

    protected $table = 'purchase_orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'delivery_date' => 'date', 'amount' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];
    }

    /** Grand total: line-item total when present, else legacy header amount. */
    public function effectiveTotal(): float
    {
        return round((float) $this->total > 0 ? (float) $this->total : (float) $this->amount, 2);
    }

    public function balance(): float
    {
        return round($this->effectiveTotal() - (float) $this->paid_amount, 2);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('sort');
    }

    /** Header totals from items; legacy `amount` mirrors the grand total. */
    public function recomputeFromItems(): bool
    {
        if (! ($t = $this->itemTotals())) {
            return false;
        }
        $this->subtotal = $t['subtotal'];
        $this->discount = $t['discount'];
        $this->tax = $t['tax'];
        $this->total = $t['total'];
        $this->amount = $t['total'];
        $this->save();

        return true;
    }

    /** Derive receipt status from line received quantities. */
    public function refreshReceiptStatus(): void
    {
        $items = $this->items()->withoutGlobalScope('tenant')->get();
        if ($items->isEmpty() || in_array($this->status, ['cancelled', 'draft'], true)) {
            return;
        }
        $status = match (true) {
            $items->every(fn ($i) => (float) $i->received_qty >= (float) $i->qty) => 'received',
            $items->contains(fn ($i) => (float) $i->received_qty > 0) => 'partial',
            default => $this->status === 'partial' ? 'approved' : $this->status,
        };
        if ($status !== $this->status) {
            $this->status = $status;
            $this->save();
        }
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
