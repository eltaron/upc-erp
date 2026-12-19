<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasLineItems;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quotation sent to a prospect / client. */
class Quotation extends Model
{
    use HasCurrency, HasLineItems, HasMeta;

    protected $table = 'quotations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'valid_until' => 'date', 'amount' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort');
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

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
