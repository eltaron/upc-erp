<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Lease;
use App\Models\PurchaseOrder;
use App\Models\SupplierPayment;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Sprint 6 demo additions for tenant #1 (idempotent, additive):
 * one supplier payment against an existing PO, rent schedule rows for the
 * demo lease, HR document-expiry demo dates, a portal notification, and a
 * default (disabled-value) late-fee config is left to settings UI.
 */
class PolishSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        if (! $tenant) {
            return;
        }
        $tid = $tenant->id;

        // Supplier payment demo: partial payment on the first open PO.
        $po = PurchaseOrder::withoutTenantScope()
            ->where('tenant_id', $tid)
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->whereNotNull('supplier_id')
            ->orderBy('id')->first();
        if ($po && $po->effectiveTotal() > 0) {
            SupplierPayment::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'reference' => 'DEMO-SUP-PAY-1'],
                ['supplier_id' => $po->supplier_id, 'purchase_order_id' => $po->id,
                    'amount' => round($po->effectiveTotal() * 0.25, 2),
                    'currency' => $po->currency ?: 'SAR', 'method' => 'transfer',
                    'date' => now()->subDays(5)->toDateString(),
                    'notes' => 'Demo supplier payment (Sprint 6).']
            );
        }

        // Rent ledger rows for active leases (idempotent generation).
        Lease::withoutTenantScope()->where('tenant_id', $tid)->where('status', 'active')
            ->get()->each(fn ($lease) => $lease->generateRentSchedule());

        // HR expiry demo: first active employees get near-term document dates
        // only when those fields are still empty.
        $employees = Employee::withoutTenantScope()->where('tenant_id', $tid)
            ->where('status', 'active')->orderBy('id')->take(3)->get();
        foreach ($employees as $i => $e) {
            $patch = [];
            if (! $e->passport_expiry) {
                $patch['passport_expiry'] = now()->addDays(20 + $i * 15)->toDateString();
            }
            if (! $e->contract_end_date) {
                $patch['contract_end_date'] = now()->addDays(45 + $i * 10)->toDateString();
            }
            if (! $e->annual_leave_entitlement) {
                $patch['annual_leave_entitlement'] = 21;
            }
            if ($patch) {
                $e->forceFill($patch)->saveQuietly();
            }
        }

        // Portal notification demo for the demo buyer client.
        $client = Client::withoutTenantScope()->where('tenant_id', $tid)
            ->where('email', 'client@bunat.sa')->first();
        if ($client) {
            AppNotification::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'client_id' => $client->id, 'link' => 'requests'],
                ['icon' => 'fa-solid fa-headset',
                    'title' => ['ar' => 'مرحباً بك في بوابة العملاء — تابع طلباتك وفواتيرك من هنا',
                        'en' => 'Welcome to the client portal — track your requests and invoices here']]
            );
        }
    }
}
