<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Unit sale contract. Creating one flips the unit to sold, generates the
 * installment schedule (down payment + N installments = total price) and
 * auto-creates the broker commission when a broker is attached.
 */
class SaleContract extends Model
{
    use HasCurrency, HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'active', 'installment_frequency' => 'monthly', 'installments_count' => 0, 'down_payment' => 0, 'currency' => 'SAR'];

    public const STATUSES = ['active', 'completed', 'cancelled'];

    public const FREQUENCIES = ['monthly' => 1, 'quarterly' => 3];

    private const TRANSITIONS = [
        'active' => ['active', 'completed', 'cancelled'],
        'completed' => ['completed'],
        'cancelled' => ['cancelled'],
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2', 'down_payment' => 'decimal:2',
            'contract_date' => 'date', 'first_due_date' => 'date',
            'installments_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة عقد البيع غير صالحة', 'Invalid sale status')]);
            }
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل عقد البيع من $from إلى {$m->status}", "Cannot move a sale from $from to {$m->status}"),
                    ]);
                }
            }
            if (! isset(self::FREQUENCIES[$m->installment_frequency])) {
                throw ValidationException::withMessages(['installment_frequency' => tr('دورية الأقساط غير صالحة', 'Invalid installment frequency')]);
            }
            if ((float) $m->total_price <= 0) {
                throw ValidationException::withMessages(['total_price' => tr('إجمالي السعر يجب أن يكون أكبر من صفر', 'Total price must be greater than zero')]);
            }
            if ((float) $m->down_payment < 0 || (float) $m->down_payment > (float) $m->total_price) {
                throw ValidationException::withMessages(['down_payment' => tr('الدفعة الأولى غير صالحة', 'Invalid down payment')]);
            }
            if (! $m->exists && $m->status !== 'cancelled') {
                $unit = Unit::query()->find($m->unit_id);
                if (! $unit) {
                    throw ValidationException::withMessages(['unit_id' => tr('الوحدة غير موجودة', 'Unit not found')]);
                }
                $soldElsewhere = static::query()->where('unit_id', $m->unit_id)
                    ->whereIn('status', ['active', 'completed'])->exists();
                if ($soldElsewhere || in_array($unit->status, ['sold', 'rented', 'blocked'], true)) {
                    throw ValidationException::withMessages(['unit_id' => tr('الوحدة غير متاحة للبيع', 'Unit is not available for sale')]);
                }
            }
            $m->contract_date ??= now()->toDateString();
        });

        static::created(function ($m) {
            $m->syncUnit();
            if ((int) $m->installments_count > 0) {
                $m->generateSchedule();
            }
            $m->ensureCommission();
        });

        static::updated(function ($m) {
            $m->syncUnit();
            // Terms changed before any payment → regenerate the schedule
            if ($m->wasChanged(['total_price', 'down_payment', 'installments_count', 'installment_frequency', 'first_due_date'])
                && $m->installmentPayments()->count() === 0 && (int) $m->installments_count > 0) {
                $m->generateSchedule();
            }
        });
    }

    private function syncUnit(): void
    {
        $unit = Unit::query()->find($this->unit_id);
        if (! $unit) {
            return;
        }
        if (in_array($this->status, ['active', 'completed'], true)) {
            $unit->flipTo('sold');
        } elseif ($this->status === 'cancelled' && $unit->status === 'sold'
            && ! static::query()->where('unit_id', $unit->id)->whereIn('status', ['active', 'completed'])->exists()) {
            // sold is terminal for direct transitions; release via forceFill
            $unit->forceFill(['status' => 'available'])->saveQuietly();
        }
    }

    /**
     * (Re)build installment rows: financed = total − down payment split into
     * N equal installments, remainder on the last row. Sum is exact.
     */
    public function generateSchedule(): void
    {
        $count = max(0, (int) $this->installments_count);
        $this->installmentSchedules()->delete();
        if ($count === 0) {
            return;
        }
        $financed = round((float) $this->total_price - (float) $this->down_payment, 2);
        $base = floor($financed / $count * 100) / 100;
        $months = self::FREQUENCIES[$this->installment_frequency] ?? 1;
        $first = $this->first_due_date
            ? Carbon::parse($this->first_due_date)
            : Carbon::parse($this->contract_date ?? now())->addMonths($months);

        for ($i = 1; $i <= $count; $i++) {
            $amount = $i === $count ? round($financed - $base * ($count - 1), 2) : $base;
            $this->installmentSchedules()->create([
                'tenant_id' => $this->tenant_id,
                'sequence' => $i,
                'due_date' => $first->copy()->addMonths($months * ($i - 1))->toDateString(),
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => 'pending',
            ]);
        }
    }

    /** Auto-create broker commission once per sale. */
    public function ensureCommission(): ?Commission
    {
        if (! $this->broker_id || $this->status === 'cancelled') {
            return null;
        }
        $existing = $this->commissions()->first();
        if ($existing) {
            return $existing;
        }
        $broker = Broker::query()->find($this->broker_id);
        if (! $broker) {
            return null;
        }

        return $this->commissions()->create([
            'tenant_id' => $this->tenant_id,
            'broker_id' => $broker->id,
            'amount' => $broker->commissionFor((float) $this->total_price),
            'currency' => $this->currency,
            'status' => 'pending',
        ]);
    }

    /**
     * Re-allocate all payments over schedule rows: targeted payments first
     * (capped at the row), the rest FIFO by due date. Partial payments leave
     * rows partial; excess beyond the schedule stays unallocated.
     */
    public function reallocatePayments(): void
    {
        $schedules = $this->installmentSchedules()->orderBy('due_date')->orderBy('sequence')->get();
        $payments = $this->installmentPayments()->get();
        $paid = $schedules->mapWithKeys(fn ($s) => [$s->id => 0.0])->all();
        $pool = 0.0;

        foreach ($payments as $p) {
            $amount = (float) $p->amount;
            if ($p->installment_schedule_id && isset($paid[$p->installment_schedule_id])) {
                $row = $schedules->firstWhere('id', $p->installment_schedule_id);
                $take = min($amount, max(0, (float) $row->amount - $paid[$row->id]));
                $paid[$row->id] += $take;
                $pool += $amount - $take;
            } else {
                $pool += $amount;
            }
        }
        foreach ($schedules as $s) {
            if ($pool <= 0) {
                break;
            }
            $take = min($pool, max(0, (float) $s->amount - $paid[$s->id]));
            $paid[$s->id] += $take;
            $pool -= $take;
        }
        foreach ($schedules as $s) {
            $s->forceFill(['paid_amount' => round($paid[$s->id], 2)])->saveQuietly();
            $s->refreshStatus();
        }
    }

    /** Buyer statement: totals, next due, overdue rows. */
    public function statement(): array
    {
        $schedules = $this->installmentSchedules()->orderBy('due_date')->orderBy('sequence')->get();
        $installmentsPaid = round($schedules->sum(fn ($s) => (float) $s->paid_amount), 2);
        $paidTotal = round((float) $this->down_payment + $installmentsPaid, 2);
        $next = $schedules->first(fn ($s) => $s->remaining() > 0);

        return [
            'saleContractId' => $this->id,
            'number' => $this->number,
            'unitId' => $this->unit_id,
            'unitCode' => $this->unit?->code,
            'clientId' => $this->client_id,
            'currency' => $this->currency,
            'totalPrice' => (float) $this->total_price,
            'downPayment' => (float) $this->down_payment,
            'installmentsTotal' => round($schedules->sum(fn ($s) => (float) $s->amount), 2),
            'installmentsPaid' => $installmentsPaid,
            'paidTotal' => $paidTotal,
            'remaining' => round(max(0, (float) $this->total_price - $paidTotal), 2),
            'nextDue' => $next ? [
                'scheduleId' => $next->id, 'sequence' => $next->sequence,
                'dueDate' => $next->due_date->toDateString(), 'amount' => (float) $next->amount,
                'remaining' => $next->remaining(), 'overdue' => $next->isOverdue(),
            ] : null,
            'overdue' => $schedules->filter(fn ($s) => $s->isOverdue())->map(fn ($s) => [
                'scheduleId' => $s->id, 'sequence' => $s->sequence,
                'dueDate' => $s->due_date->toDateString(), 'amount' => (float) $s->amount,
                'remaining' => $s->remaining(),
            ])->values()->all(),
            'overdueTotal' => round($schedules->filter(fn ($s) => $s->isOverdue())->sum(fn ($s) => $s->remaining()), 2),
            'schedule' => $schedules->map(fn ($s) => [
                'id' => $s->id, 'sequence' => $s->sequence,
                'dueDate' => $s->due_date->toDateString(), 'amount' => (float) $s->amount,
                'paidAmount' => (float) $s->paid_amount, 'remaining' => $s->remaining(),
                'status' => $s->displayStatus(),
            ])->all(),
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function installmentSchedules(): HasMany
    {
        return $this->hasMany(InstallmentSchedule::class);
    }

    public function installmentPayments(): HasMany
    {
        return $this->hasMany(InstallmentPayment::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }
}
