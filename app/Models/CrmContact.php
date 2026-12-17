<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CRM contact person. */
class CrmContact extends Model
{
    use HasMeta;

    protected $table = 'crm_contacts';

    protected $guarded = ['id'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'crm_company_id');
    }
}
