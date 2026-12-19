<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Per-tenant override of a global settings group (tenant_id + key unique). */
class TenantSetting extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['value' => 'array']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
}
