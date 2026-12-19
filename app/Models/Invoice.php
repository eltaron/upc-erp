<?php

namespace App\Models;

use App\Models\Concerns\HasCurrency;
use App\Models\Concerns\HasLineItems;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** Client invoice (visible in the portal). */
class Invoice extends Model
{
    use HasCurrency, HasLineItems, HasMeta, HasTranslations;

    protected $table = 'invoices';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['description'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'due_date' => 'date', 'amount' => 'decimal:2', 'vat' => 'decimal:2', 'total' => 'decimal:2', 'paid' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort');
    }

    /**
     * Recompute header totals from line items (no-op for header-only records).
     * amount = subtotal − discount (excl. VAT), vat = Σ line tax, total = amount + vat.
     */
    public function recomputeFromItems(): bool
    {
        if (! ($t = $this->itemTotals())) {
            return false;
        }
        $this->subtotal = $t['subtotal'];
        $this->discount = $t['discount'];
        $this->amount = round($t['subtotal'] - $t['discount'], 2);
        $this->vat = $t['tax'];
        $this->total = $t['total'];
        if (! in_array($this->status, ['draft', 'cancelled'], true)) {
            $this->status = match (true) {
                $this->paid >= $this->total => 'paid',
                $this->paid > 0 => 'partial',
                $this->due_date && $this->due_date->isPast() => 'overdue',
                default => 'unpaid',
            };
        }
        $this->save();

        return true;
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balance(): float
    {
        return (float) $this->total - (float) $this->paid;
    }

    /** Recalculate VAT/total and derive the status from what has been paid. */
    public function recalculate(float $vatRate = 15): static
    {
        $this->vat = round($this->amount * $vatRate / 100, 2);
        $this->total = $this->amount + $this->vat;
        if (! in_array($this->status, ['draft', 'cancelled'], true)) {
            $this->status = match (true) {
                $this->paid >= $this->total => 'paid',
                $this->paid > 0 => 'partial',
                $this->due_date && $this->due_date->isPast() => 'overdue',
                default => 'unpaid',
            };
        }

        return $this;
    }
}
