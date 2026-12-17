<?php
namespace App\Models;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
/** Payment made to a supplier, optionally against a PO and/or expense. */
class SupplierPayment extends Model
{
    use HasMeta;
    protected $guarded = ['id'];
    protected $attributes = ['method' => 'transfer', 'currency' => 'SAR'];
    protected function casts(): array { return ['date' => 'date', 'amount' => 'decimal:2']; }
    protected static function booted(): void
    {
        static::saving(function ($m) {
            if ((float) $m->amount <= 0) {
                throw ValidationException::withMessages(['amount' => tr('مبلغ الدفعة يجب أن يكون أكبر من صفر', 'Payment amount must be greater than zero')]);
            }
        });
        static::saved(fn ($m) => $m->syncParents());
        static::deleted(fn ($m) => $m->syncParents());
    }
    /** Keep PO/expense paid_amount in step with the ledger. */
    public function syncParents(): void
    {
        if ($this->purchase_order_id && ($po = PurchaseOrder::withoutTenantScope()->find($this->purchase_order_id))) {
            $po->forceFill(['paid_amount' => round((float) static::withoutTenantScope()->where('purchase_order_id', $po->id)->sum('amount'), 2)])->saveQuietly();
        }
        if ($this->expense_id && ($ex = Expense::withoutTenantScope()->find($this->expense_id))) {
            $ex->forceFill(['paid_amount' => round((float) static::withoutTenantScope()->where('expense_id', $ex->id)->sum('amount'), 2)])->saveQuietly();
        }
    }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
}
