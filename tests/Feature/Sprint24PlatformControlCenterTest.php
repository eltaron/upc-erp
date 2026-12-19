<?php

namespace Tests\Feature;

use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Plan;
use App\Models\SignupRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\PlatformInsights;
use App\Saas\ProvisionTenantService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 24 — platform control center: dashboard aggregates (pending
 * queue, tenants by account type, MRR by market/currency, collected /
 * outstanding / past-due, trials ending, usage), tenant list filters +
 * row data, tenant detail aggregates, signup queue filters/counts,
 * reports, and platform-admin-only access everywhere.
 */
class Sprint24PlatformControlCenterTest extends TestCase
{
    private function platformAdmin(): User
    {
        return User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
    }

    /** Provision a tenant on an account package; returns [Tenant, admin]. */
    private function makeTenant(string $planSlug, string $market = 'SA', ?string $name = null): array
    {
        $plan = Plan::where('slug', $planSlug)->firstOrFail();
        $slug = $planSlug.'-s24-'.uniqid();
        $result = app(ProvisionTenantService::class)->provision(
            $name ?? ucfirst($planSlug).' S24 Co', $slug, $plan,
            "owner@{$slug}.example", 'Owner', 'Secret-password-1', $market, null,
            [
                'account_type' => $plan->account_type,
                'company_type' => $plan->account_type === 'engineer' ? null : 'general-contracting',
                'specializations' => ['مقاولات عامة'],
                'role_seats' => $plan->account_type === 'engineer'
                    ? ['admin' => 1]
                    : ['admin' => 1, 'manager' => 1, 'engineer' => 2],
            ],
        );

        return [$result['tenant']->fresh(), $result['admin']];
    }

    private function makeSignup(string $planSlug, string $market, string $status = 'pending'): SignupRequest
    {
        $plan = Plan::where('slug', $planSlug)->firstOrFail();
        $slug = 'req-'.$planSlug.'-'.uniqid();

        return SignupRequest::create([
            'plan_id' => $plan->id,
            'account_type' => $plan->account_type,
            'name' => 'Request '.$slug,
            'slug' => $slug,
            'contact_name' => 'Requester',
            'contact_email' => "req@{$slug}.example",
            'market' => $market,
            'password' => Hash::make('Secret-password-1'),
            'status' => $status,
        ]);
    }

    private function invoice(Tenant $tenant, string $status, float $total, string $currency, float $paid = 0): BillingInvoice
    {
        return BillingInvoice::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $tenant->subscription?->id,
            'plan_id' => $tenant->subscription?->plan_id,
            'number' => 'S24-'.uniqid(),
            'amount' => $total, 'tax_rate' => 0, 'tax_amount' => 0,
            'total' => $total, 'amount_paid' => $paid,
            'currency' => $currency, 'status' => $status,
            'due_date' => now()->addDays(7),
        ]);
    }

    public function test_dashboard_aggregates_are_correct(): void
    {
        $before = PlatformInsights::dashboard();

        // SA contracting + EG real-estate, both active => MRR 499 SAR / 2,999 EGP.
        [$contracting] = $this->makeTenant('contracting', 'SA');
        $contracting->subscription->update(['status' => 'active',
            'current_period_end' => now()->addMonth()]);
        [$realEstate] = $this->makeTenant('real-estate', 'EG');
        $realEstate->subscription->update(['status' => 'active',
            'current_period_end' => now()->addMonth()]);

        // Engineer trial ending in 3 days (soon) vs combined in 30 (not soon).
        [$engineer] = $this->makeTenant('engineer', 'SA');
        $engineer->subscription->update(['status' => 'trial',
            'trial_ends_at' => now()->addDays(3), 'current_period_end' => now()->addDays(3)]);
        [$combined] = $this->makeTenant('combined', 'EG');
        $combined->subscription->update(['status' => 'trial',
            'trial_ends_at' => now()->addDays(30), 'current_period_end' => now()->addDays(30)]);

        $pendingA = $this->makeSignup('contracting', 'SA');
        $this->makeSignup('engineer', 'EG');
        $this->makeSignup('combined', 'SA', 'rejected');

        // Collected revenue + outstanding / past-due invoices.
        $paidInvoice = $this->invoice($contracting, 'paid', 499, 'SAR', 499);
        BillingPayment::create(['billing_invoice_id' => $paidInvoice->id,
            'tenant_id' => $contracting->id, 'amount' => 499, 'currency' => 'SAR',
            'method' => 'manual', 'paid_at' => now()]);
        $egInvoice = $this->invoice($realEstate, 'paid', 2999, 'EGP', 2999);
        BillingPayment::create(['billing_invoice_id' => $egInvoice->id,
            'tenant_id' => $realEstate->id, 'amount' => 2999, 'currency' => 'EGP',
            'method' => 'manual', 'paid_at' => now()]);
        $this->invoice($contracting, 'issued', 573.85, 'SAR');
        $this->invoice($contracting, 'past_due', 100, 'SAR');

        $after = PlatformInsights::dashboard();

        $this->assertSame($before['pendingSignups'] + 2, $after['pendingSignups']);
        $this->assertTrue($after['pendingQueue']->contains('id', $pendingA->id));
        foreach (['contracting', 'real-estate', 'engineer', 'combined'] as $type) {
            $this->assertSame($before['tenantsByAccountType'][$type] + 1,
                $after['tenantsByAccountType'][$type], "account type {$type}");
        }
        $this->assertSame($before['tenantsByAccountType']['legacy'],
            $after['tenantsByAccountType']['legacy']);
        $this->assertSame(($before['subscriptionCounts']['active'] ?? 0) + 2,
            $after['subscriptionCounts']['active']);
        $this->assertSame(($before['subscriptionCounts']['trial'] ?? 0) + 2,
            $after['subscriptionCounts']['trial']);

        // MRR by market + currency (active only; trials contribute 0).
        $this->assertEqualsWithDelta(($before['mrrByMarket']['SA']['amount'] ?? 0) + 499,
            $after['mrrByMarket']['SA']['amount'], 0.01);
        $this->assertEqualsWithDelta(($before['mrrByMarket']['EG']['amount'] ?? 0) + 2999,
            $after['mrrByMarket']['EG']['amount'], 0.01);
        $this->assertSame('SAR', $after['mrrByMarket']['SA']['currency']);
        $this->assertSame('EGP', $after['mrrByMarket']['EG']['currency']);
        $this->assertEqualsWithDelta(($before['mrrByCurrency']['SAR'] ?? 0) + 499,
            $after['mrrByCurrency']['SAR'], 0.01);

        // Collected / outstanding / past-due.
        $this->assertEqualsWithDelta(($before['revenueCollectedByCurrency']['SAR'] ?? 0) + 499,
            $after['revenueCollectedByCurrency']['SAR'], 0.01);
        $this->assertEqualsWithDelta(($before['revenueCollectedByCurrency']['EGP'] ?? 0) + 2999,
            $after['revenueCollectedByCurrency']['EGP'], 0.01);
        $this->assertEqualsWithDelta(($before['outstandingByCurrency']['SAR'] ?? 0) + 673.85,
            $after['outstandingByCurrency']['SAR'], 0.01);
        $this->assertSame($before['outstandingCount'] + 2, $after['outstandingCount']);
        $this->assertEqualsWithDelta(($before['pastDueByCurrency']['SAR'] ?? 0) + 100,
            $after['pastDueByCurrency']['SAR'], 0.01);
        $this->assertSame($before['pastDueCount'] + 1, $after['pastDueCount']);

        // Trials ending soon: engineer in, combined out.
        $soonTenantIds = $after['trialsEndingSoon']->pluck('tenant_id');
        $this->assertTrue($soonTenantIds->contains($engineer->id));
        $this->assertFalse($soonTenantIds->contains($combined->id));

        // Usage totals moved by the 4 provisioned admins.
        $this->assertSame($before['usageTotals']['users'] + 4, $after['usageTotals']['users']);
        $this->assertArrayHasKey('storage_mb', $after['usageTotals']);

        // Rendered dashboard: queue with direct approve, figures, links.
        $this->actingAs($this->platformAdmin())->get('/platform')->assertOk()
            ->assertSee($pendingA->name)
            ->assertSee(route('platform.signup-requests.approve', $pendingA), false)
            ->assertSee(route('platform.reports.index'), false)
            ->assertSee($engineer->name);
    }

    public function test_tenant_list_filters_and_row_data(): void
    {
        [$saContracting] = $this->makeTenant('contracting', 'SA', 'S24 SA Contracting');
        $saContracting->subscription->update(['status' => 'active',
            'current_period_end' => now()->addMonth()]);
        [$egRealEstate] = $this->makeTenant('real-estate', 'EG', 'S24 EG RealEstate');
        [$engineer] = $this->makeTenant('engineer', 'SA', 'S24 Engineer');
        $engineer->update(['status' => 'suspended']);

        $this->actingAs($this->platformAdmin());

        // Account-type filter.
        $this->get('/platform/tenants?account_type=contracting')->assertOk()
            ->assertSee('S24 SA Contracting')->assertDontSee('S24 EG RealEstate');
        // Market filter.
        $this->get('/platform/tenants?market=EG')->assertOk()
            ->assertSee('S24 EG RealEstate')->assertDontSee('S24 SA Contracting');
        // Plan filter (current package).
        $planId = Plan::where('slug', 'real-estate')->value('id');
        $this->get("/platform/tenants?plan_id={$planId}")->assertOk()
            ->assertSee('S24 EG RealEstate')->assertDontSee('S24 SA Contracting');
        // Status + search filters.
        $this->get('/platform/tenants?status=suspended&q=S24')->assertOk()
            ->assertSee('S24 Engineer')->assertDontSee('S24 SA Contracting');
        // Legacy filter excludes account-package tenants.
        $this->get('/platform/tenants?account_type=legacy')->assertOk()
            ->assertDontSee('S24 SA Contracting');

        // Row data: public site URL, seats usage, MRR contribution.
        $this->get('/platform/tenants?q=S24+SA+Contracting')->assertOk()
            ->assertSee('/site/'.$saContracting->slug, false)
            ->assertSee('1 / 4', false)          // seats: 1 admin used of 1+1+2
            ->assertSee('499 SAR', false);       // MRR contribution
    }

    public function test_tenant_detail_aggregates(): void
    {
        [$tenant] = $this->makeTenant('contracting', 'SA', 'S24 Detail Co');
        $tenant->subscription->update(['status' => 'active',
            'current_period_end' => now()->addMonth()]);
        $paid = $this->invoice($tenant, 'paid', 499, 'SAR', 499);
        BillingPayment::create(['billing_invoice_id' => $paid->id,
            'tenant_id' => $tenant->id, 'amount' => 499, 'currency' => 'SAR',
            'method' => 'manual', 'paid_at' => now()]);
        $this->invoice($tenant, 'issued', 200, 'SAR');

        $this->actingAs($this->platformAdmin())
            ->get("/platform/tenants/{$tenant->id}")->assertOk()
            ->assertSee('/site/'.$tenant->slug, false)
            ->assertSee('/profile/'.$tenant->slug, false)
            ->assertSee($tenant->siteTheme(), false)
            ->assertSee('499 SAR', false)        // MRR contribution
            ->assertSee('499.00 SAR', false)     // collected total
            ->assertSee('200.00 SAR', false)     // outstanding balance
            // Existing actions still present (reuse endpoints).
            ->assertSee(route('platform.tenants.suspend', $tenant), false)
            ->assertSee(route('platform.tenants.extend-trial', $tenant), false)
            ->assertSee(route('platform.tenants.seats.update', $tenant), false)
            ->assertSee(route('platform.subscriptions.edit', $tenant->subscription), false);
    }

    public function test_signup_queue_filters_and_counts(): void
    {
        $pendingContracting = $this->makeSignup('contracting', 'SA');
        $pendingEngineer = $this->makeSignup('engineer', 'EG');
        $rejected = $this->makeSignup('combined', 'SA', 'rejected');

        $this->actingAs($this->platformAdmin());

        $this->get('/platform/signup-requests?status=pending&account_type=engineer')
            ->assertOk()->assertSee($pendingEngineer->name)
            ->assertDontSee($pendingContracting->name)
            ->assertDontSee($rejected->name);
        $this->get('/platform/signup-requests?market=EG')->assertOk()
            ->assertSee($pendingEngineer->name)
            ->assertDontSee($pendingContracting->name);
        $this->get('/platform/signup-requests?status=rejected')->assertOk()
            ->assertSee($rejected->name)
            ->assertDontSee($pendingEngineer->name);

        // Counts are exposed for the chips + nav badge.
        $response = $this->get('/platform/signup-requests')->assertOk();
        $statusCounts = $response->viewData('statusCounts');
        $this->assertSame(SignupRequest::pending()->count(), (int) $statusCounts['pending']);
        $typeCounts = $response->viewData('accountTypeCounts');
        $this->assertGreaterThanOrEqual(1, (int) $typeCounts['engineer']);
    }

    public function test_reports_from_real_data(): void
    {
        $before = PlatformInsights::reports();

        [$tenant] = $this->makeTenant('contracting', 'SA');
        $tenant->subscription->update(['status' => 'active',
            'current_period_end' => now()->addMonth()]);
        $invoice = $this->invoice($tenant, 'paid', 499, 'SAR', 499);
        BillingPayment::create(['billing_invoice_id' => $invoice->id,
            'tenant_id' => $tenant->id, 'amount' => 499, 'currency' => 'SAR',
            'method' => 'manual', 'paid_at' => now()]);

        $after = PlatformInsights::reports();
        $month = now()->format('Y-m');

        $this->assertEqualsWithDelta(
            ($before['revenueByMonth'][$month]['SAR'] ?? 0) + 499,
            $after['revenueByMonth'][$month]['SAR'], 0.01);
        $growth = collect($after['tenantGrowth'])->firstWhere('month', $month);
        $growthBefore = collect($before['tenantGrowth'])->firstWhere('month', $month);
        $this->assertSame(($growthBefore['new'] ?? 0) + 1, $growth['new']);
        $this->assertSame(Tenant::count(), $growth['total']);

        $contractingRow = $after['packageDistribution']
            ->first(fn ($row) => $row['plan']->slug === 'contracting');
        $contractingBefore = $before['packageDistribution']
            ->first(fn ($row) => $row['plan']->slug === 'contracting');
        $this->assertSame(($contractingBefore['tenants'] ?? 0) + 1, $contractingRow['tenants']);
        $this->assertSame(($contractingBefore['active'] ?? 0) + 1, $contractingRow['active']);
        $this->assertEqualsWithDelta(($contractingBefore['mrr']['SAR'] ?? 0) + 499,
            $contractingRow['mrr']['SAR'], 0.01);

        $this->actingAs($this->platformAdmin())->get('/platform/reports')->assertOk()
            ->assertSee($month, false)
            ->assertSee('499.00 SAR', false);
    }

    public function test_platform_control_center_is_admin_only(): void
    {
        [$tenant, $tenantAdmin] = $this->makeTenant('contracting', 'SA');
        $signup = $this->makeSignup('engineer', 'SA');

        $urls = [
            '/platform', '/platform/reports', '/platform/tenants',
            "/platform/tenants/{$tenant->id}",
            '/platform/signup-requests', "/platform/signup-requests/{$signup->id}",
            '/platform/plans', '/platform/subscriptions', '/platform/billing',
            '/platform/users',
        ];

        // Guest -> login redirect.
        $this->get('/platform/reports')->assertRedirect(route('erp.login'));

        // Tenant admin (staff of a customer account) -> 403 everywhere.
        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])->actingAs($tenantAdmin);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        // UPC staff without platform-admin flag -> 403 too.
        $this->actingAs($this->staff('accountant'));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        // Platform admin reaches everything.
        $this->actingAs($this->platformAdmin());
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }
}
