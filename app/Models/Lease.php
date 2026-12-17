<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Unit lease. Active lease flips the unit to rented; end/cancel releases it. */
class Lease extends Model
{
    use HasCurrency, HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'active', 'frequency' => 'monthly', 'currency' => 'SAR'];

    public const STATUSES = ['active', 'ended', 'cancelled'];

    public const FREQUENCIES = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12];

    private const TRANSITIONS = [
        'active' => ['active', 'ended', 'cancelled'],
        'ended' => ['ended'],
        'cancelled' => ['cancelled'],
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date',
            'rent_amount' => 'decimal:2', 'deposit' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة عقد الإيجار غير صالحة', 'Invalid lease status')]);
            }
            if (! isset(self::FREQUENCIES[$m->frequency])) {
                throw ValidationException::withMessages(['frequency' => tr('دورية الإيجار غير صالحة', 'Invalid rent frequency')]);
            }
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل عقد الإيجار من $from إلى {$m->status}", "Cannot move a lease from $from to {$m->status}"),
                    ]);
                }
            }
            if ((float) $m->rent_amount < 0 || (float) $m->deposit < 0) {
                throw ValidationException::withMessages(['rent_amount' => tr('قيم الإيجار غير صالحة', 'Invalid rent values')]);
            }
            if ($m->start_date && $m->end_date && Carbon::parse($m->end_date)->lt(Carbon::parse($m->start_date))) {
                throw ValidationException::withMessages(['end_date' => tr('تاريخ النهاية قبل البداية', 'End date is before start date')]);
            }
            if ($m->status === 'active') {
                $overlap = static::query()->where('unit_id', $m->unit_id)->where('status', 'active')
                    ->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))->exists();
                $unit = Unit::query()->find($m->unit_id);
                if ($overlap || ! $unit || in_array($unit->status, ['sold', 'blocked'], true)) {
                    throw ValidationException::withMessages(['unit_id' => tr('الوحدة غير متاحة للإيجار', 'Unit is not available for lease')]);
                }
            }
        });

        static::saved(function ($m) {
            $unit = Unit::query()->find($m->unit_id);
            if (! $unit) {
                return;
            }
            if ($m->status === 'active') {
                $unit->flipTo('rented');
                $m->generateRentSchedule();
            } elseif ($unit->status === 'rented'
                && ! static::query()->where('unit_id', $unit->id)->where('status', 'active')->exists()) {
                $unit->flipTo('available');
            }
        });
    }

    /** Next rent due date from start + elapsed periods (null when ended). */
    public function nextDueDate(): ?string
    {
        if ($this->status !== 'active' || ! $this->start_date) {
            return null;
        }
        $months = self::FREQUENCIES[$this->frequency] ?? 1;
        $due = Carbon::parse($this->start_date);
        while ($due->lt(now()->startOfDay())) {
            $due->addMonths($months);
        }

        return $due->toDateString();
    }

    public function rentPayments(): HasMany
    {
        return $this->hasMany(RentPayment::class)->orderBy('due_date');
    }

    /**
     * Generate rent ledger rows from start to end (or +12 periods when
     * open-ended). Idempotent: existing due dates are kept as-is.
     */
    public function generateRentSchedule(): int
    {
        if (! $this->start_date || (float) $this->rent_amount <= 0) {
            return 0;
        }
        $months = self::FREQUENCIES[$this->frequency] ?? 1;
        $due = Carbon::parse($this->start_date);
        $end = $this->end_date ? Carbon::parse($this->end_date) : $due->copy()->addMonths($months * 12);
        $created = 0;
        while ($due->lte($end)) {
            $exists = RentPayment::withoutTenantScope()
                ->where('lease_id', $this->id)->whereDate('due_date', $due->toDateString())->exists();
            if (! $exists) {
                RentPayment::create([
                    'lease_id' => $this->id, 'due_date' => $due->toDateString(),
                    'tenant_id' => $this->tenant_id, 'client_id' => $this->client_id,
                    'amount_due' => $this->rent_amount, 'currency' => $this->currency ?: 'SAR',
                ]);
                $created++;
            }
            $due->addMonths($months);
        }

        return $created;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
