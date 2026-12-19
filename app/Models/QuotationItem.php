<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use App\Models\Concerns\LineItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quotation line item. */
class QuotationItem extends Model
{
    use HasMeta, LineItem;

    protected $table = 'quotation_items';

    protected $guarded = ['id'];

    protected string $parentRelation = 'quotation';

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

}
