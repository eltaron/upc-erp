<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quotation sent to a prospect / client. */
class Quotation extends Model
{
    use HasMeta;

    protected $table = 'quotations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'valid_until' => 'date', 'amount' => 'decimal:2'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
