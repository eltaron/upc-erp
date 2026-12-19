<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Client contract. */
class Contract extends Model
{
    use HasCurrency, HasMeta;

    protected $table = 'contracts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'value' => 'decimal:2', 'retention_percent' => 'decimal:2'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class)->orderBy('sort');
    }

    public function variationOrders(): HasMany
    {
        return $this->hasMany(VariationOrder::class);
    }

    public function progressCertificates(): HasMany
    {
        return $this->hasMany(ProgressCertificate::class);
    }

    /** Σ approved variation amounts (signed). */
    public function approvedVariationsTotal(): float
    {
        return round((float) $this->variationOrders()->withoutGlobalScope('tenant')
            ->where('status', 'approved')->sum('amount'), 2);
    }

    /** Contract value after approved variations. */
    public function revisedValue(): float
    {
        return round((float) $this->value + $this->approvedVariationsTotal(), 2);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
