<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Sellable/rentable unit. Status transitions are enforced here so the
 * generic API, reservations, sales and leases all obey the same rules.
 */
class Unit extends Model
{
    use HasCurrency, HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['type' => 'apartment', 'status' => 'available', 'currency' => 'SAR', 'price' => 0];

    public const TYPES = ['apartment', 'villa', 'office', 'shop', 'land'];

    public const STATUSES = ['available', 'reserved', 'sold', 'rented', 'blocked'];

    private const TRANSITIONS = [
        'available' => ['available', 'reserved', 'sold', 'rented', 'blocked'],
        'reserved' => ['reserved', 'available', 'sold', 'blocked'],
        'sold' => ['sold'],
        'rented' => ['rented', 'available', 'blocked'],
        'blocked' => ['blocked', 'available'],
    ];

    protected function casts(): array
    {
        return ['area_sqm' => 'decimal:2', 'price' => 'decimal:2', 'floor' => 'integer',
            'published_online' => 'boolean', 'deposit_percent' => 'decimal:2',
            'deposit_amount' => 'decimal:2', 'tour_images' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->type, self::TYPES, true)) {
                throw ValidationException::withMessages(['type' => tr('نوع الوحدة غير صالح', 'Invalid unit type')]);
            }
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة الوحدة غير صالحة', 'Invalid unit status')]);
            }
            if ((float) $m->price < 0) {
                throw ValidationException::withMessages(['price' => tr('السعر لا يمكن أن يكون سالبًا', 'Price cannot be negative')]);
            }
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل الوحدة من $from إلى {$m->status}", "Cannot move a unit from $from to {$m->status}"),
                    ]);
                }
            }
            // Code unique per tenant (DB unique covers non-null tenant; this covers the rest)
            $dupe = static::withoutTenantScope()
                ->where('code', $m->code)
                ->where(fn ($q) => $q->where('tenant_id', $m->tenant_id)->orWhereNull('tenant_id'))
                ->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))
                ->exists();
            if ($dupe) {
                throw ValidationException::withMessages(['code' => tr('كود الوحدة مستخدم من قبل في شركتك', 'Unit code already used in your company')]);
            }
        });
    }

    /** Flip status if the transition is legal; silently no-op otherwise (flow hooks). */
    public function flipTo(string $status): void
    {
        if ($this->status !== $status && in_array($status, self::TRANSITIONS[$this->status] ?? [], true)) {
            $this->forceFill(['status' => $status])->save();
        }
    }

    /** Online booking deposit: fixed amount wins, else percent of price. */
    public function depositAmount(): float
    {
        if ($this->deposit_amount !== null && (float) $this->deposit_amount > 0) {
            return round((float) $this->deposit_amount, 2);
        }

        return round((float) $this->price * (float) ($this->deposit_percent ?? 5) / 100, 2);
    }

    public function development(): BelongsTo
    {
        return $this->belongsTo(Development::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function saleContracts(): HasMany
    {
        return $this->hasMany(SaleContract::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }
}
