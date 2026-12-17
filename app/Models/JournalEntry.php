<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Journal entry; balance (Σdebit = Σcredit) is enforced by AccountingService. */
class JournalEntry extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'total_debit' => 'decimal:2', 'total_credit' => 'decimal:2'];
    }

    public function isBalanced(): bool
    {
        return abs((float) $this->total_debit - (float) $this->total_credit) < 0.005;
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->with('account:id,code,name,type');
    }
}
