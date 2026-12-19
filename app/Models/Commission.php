<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Broker commission on a sale: pending → approved → paid. */
class Commission extends Model
{
    use HasCurrency, HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending', 'currency' => 'SAR'];

    public const STATUSES = ['pending', 'approved', 'paid'];

    private const TRANSITIONS = [
        'pending' => ['pending', 'approved', 'paid'],
        'approved' => ['approved', 'paid'],
        'paid' => ['paid'],
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة العمولة غير صالحة', 'Invalid commission status')]);
            }
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل العمولة من $from إلى {$m->status}", "Cannot move a commission from $from to {$m->status}"),
                    ]);
                }
            }
            if ($m->status === 'paid' && ! $m->paid_at) {
                $m->paid_at = now()->toDateString();
            }
        });
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function saleContract(): BelongsTo
    {
        return $this->belongsTo(SaleContract::class);
    }
}
