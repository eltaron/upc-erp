<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sellable package for a site service (priced, orderable). */
class ServicePackage extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const PERIODS = ['one_time', 'monthly', 'yearly', 'per_project'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'features' => 'array',
            'published' => 'boolean', 'is_featured' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PackageOrder::class);
    }
}
