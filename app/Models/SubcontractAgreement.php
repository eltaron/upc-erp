<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Subcontract agreement on a project, with retention %. */
class SubcontractAgreement extends Model
{
    use HasMeta;

    protected $table = 'subcontract_agreements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'retention_percent' => 'decimal:2',
            'start_date' => 'date', 'end_date' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function subcontractor(): BelongsTo
    {
        return $this->belongsTo(Subcontractor::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ProgressCertificate::class);
    }

    public function retentionAmount(): float
    {
        return round((float) $this->value * (float) $this->retention_percent / 100, 2);
    }
}
