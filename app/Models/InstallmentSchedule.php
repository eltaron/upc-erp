<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One installment row of a sale contract. Overdue is derived, not stored. */
class InstallmentSchedule extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending', 'paid_amount' => 0, 'sequence' => 1];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'sequence' => 'integer'];
    }

    public function remaining(): float
    {
        return round(max(0, (float) $this->amount - (float) $this->paid_amount), 2);
    }

    public function isOverdue(): bool
    {
        return $this->remaining() > 0 && $this->due_date && $this->due_date->lt(now()->startOfDay());
    }

    /** pending|partial|paid|overdue for display */
    public function displayStatus(): string
    {
        if ($this->remaining() <= 0) {
            return 'paid';
        }
        if ($this->isOverdue()) {
            return 'overdue';
        }

        return (float) $this->paid_amount > 0 ? 'partial' : 'pending';
    }

    public function refreshStatus(): void
    {
        $status = $this->remaining() <= 0 ? 'paid' : ((float) $this->paid_amount > 0 ? 'partial' : 'pending');
        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->saveQuietly();
        }
    }

    public function saleContract(): BelongsTo
    {
        return $this->belongsTo(SaleContract::class);
    }
}
