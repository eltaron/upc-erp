<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Unit reservation. Active reservation holds the unit (status reserved);
 * cancel/expire releases it; convert creates a SaleContract (controller).
 */
class Reservation extends Model
{
    use HasCurrency, HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'active', 'fee' => 0, 'currency' => 'SAR'];

    public const STATUSES = ['active', 'converted', 'cancelled', 'expired'];

    private const TRANSITIONS = [
        'active' => ['active', 'converted', 'cancelled', 'expired'],
        'converted' => ['converted'],
        'cancelled' => ['cancelled'],
        'expired' => ['expired'],
    ];

    protected function casts(): array
    {
        return ['fee' => 'decimal:2', 'reserved_at' => 'date', 'expires_at' => 'date',
            'deposit_amount' => 'decimal:2', 'deposit_paid_at' => 'datetime', 'hold_expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة الحجز غير صالحة', 'Invalid reservation status')]);
            }
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل الحجز من $from إلى {$m->status}", "Cannot move a reservation from $from to {$m->status}"),
                    ]);
                }
            }
            if ((float) $m->fee < 0) {
                throw ValidationException::withMessages(['fee' => tr('رسوم الحجز لا يمكن أن تكون سالبة', 'Reservation fee cannot be negative')]);
            }
            if ($m->status === 'active') {
                $unit = Unit::query()->find($m->unit_id);
                if (! $unit) {
                    throw ValidationException::withMessages(['unit_id' => tr('الوحدة غير موجودة', 'Unit not found')]);
                }
                $heldByOther = static::query()->where('unit_id', $m->unit_id)->where('status', 'active')
                    ->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))->exists();
                if ($heldByOther || ! in_array($unit->status, ['available', 'reserved'], true)) {
                    throw ValidationException::withMessages(['unit_id' => tr('الوحدة غير متاحة للحجز', 'Unit is not available for reservation')]);
                }
            }
            $m->reserved_at ??= now()->toDateString();
        });

        static::saved(fn ($m) => $m->syncUnit());
        static::deleted(fn ($m) => $m->releaseUnit());
    }

    private function syncUnit(): void
    {
        $unit = Unit::query()->find($this->unit_id);
        if (! $unit) {
            return;
        }
        if ($this->status === 'active') {
            $unit->flipTo('reserved');
        } elseif (in_array($this->status, ['cancelled', 'expired'], true)) {
            $this->releaseUnit($unit);
        }
        // converted: the sale contract flips the unit to sold
    }

    private function releaseUnit(?Unit $unit = null): void
    {
        $unit ??= Unit::query()->find($this->unit_id);
        if ($unit && $unit->status === 'reserved'
            && ! static::query()->where('unit_id', $unit->id)->where('status', 'active')->exists()) {
            $unit->flipTo('available');
        }
    }

    /** Expire all active reservations past their expiry date. Returns count. */
    public static function expireDue(): int
    {
        $due = static::query()->where('status', 'active')
            ->whereNotNull('expires_at')->where('expires_at', '<', now()->toDateString())->get();
        foreach ($due as $r) {
            $r->update(['status' => 'expired']);
        }

        return $due->count();
    }

    /** Expire online holds whose deposit was not paid in time. Returns count. */
    public static function expireDueHolds(): int
    {
        $due = static::query()->where('status', 'active')
            ->where('deposit_status', 'unpaid')
            ->whereNotNull('hold_expires_at')->where('hold_expires_at', '<', now())->get();
        foreach ($due as $r) {
            $r->update(['status' => 'expired']);
        }

        return $due->count();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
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
