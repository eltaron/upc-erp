<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Payment against a sale's installments; allocation recomputed on change. */
class InstallmentPayment extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['method' => 'transfer'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if ((float) $m->amount <= 0) {
                throw ValidationException::withMessages(['amount' => tr('مبلغ الدفعة يجب أن يكون أكبر من صفر', 'Payment amount must be greater than zero')]);
            }
            $m->paid_at ??= now()->toDateString();
            if (! $m->client_id && $m->sale_contract_id) {
                $m->client_id = SaleContract::query()->whereKey($m->sale_contract_id)->value('client_id');
            }
        });
        static::saved(fn ($m) => $m->saleContract?->reallocatePayments());
        static::deleted(fn ($m) => $m->saleContract?->reallocatePayments());
    }

    public function saleContract(): BelongsTo
    {
        return $this->belongsTo(SaleContract::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallmentSchedule::class, 'installment_schedule_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
