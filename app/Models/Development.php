<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Real-estate development / project-for-sale containing units. */
class Development extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected $attributes = ['type' => 'residential', 'status' => 'selling'];

    public const TYPES = ['residential', 'commercial', 'mixed'];

    public const STATUSES = ['planning', 'under_construction', 'selling', 'completed'];

    protected function casts(): array
    {
        return ['handover_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if (! in_array($m->type, self::TYPES, true)) {
                throw ValidationException::withMessages(['type' => tr('نوع المشروع غير صالح', 'Invalid development type')]);
            }
            if (! in_array($m->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => tr('حالة المشروع غير صالحة', 'Invalid development status')]);
            }
        });
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
