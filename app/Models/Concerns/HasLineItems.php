<?php

namespace App\Models\Concerns;

/**
 * Header totals derived from line items. When a document has no items the
 * legacy header amounts are left untouched (backward compatible with
 * header-only records and seeded data).
 */
trait HasLineItems
{
    /** @return array{subtotal: float, discount: float, tax: float, total: float}|null */
    public function itemTotals(): ?array
    {
        $items = $this->items()->withoutGlobalScope('tenant')->get();
        if ($items->isEmpty()) {
            return null;
        }
        $subtotal = round($items->sum(fn ($i) => (float) $i->qty * (float) $i->unit_price), 2);
        $discount = round($items->sum(fn ($i) => (float) $i->discount), 2);
        $tax = round($items->sum(fn ($i) => (float) $i->tax_amount), 2);

        return ['subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax,
            'total' => round($subtotal - $discount + $tax, 2)];
    }
}
