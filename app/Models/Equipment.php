<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Fleet item — one table for ERP tracking and the public equipment list. */
class Equipment extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'equipment';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['next_service' => 'date', 'show_on_website' => 'boolean', 'last_ping_at' => 'datetime',
            'last_lat' => 'decimal:7', 'last_lng' => 'decimal:7', 'operating_hours' => 'decimal:2'];
    }

    protected $attributes = ['asset_type' => 'equipment'];

    public function locations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EquipmentLocation::class)->orderByDesc('recorded_at');
    }

    public function maintenanceSchedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EquipmentMaintenanceSchedule::class);
    }

    public function workOrders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EquipmentWorkOrder::class);
    }

    /** Record a GPS ping and update the last-known position. */
    public function recordPing(float $lat, float $lng, array $extra = []): EquipmentLocation
    {
        $ping = EquipmentLocation::create(array_merge([
            'tenant_id' => $this->tenant_id, 'equipment_id' => $this->id,
            'lat' => $lat, 'lng' => $lng, 'recorded_at' => $extra['recorded_at'] ?? now(),
            'speed_kmh' => $extra['speed_kmh'] ?? null, 'heading' => $extra['heading'] ?? null,
            'operating_hours' => $extra['operating_hours'] ?? null,
            'source' => $extra['source'] ?? 'device',
        ]));
        $fill = ['last_lat' => $lat, 'last_lng' => $lng, 'last_ping_at' => $ping->recorded_at];
        if (isset($extra['operating_hours'])) {
            $fill['operating_hours'] = max((float) $this->operating_hours, (float) $extra['operating_hours']);
        }
        $this->forceFill($fill)->save();

        return $ping;
    }

    public function custodyRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustodyRecord::class);
    }

    public function scopeOnWebsite($q)
    {
        return $q->where('show_on_website', true)->orderBy('sort');
    }
}
