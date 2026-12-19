<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A plan's monthly price in one market (e.g. SA/SAR, EG/EGP). */
class PlanPrice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price_monthly' => 'decimal:2'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
