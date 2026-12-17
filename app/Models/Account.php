<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Chart-of-accounts node. Normal balance: asset/expense = debit. */
class Account extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const TYPES = ['asset', 'liability', 'equity', 'revenue', 'expense'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense'], true);
    }

    /** Signed balance from posted journal lines (positive = normal side). */
    public function balance(?string $from = null, ?string $to = null): float
    {
        $q = $this->lines()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted');
        if ($from) {
            $q->whereDate('journal_entries.date', '>=', $from);
        }
        if ($to) {
            $q->whereDate('journal_entries.date', '<=', $to);
        }
        $debit = (float) $q->sum('journal_lines.debit');
        $credit = (float) (clone $q)->sum('journal_lines.credit');

        return round($this->isDebitNormal() ? $debit - $credit : $credit - $debit, 2);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
