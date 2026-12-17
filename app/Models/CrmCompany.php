<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CRM company / account. */
class CrmCompany extends Model
{
    use HasMeta;

    protected $table = 'crm_companies';

    protected $guarded = ['id'];

    public function contacts(): HasMany
    {
        return $this->hasMany(CrmContact::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
