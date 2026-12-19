<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Subcontractor company (trade contractor). */
class Subcontractor extends Model
{
    use HasMeta;

    protected $table = 'subcontractors';

    protected $guarded = ['id'];

    public function agreements(): HasMany
    {
        return $this->hasMany(SubcontractAgreement::class);
    }
}
