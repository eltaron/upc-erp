<?php

namespace App\Models\Concerns;

/**
 * Shared line-item behaviour (quotation / invoice / purchase-order items):
 * line_total and tax_amount are always computed server-side, and the parent
 * header totals are recomputed whenever an item is saved or deleted.
 * The using model defines: protected string $parentRelation, $parentKey.
 */
trait LineItem
{
    public static function bootLineItem(): void
    {
        static::saving(function ($item) {
            $qty = (float) $item->qty;
            $price = (float) $item->unit_price;
            $discount = (float) $item->discount;
            $tenant = \App\Models\Tenant::find($item->tenant_id ?? app(\App\Saas\TenantContext::class)->id());
            $rate = $item->tax_rate === null ? (float) ($tenant?->vat_rate ?? config('upc.vat_rate', 15)) : (float) $item->tax_rate;
            $item->tax_rate = $rate;
            $net = max(0, round($qty * $price - $discount, 2));
            $item->tax_amount = round($net * $rate / 100, 2);
            $item->line_total = round($net + $item->tax_amount, 2);
        });

        $recompute = function ($item) {
            $parent = $item->{$item->parentRelation}()->withoutGlobalScope('tenant')->first();
            $parent?->recomputeFromItems();
        };
        static::saved($recompute);
        static::deleted($recompute);
    }

    public function lineNet(): float
    {
        return round((float) $this->qty * (float) $this->unit_price - (float) $this->discount, 2);
    }
}
