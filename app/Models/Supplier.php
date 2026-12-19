<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Supplier. */
class Supplier extends Model
{
    use HasMeta;

    protected $table = 'suppliers';

    protected $guarded = ['id'];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class)->latest('date');
    }

    /** Open balance: PO totals + approved expenses − payments made. */
    public function openBalance(): float
    {
        $pos = (float) $this->purchaseOrders()->whereNotIn('status', ['cancelled', 'draft'])->get()->sum(fn ($po) => $po->effectiveTotal());
        $exp = (float) Expense::where('supplier_id', $this->id)->where('status', 'approved')->sum('amount');
        $paid = (float) $this->payments()->sum('amount');

        return round($pos + $exp - $paid, 2);
    }
}
