<?php

namespace App\Saas;

use App\Models\NumberingSequence;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-tenant document numbering. Each document type has a sequence row
 * (prefix + next number + padding); numbers are issued atomically under a
 * row lock and are unique per tenant (composite DB uniques back this up).
 * Sequences initialise past the highest existing numeric suffix so legacy
 * numbers are never re-issued.
 */
class DocumentNumbering
{
    /** document type => [table, default prefix, padding] */
    public const TYPES = [
        'invoice' => ['invoices', 'INV-', 4],
        'quotation' => ['quotations', 'QT-', 4],
        'purchase_order' => ['purchase_orders', 'PO-', 4],
        'progress_certificate' => ['progress_certificates', 'IPC-', 4],
        'sale_contract' => ['sale_contracts', 'SALE-', 4],
        'billing_invoice' => ['billing_invoices', 'BILL-', 4],
    ];

    public const TABLE_TYPES = [
        'invoices' => 'invoice',
        'quotations' => 'quotation',
        'purchase_orders' => 'purchase_order',
        'progress_certificates' => 'progress_certificate',
        'sale_contracts' => 'sale_contract',
        'billing_invoices' => 'billing_invoice',
    ];

    public static function sequenceFor(Tenant|int $tenant, string $type): NumberingSequence
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->id : $tenant;
        [$table, $prefix, $padding] = self::TYPES[$type] ?? [null, strtoupper(substr($type, 0, 4)).'-', 4];

        $sequence = NumberingSequence::firstOrCreate(
            ['tenant_id' => $tenantId, 'document_type' => $type],
            ['prefix' => $prefix, 'padding' => $padding, 'next_number' => 1],
        );

        // Initialise past existing numbers (once, while still at the start).
        if ($sequence->wasRecentlyCreated && $table && Schema::hasTable($table)) {
            $max = DB::table($table)->where('tenant_id', $tenantId)->whereNotNull('number')
                ->pluck('number')
                ->map(fn ($v) => (int) preg_replace('/\D/', '', (string) $v))
                ->max() ?? 0;
            if ($max >= $sequence->next_number) {
                $sequence->update(['next_number' => $max + 1]);
            }
        }

        return $sequence;
    }

    /** Issue the next number for a tenant + document type. */
    public static function next(Tenant|int $tenant, string $type): string
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->id : $tenant;

        return DB::transaction(function () use ($tenantId, $type) {
            $sequence = self::sequenceFor($tenantId, $type);
            $sequence = NumberingSequence::whereKey($sequence->id)->lockForUpdate()->first();
            $number = $sequence->format($sequence->next_number);
            $sequence->increment('next_number');

            return $number;
        });
    }

    /** All sequences for a tenant (creating defaults), keyed by type. */
    public static function allFor(Tenant|int $tenant): array
    {
        return collect(array_keys(self::TYPES))
            ->mapWithKeys(fn ($type) => [$type => self::sequenceFor($tenant, $type)])
            ->all();
    }
}
