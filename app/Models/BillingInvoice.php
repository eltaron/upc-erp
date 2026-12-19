<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** SaaS subscription invoice issued by the platform to a tenant. */
class BillingInvoice extends Model
{
    protected $guarded = ['id'];
    public const STATUSES = ['draft', 'issued', 'paid', 'past_due', 'void'];
    protected function casts(): array
    {
        return ['meta' => 'array', 'period_start' => 'date', 'period_end' => 'date', 'due_date' => 'date',
            'issued_at' => 'datetime', 'paid_at' => 'datetime', 'amount' => 'decimal:2', 'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2', 'total' => 'decimal:2', 'amount_paid' => 'decimal:2'];
    }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function payments(): HasMany { return $this->hasMany(BillingPayment::class)->latest('paid_at'); }
    public function balance(): float { return round((float) $this->total - (float) $this->amount_paid, 2); }
    public function isOpen(): bool { return in_array($this->status, ['issued', 'past_due'], true); }
}
