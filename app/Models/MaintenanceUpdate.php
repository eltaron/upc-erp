<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Timeline entry on a maintenance request. */
class MaintenanceUpdate extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['visible_to_client' => 'boolean'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'maintenance_request_id');
    }
}
