<?php

namespace Tests\Feature;

use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Tenant;
use Database\Seeders\SaasSeeder;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Dual-market pricing: SA SAR 199/499/999, EG EGP 1,499/2,999/5,999 (before VAT). */
class DualPricingTest extends TestCase
{
    private function provision(string $slug, string $plan = 'basic', ?string $market = null): Tenant
    {
        $args = [
            'name' => ucfirst($slug).' Co', 'slug' => $slug,
            '--admin-email' => "owner@{$slug}.example",
            '--admin-password' => 'secret-password-1', '--plan' => $plan,
        ];
        if ($market) {
            $args['--market'] = $market;
        }
        $this->assertSame(0, Artisan::call('saas:provision-tenant', $args), Artisan::output());

        return Tenant::where('slug', $slug)->firstOrFail();
    }

    public function test_seeder_creates_both_markets_idempotently(): void
    {
        $expected = [
            'basic' => ['SA' => ['199.00', 'SAR'], 'EG' => ['1499.00', 'EGP']],
            'pro' => ['SA' => ['499.00', 'SAR'], 'EG' => ['2999.00', 'EGP']],
            'enterprise' => ['SA' => ['999.00', 'SAR'], 'EG' => ['5999.00', 'EGP']],
        ];
        foreach ($expected as $slug => $markets) {
            $plan = Plan::where('slug', $slug)->firstOrFail();
            foreach ($markets as $market => [$amount, $currency]) {
                $row = $plan->priceFor($market);
                $this->assertNotNull($row, "{$slug}/{$market} price missing");
                $this->assertSame($amount, (string) $row->price_monthly);
                $this->assertSame($currency, $row->currency);
            }
        }

        $count = PlanPrice::count();
        (new SaasSeeder)->run();
        $this->assertSame($count, PlanPrice::count(), 're-seeding must not duplicate prices');
    }

    public function test_egypt_tenant_is_billed_egp_with_egypt_vat(): void
    {
        $tenant = $this->provision('cairo-build', 'pro', 'EG');
        $this->assertSame('EG', $tenant->marketCode());
        $this->assertSame('EGP', $tenant->currency);
        $this->assertSame('14.00', (string) $tenant->vat_rate);
        $this->assertSame('Africa/Cairo', $tenant->timezone);

        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('2999.00', (string) $invoice->amount);
        $this->assertSame('EGP', $invoice->currency);
        $this->assertSame('419.86', (string) $invoice->tax_amount); // 14% VAT
        $this->assertSame('3418.86', (string) $invoice->total);
        $this->assertSame('EG', $invoice->meta['market']);
        $this->assertFalse($invoice->meta['price_fallback']);
    }

    public function test_saudi_tenant_billing_unchanged(): void
    {
        $tenant = $this->provision('riyadh-build', 'basic'); // default market SA
        $this->assertSame('SA', $tenant->marketCode());

        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('199.00', (string) $invoice->amount);
        $this->assertSame('SAR', $invoice->currency);
        $this->assertSame('228.85', (string) $invoice->total); // +15% VAT, as before
    }

    public function test_missing_market_price_falls_back_to_default_market(): void
    {
        $plan = Plan::where('slug', 'basic')->firstOrFail();
        $plan->prices()->where('market', 'EG')->delete();

        $resolved = $plan->fresh()->resolvedPrice('EG');
        $this->assertTrue($resolved['fallback']);
        $this->assertSame(199.0, $resolved['amount']);
        $this->assertSame('SAR', $resolved['currency']);
        $this->assertSame('SA', $resolved['market']);

        // No regional rows at all → legacy plan columns.
        $plan->prices()->delete();
        $legacy = $plan->fresh()->resolvedPrice('EG');
        $this->assertTrue($legacy['fallback']);
        $this->assertSame(199.0, $legacy['amount']);
        $this->assertSame('SAR', $legacy['currency']);
    }

    public function test_platform_admin_can_edit_regional_prices(): void
    {
        $plan = Plan::where('slug', 'basic')->firstOrFail();

        $this->actingAs($this->staff())->put(route('platform.plans.update', $plan), [
            'name' => $plan->name, 'slug' => $plan->slug,
            'price_monthly' => 199, 'currency' => 'SAR', 'trial_days' => 14,
            'is_active' => 1, 'modules' => $plan->modules,
            'prices' => ['SA' => 219, 'EG' => 1599],
        ])->assertRedirect(route('platform.plans.index'));

        $plan->refresh();
        $this->assertSame('219.00', (string) $plan->priceFor('SA')->price_monthly);
        $this->assertSame('1599.00', (string) $plan->priceFor('EG')->price_monthly);
        $this->assertSame('219.00', (string) $plan->price_monthly, 'default market mirrors to legacy column');

        // Blank regional price removes the row → fallback applies.
        $this->actingAs($this->staff())->put(route('platform.plans.update', $plan), [
            'name' => $plan->name, 'slug' => $plan->slug,
            'price_monthly' => 219, 'currency' => 'SAR', 'trial_days' => 14,
            'is_active' => 1, 'modules' => $plan->modules,
            'prices' => ['SA' => 219, 'EG' => ''],
        ])->assertRedirect();
        $this->assertNull($plan->fresh()->priceFor('EG'));
    }

    public function test_platform_admin_creates_egypt_tenant_and_market_switch(): void
    {
        $plan = Plan::where('slug', 'basic')->firstOrFail();
        $this->actingAs($this->staff())->post(route('platform.tenants.store'), [
            'name' => 'Nile Contracting', 'slug' => 'nile', 'plan_id' => $plan->id,
            'admin_email' => 'owner@nile.example', 'market' => 'EG',
        ])->assertRedirect();

        $tenant = Tenant::where('slug', 'nile')->firstOrFail();
        $this->assertSame('EG', $tenant->marketCode());
        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('1499.00', (string) $invoice->amount);
        $this->assertSame('EGP', $invoice->currency);

        // Switching market aligns currency/VAT for future invoices.
        $this->actingAs($this->staff())->put(route('platform.tenants.update', $tenant), [
            'name' => $tenant->name, 'slug' => $tenant->slug,
            'status' => 'active', 'market' => 'SA',
        ])->assertRedirect();
        $tenant->refresh();
        $this->assertSame('SA', $tenant->marketCode());
        $this->assertSame('SAR', $tenant->currency);
        $this->assertSame('15.00', (string) $tenant->vat_rate);
        // Already-issued invoice is untouched.
        $this->assertSame('EGP', $invoice->fresh()->currency);
    }
}
