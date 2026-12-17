<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Generated e-invoice document for an ERP invoice (ZATCA or ETA). */
class EInvoice extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const AUTHORITIES = ['zatca', 'eta'];

    public const STATUSES = ['generated', 'submitted', 'cleared', 'reported', 'rejected', 'failed'];

    protected function casts(): array
    {
        return ['response' => 'array', 'submitted_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
