<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Interim payment / progress certificate.
 * net = gross − retention − advance recovery (computed server-side).
 * Retention comes from retention_percent when set, else the given amount.
 */
class ProgressCertificate extends Model
{
    use HasMeta;

    protected $table = 'progress_certificates';

    protected $guarded = ['id'];

    public const STATUSES = ['draft', 'submitted', 'certified', 'paid', 'rejected'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'certified_date' => 'date',
            'gross_amount' => 'decimal:2', 'retention_percent' => 'decimal:2',
            'retention_amount' => 'decimal:2', 'advance_recovery' => 'decimal:2', 'net_amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $m->status = in_array($m->status, self::STATUSES, true) ? $m->status : 'draft';
            if ($m->retention_percent !== null && $m->retention_percent !== '') {
                $m->retention_amount = round((float) $m->gross_amount * (float) $m->retention_percent / 100, 2);
            }
            $m->net_amount = round((float) $m->gross_amount - (float) $m->retention_amount - (float) $m->advance_recovery, 2);
            if ($m->status === 'certified' && ! $m->certified_date) {
                $m->certified_date = now()->toDateString();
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

    public function subcontractAgreement(): BelongsTo
    {
        return $this->belongsTo(SubcontractAgreement::class);
    }
}
