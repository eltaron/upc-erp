<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Tools / PPE / equipment custody issued to an employee. */
class CustodyRecord extends Model
{
    use HasMeta;

    protected $table = 'custody_records';

    protected $guarded = ['id'];

    protected $attributes = ['item_type' => 'tool', 'quantity' => 1, 'status' => 'issued'];

    public const TYPES = ['tool', 'ppe', 'equipment'];

    public const STATUSES = ['issued', 'returned', 'lost', 'damaged'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'due_on' => 'date', 'returned_on' => 'date', 'quantity' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->item_type, self::TYPES, true) || ! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['item_type' => tr('نوع أو حالة العهدة غير صالحة', 'Invalid custody type/status')]);
            }
            if ((int) $m->quantity < 1) {
                throw ValidationException::withMessages(['quantity' => tr('الكمية يجب أن تكون 1 على الأقل', 'Quantity must be at least 1')]);
            }
            if ($m->returned_on && $m->issued_on && $m->returned_on->lt($m->issued_on)) {
                throw ValidationException::withMessages(['returned_on' => tr('تاريخ الإرجاع قبل الاستلام', 'Return date is before issue date')]);
            }
            if ($m->returned_on && $m->status === 'issued') {
                $m->status = 'returned';
            }
        });
    }

    public function isOverdue(): bool
    {
        return $this->status === 'issued' && $this->due_on !== null
            && $this->due_on->lt(now()->startOfDay());
    }

    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
