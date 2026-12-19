<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Weekly timesheet. */
class Timesheet extends Model
{
    use HasMeta;

    protected $table = 'timesheets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['week_start' => 'date', 'approved_at' => 'datetime', 'hours' => 'decimal:2', 'overtime' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if ($m->exists && $m->getOriginal('status') === 'locked' && $m->status === 'locked'
                && collect($m->getDirty())->except(['updated_at'])->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'status' => tr('سجل الساعات مقفل للرواتب ولا يمكن تعديله', 'Timesheet is locked for payroll and cannot be edited'),
                ]);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
