<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Monthly payroll run. */
class PayrollRun extends Model
{
    use HasMeta;

    protected $table = 'payroll_runs';

    protected $guarded = ['id'];

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
