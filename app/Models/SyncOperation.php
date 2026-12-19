<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Idempotency ledger row for one offline-queued PWA operation. */
class SyncOperation extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const TYPES = [
        'attendance.check_in', 'attendance.check_out',
        'task.complete', 'task.create', 'daily_report.create',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'result' => 'array',
            'occurred_at' => 'datetime', 'applied_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
