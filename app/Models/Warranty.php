<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** After-sales warranty for a unit / sale contract. */
class Warranty extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const SCOPES = ['general', 'structure', 'finishing', 'mep', 'appliances'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function isActiveOn(?string $date = null): bool
    {
        $date ??= now()->toDateString();

        return $this->status === 'active'
            && $this->starts_on->toDateString() <= $date
            && $this->ends_on->toDateString() >= $date;
    }

    /** Active warranty covering a unit (optionally a scope), if any. */
    public static function covering(?int $unitId, string $scope = 'general'): ?self
    {
        if (! $unitId) {
            return null;
        }

        return static::query()->where('unit_id', $unitId)->where('status', 'active')
            ->whereDate('starts_on', '<=', now())->whereDate('ends_on', '>=', now())
            ->where(fn ($q) => $q->where('scope', $scope)->orWhere('scope', 'general'))
            ->orderByDesc('ends_on')->first();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function saleContract(): BelongsTo
    {
        return $this->belongsTo(SaleContract::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
