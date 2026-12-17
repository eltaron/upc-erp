<?php

namespace App\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Saas\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Completes a record before it is saved, so a form that leaves server-owned
 * values empty never fails in the database:
 *  - business identifiers (number / code / sku / slug) are generated
 *  - derived values are calculated (leave days, invoice VAT & total, payroll net)
 *  - required dates default to today
 */
class Autofill
{
    /** prefix for generated `number` / `code` per table */
    private const PREFIX = [
        'invoices' => 'INV-{Y}-', 'payments' => 'RCPT-', 'purchase_orders' => 'PO-{Y}-', 'contracts' => 'CT-{Y}-', 'quotations' => 'QT-{Y}-',
        'rfis' => 'RFI-', 'submittals' => 'SUB-', 'drawings' => 'DWG-', 'quality_records' => 'IR-', 'safety_records' => 'HSE-',
        'client_requests' => 'REQ-', 'employees' => 'EMP-', 'projects' => 'UPC-{y}-', 'equipment' => 'EQ-', 'inventory_items' => 'SKU-',
    ];

    public static function apply(Model $m): void
    {
        $table = $m->getTable();
        $required = self::requiredColumns($table);

        // ----- derived values
        if ($table === 'leave_requests' && $m->from_date && $m->to_date) {
            $m->days = max(1, Carbon::parse($m->from_date)->diffInDays(Carbon::parse($m->to_date)) + 1);
        }
        if ($table === 'invoices') {
            $amount = (float) $m->amount;
            if ($m->isDirty('amount') || ! $m->total) {
                $tenant = \App\Models\Tenant::find($m->tenant_id ?? app(TenantContext::class)->id());
                $m->vat = round($amount * (float) ($tenant?->vat_rate ?? config('upc.vat_rate', 15)) / 100, 2);
                $m->total = $amount + (float) $m->vat;
            }
            $m->paid ??= 0;
            $m->issue_date ??= now()->toDateString();
            $m->due_date ??= Carbon::parse($m->issue_date)->addDays(30)->toDateString();
        }
        if ($table === 'payroll_runs' && $m->gross !== null) {
            $m->net = (float) $m->gross - (float) $m->deductions;
        }
        if ($table === 'timesheets' && $m->week_start) {
            $m->week_start = Carbon::parse($m->week_start)->startOfWeek(Carbon::SUNDAY)->toDateString();
        }

        // ----- identifiers suggested by the browser can collide (records deleted, two users at once):
        //       if the value already belongs to ANOTHER row, issue the next free one instead
        foreach (['number', 'code', 'sku'] as $col) {
            if (isset($required[$col]) || array_key_exists($col, $m->getAttributes())) {
                if ($m->{$col} && self::scoped($m, $table)->where($col, $m->{$col})->when($m->exists, fn ($q) => $q->where('id', '!=', $m->getKey()))->exists()) {
                    $m->{$col} = self::nextNumber($m, $col);
                }
            }
        }

        // ----- per-tenant numbering sequences (invoices/quotations/POs/
        //       progress certificates/sale contracts) when number is empty
        $docType = \App\Saas\DocumentNumbering::TABLE_TYPES[$table] ?? null;
        if ($docType && Schema::hasColumn($table, 'number') && ($m->number === null || $m->number === '')) {
            $tenantId = $m->tenant_id ?? app(TenantContext::class)->id();
            if ($tenantId !== null && Schema::hasTable('numbering_sequences')) {
                $m->number = \App\Saas\DocumentNumbering::next((int) $tenantId, $docType);
            }
        }

        // ----- generated identifiers & defaults for required columns left empty
        foreach ($required as $col => $type) {
            if ($m->{$col} !== null && $m->{$col} !== '') {
                continue;
            }
            $m->{$col} = match (true) {
                in_array($col, ['number', 'code', 'sku'], true) => self::nextNumber($m, $col),
                $col === 'slug' => self::slugFor($m),
                $col === 'week_start' => now()->startOfWeek(Carbon::SUNDAY)->toDateString(),
                in_array($type, ['date', 'datetime', 'timestamp'], true) => now()->toDateString(),
                in_array($type, ['decimal', 'int', 'bigint', 'smallint', 'tinyint', 'double', 'float'], true) && ! str_ends_with($col, '_id') => 0,
                default => $m->{$col},   // genuinely required (name, title…) → validation message from the API
            };
        }
    }

    private static function nextNumber(Model $m, string $col): string
    {
        $table = $m->getTable();
        $prefix = strtr(self::PREFIX[$table] ?? strtoupper(Str::substr($table, 0, 3)).'-', ['{Y}' => now()->format('Y'), '{y}' => now()->format('y')]);
        $last = self::scoped($m, $table)->where($col, 'like', $prefix.'%')->pluck($col)
            ->map(fn ($v) => (int) preg_replace('/\D/', '', Str::after($v, $prefix)))->max() ?? 0;
        if ($table === 'client_requests') {
            $last = max($last, 1000);
        }

        return $prefix.str_pad((string) ($last + 1), $table === 'payments' ? 4 : 3, '0', STR_PAD_LEFT);
    }

    /** Identifier collisions are per-tenant on tenant-scoped tables. */
    private static function scoped(Model $m, string $table)
    {
        $q = DB::table($table);
        if (Schema::hasColumn($table, 'tenant_id')) {
            $tenantId = $m->tenant_id ?? app(TenantContext::class)->id();
            if ($tenantId !== null) {
                $q->where('tenant_id', $tenantId);
            }
        }

        return $q;
    }

    private static function slugFor(Model $m): string
    {
        $title = $m->getAttributes()['title'] ?? $m->getAttributes()['name'] ?? null;
        $title = is_string($title) ? (json_decode($title, true)['en'] ?? json_decode($title, true)['ar'] ?? $title) : $title;
        $base = Str::slug((string) $title) ?: Str::lower(Str::random(6));
        $slug = $base;
        for ($i = 2; DB::table($m->getTable())->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** NOT NULL columns without a default (cached per table) */
    private static function requiredColumns(string $table): array
    {
        return Cache::rememberForever('upc.required.'.DB::connection()->getDriverName().".$table", function () use ($table) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                // PRAGMA table_info: name, type, notnull, dflt_value, pk
                return collect(DB::select("PRAGMA table_info($table)"))
                    ->filter(fn ($r) => $r->notnull && $r->dflt_value === null && ! $r->pk)
                    ->mapWithKeys(fn ($r) => [$r->name => strtolower(preg_replace('/\(.*\)/', '', $r->type))])
                    ->except(['id', 'created_at', 'updated_at'])->all();
            }

            return collect(DB::select(
                'SELECT COLUMN_NAME c, DATA_TYPE d FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND IS_NULLABLE = "NO" AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE "%auto_increment%"',
                [$table]
            ))->mapWithKeys(fn ($r) => [$r->c => $r->d])->except(['id', 'created_at', 'updated_at'])->all();
        });
    }
}
