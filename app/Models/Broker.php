<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** External broker / sales agent earning commission on unit sales. */
class Broker extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['commission_type' => 'percent', 'commission_percent' => 0, 'commission_flat' => 0, 'status' => 'active'];

    protected function casts(): array
    {
        return ['commission_percent' => 'decimal:2', 'commission_flat' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->commission_type, ['percent', 'flat'], true)) {
                throw ValidationException::withMessages(['commission_type' => tr('نوع العمولة غير صالح', 'Invalid commission type')]);
            }
            if ((float) $m->commission_percent < 0 || (float) $m->commission_percent > 100 || (float) $m->commission_flat < 0) {
                throw ValidationException::withMessages(['commission_percent' => tr('قيمة العمولة غير صالحة', 'Invalid commission value')]);
            }
        });
    }

    public function commissionFor(float $saleAmount): float
    {
        return $this->commission_type === 'flat'
            ? round((float) $this->commission_flat, 2)
            : round($saleAmount * (float) $this->commission_percent / 100, 2);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }
}
