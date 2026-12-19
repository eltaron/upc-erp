<?php

namespace Database\Seeders;

use App\Models\BillingInvoice;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Saas\BillingService;
use Illuminate\Database\Seeder;

/**
 * Sprint 5 seed (idempotent):
 *  - copies global settings into tenant #1's tenant_settings layer (once)
 *  - demo billing for tenant #1: current invoice paid + next-period issued
 * Existing seed data is untouched.
 */
class BillingSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        if (! $tenant) {
            return;
        }

        if (TenantSetting::where('tenant_id', $tenant->id)->doesntExist()) {
            foreach (Setting::allGlobal() as $key => $value) {
                TenantSetting::create(['tenant_id' => $tenant->id, 'key' => $key, 'value' => $value]);
            }
        }

        if (app()->isProduction()) {
            return;
        }

        $subscription = $tenant->subscription;
        if (! $subscription) {
            return;
        }

        $invoice = BillingService::invoiceForSubscription($subscription, 'demo-seed');
        if ($invoice && $invoice->status !== 'paid' && $invoice->balance() > 0) {
            BillingService::recordPayment($invoice, $invoice->balance(), 'bank', 'DEMO-SEED-PAYMENT');
        }

        $nextExists = BillingInvoice::where('tenant_id', $tenant->id)
            ->where('meta->demo', 'next-period')->exists();
        if (! $nextExists) {
            $start = now()->addMonth()->startOfMonth();
            $next = BillingService::createInvoice($tenant, $subscription, 'demo-next-period', $start, $start->copy()->addMonth());
            $next->update(['meta' => array_merge($next->meta ?? [], ['demo' => 'next-period'])]);
        }
    }
}
