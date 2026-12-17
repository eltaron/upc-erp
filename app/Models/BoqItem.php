<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bill-of-quantities line: amount = qty × rate, computed server-side. */
class BoqItem extends Model
{
    use HasMeta;

    protected $table = 'boq_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'rate' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(fn ($m) => $m->amount = round((float) $m->qty * (float) $m->rate, 2));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
