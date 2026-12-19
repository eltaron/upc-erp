<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Variation / change order. Workflow: draft → submitted → approved|rejected.
 * Approved amounts feed the contract's revised value (Contract::revisedValue).
 */
class VariationOrder extends Model
{
    use HasMeta;

    protected $table = 'variation_orders';

    protected $guarded = ['id'];

    public const STATUSES = ['draft', 'submitted', 'approved', 'rejected'];

    private const TRANSITIONS = [
        'draft' => ['draft', 'submitted', 'approved', 'rejected'],
        'submitted' => ['submitted', 'approved', 'rejected'],
        'approved' => ['approved'],
        'rejected' => ['rejected', 'draft'],
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'submitted_at' => 'date', 'approved_at' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $m->status = in_array($m->status, self::STATUSES, true) ? $m->status : 'draft';
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن الانتقال من $from إلى {$m->status}", "Cannot move a variation from $from to {$m->status}"),
                    ]);
                }
            }
            if ($m->status === 'submitted' && ! $m->submitted_at) {
                $m->submitted_at = now()->toDateString();
            }
            if ($m->status === 'approved' && ! $m->approved_at) {
                $m->approved_at = now()->toDateString();
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
