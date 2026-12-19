<?php
namespace App\Models;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One rent period ledger row for a lease (due vs collected). */
class RentPayment extends Model
{
    use HasMeta;
    protected $guarded = ['id'];
    protected $attributes = ['status' => 'pending', 'amount_paid' => 0, 'currency' => 'SAR'];
    protected function casts(): array { return ['due_date' => 'date:Y-m-d', 'paid_date' => 'date:Y-m-d', 'amount_due' => 'decimal:2', 'amount_paid' => 'decimal:2']; }
    protected static function booted(): void
    {
        static::saving(function ($m) {
            $m->status = (float) $m->amount_paid >= (float) $m->amount_due && (float) $m->amount_due > 0 ? 'paid'
                : ((float) $m->amount_paid > 0 ? 'partial' : 'pending');
            if ($m->status === 'paid' && ! $m->paid_date) $m->paid_date = now()->toDateString();
        });
    }
    public function remaining(): float { return round(max(0, (float) $this->amount_due - (float) $this->amount_paid), 2); }
    public function isOverdue(): bool { return $this->remaining() > 0 && $this->due_date && $this->due_date->lt(now()->startOfDay()); }
    public function lease(): BelongsTo { return $this->belongsTo(Lease::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
