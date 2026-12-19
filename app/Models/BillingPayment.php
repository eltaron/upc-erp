<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** A (possibly partial) payment recorded against a billing invoice. */
class BillingPayment extends Model
{
    protected $guarded = ['id'];
    public const METHODS = ['manual', 'bank', 'cash', 'gateway'];
    protected function casts(): array { return ['meta' => 'array', 'paid_at' => 'datetime', 'amount' => 'decimal:2']; }
    public function invoice(): BelongsTo { return $this->belongsTo(BillingInvoice::class, 'billing_invoice_id'); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
