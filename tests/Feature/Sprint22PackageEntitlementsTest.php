<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Profile;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\ProvisionTenantService;
use App\Saas\QuotaService;
use App\Saas\SeatService;
use Tests\TestCase;

/**
 * Sprint 22 — package definitions/entitlements per account type enforced:
 * role seats, module gating, company type/specializations, quotas and
 * platform package change.
 */
class Sprint22PackageEntitlementsTest extends TestCase
{
    /** Provision a tenant on an account package; returns [Tenant, admin User]. */
    private function makeTenant(string $planSlug, array $attributes = []): array
    {
        $plan = Plan::where('slug', $planSlug)->firstOrFail();
        $slug = $planSlug.'-co-'.uniqid();
        $result = app(ProvisionTenantService::class)->provision(
            ucfirst($planSlug).' Co', $slug, $plan,
            "owner@{$slug}.example", 'Owner', 'Secret-password-1', 'SA', null,
            array_merge([
                'account_type' => $plan->account_type,
                'company_type' => $plan->account_type === 'engineer' ? null : 'general-contracting',
                'specializations' => ['مقاولات عامة'],
                'role_seats' => $plan->account_type === 'engineer'
                    ? ['admin' => 1]
                    : ['admin' => 1, 'manager' => 1, 'engineer' => 1, 'accountant' => 0, 'sales' => 1, 'hr' => 0, 'worker' => 2],
            ], $attributes),
        );

        return [$result['tenant'], $result['admin']];
    }

    private function asTenant(Tenant $tenant, User $admin): static
    {
        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])->actingAs($admin);

        return $this;
    }

    private function createUser(string $email, string $role)
    {
        return $this->api('POST', '/erp/api/users', [
            'name' => 'Team Member', 'email' => $email,
            'password' => 'Secret-password-1', 'role' => $role, 'status' => 'active',
        ]);
    }

    /* ------------------------------ seats ------------------------------ */

    public function test_role_seats_enforced_on_user_create(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);

        // The provisioned tenant admin already holds the single admin seat.
        $this->createUser('admin2@x.example', 'admin')
            ->assertForbidden()->assertJsonPath('seats.type', 'admin');
        // One engineer seat: first ok, second refused with a clear error.
        $this->createUser('eng1@x.example', 'engineer')->assertCreated();
        $this->createUser('eng2@x.example', 'engineer')
            ->assertForbidden()->assertJsonPath('seats.type', 'engineer')
            ->assertJsonPath('seats.allowed', 1)->assertJsonPath('seats.used', 1);
        // Zero accountant seats.
        $this->createUser('acc@x.example', 'accountant')
            ->assertForbidden()->assertJsonPath('seats.type', 'accountant');
        // Worker seats (2) still available.
        $this->createUser('w1@x.example', 'worker')->assertCreated();
        $this->createUser('w2@x.example', 'worker')->assertCreated();
        $this->createUser('w3@x.example', 'worker')->assertForbidden();

        $summary = SeatService::summary($tenant->fresh());
        $this->assertSame(1, $summary['rows']['admin']['used']);
        $this->assertSame(2, $summary['rows']['worker']['used']);
        $this->assertTrue($summary['rows']['engineer']['full']);
    }

    public function test_editor_role_counts_against_manager_seats_and_role_change_is_guarded(): void
    {
        [$tenant, $admin] = $this->makeTenant('real-estate');
        $this->asTenant($tenant, $admin);

        $editor = $this->createUser('ed@x.example', 'editor')->assertCreated()->json();
        // Manager seat (1) is now taken by the editor.
        $this->createUser('mgr@x.example', 'manager')
            ->assertForbidden()->assertJsonPath('seats.type', 'manager');

        // Moving the editor to engineer (1 free seat) works…
        $this->api('PUT', '/erp/api/users/'.$editor['id'], ['role' => 'engineer'])->assertOk();
        // …but moving them to accountant (0 seats) is refused.
        $this->api('PUT', '/erp/api/users/'.$editor['id'], ['role' => 'accountant'])
            ->assertForbidden()->assertJsonPath('seats.type', 'accountant');
        // A profile-only edit never trips the seat guard.
        $this->api('PUT', '/erp/api/users/'.$editor['id'], ['name' => 'Renamed'])->assertOk();
    }

    public function test_engineer_account_is_single_user(): void
    {
        [$tenant, $admin] = $this->makeTenant('engineer');
        $this->asTenant($tenant, $admin);

        $this->assertSame(1, QuotaService::limitFor($tenant, 'users'));
        $this->assertTrue(QuotaService::exceeded($tenant, 'users'));
        $summary = SeatService::summary($tenant);
        $this->assertSame(1, $summary['total_allowed']);
        $this->assertSame(1, $summary['rows']['admin']['used']);
        // No users module in the engineer package at all.
        $this->createUser('second@x.example', 'engineer')->assertForbidden();
        // Seat allocation is forced back to the single admin seat.
        $this->post('/erp/billing/seats', ['role_seats' => ['admin' => 5, 'engineer' => 5]])
            ->assertRedirect();
        $this->assertSame(1, SeatService::summary($tenant->fresh())['total_allowed']);
        // Billing page shows package + seats.
        $this->get('/erp/billing')->assertOk()->assertSee('حساب مهندس');
    }

    public function test_tenant_admin_adjusts_seats_within_plan_limit_only(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting'); // plan limit 25 users
        $this->asTenant($tenant, $admin);

        $this->post('/erp/billing/seats', ['role_seats' => [
            'admin' => 1, 'manager' => 2, 'engineer' => 10, 'accountant' => 2, 'sales' => 2, 'hr' => 1, 'worker' => 7,
        ]])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(25, SeatService::summary($tenant->fresh())['total_allowed']);

        // Above the plan user limit: refused.
        $this->post('/erp/billing/seats', ['role_seats' => ['admin' => 1, 'worker' => 30]])
            ->assertSessionHasErrors('role_seats');
        // Below current usage (admin seat in use): refused.
        $this->post('/erp/billing/seats', ['role_seats' => ['admin' => 0, 'worker' => 2]])
            ->assertSessionHasErrors('role_seats.admin');

        // Usage endpoint exposes package + seats to the tenant.
        $this->api('GET', '/erp/api/billing/usage')->assertOk()
            ->assertJsonPath('plan.account_type', 'contracting')
            ->assertJsonPath('seats.rows.admin.used', 1)
            ->assertJsonPath('seats.total_allowed', 25);
    }

    public function test_platform_admin_adjusts_any_tenant_seats_and_company_profile(): void
    {
        [$tenant] = $this->makeTenant('contracting');
        $platform = User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
        $this->actingAs($platform);

        $this->get('/platform/tenants/'.$tenant->id)->assertOk()->assertSee('مقاعد الأدوار');
        $this->post('/platform/tenants/'.$tenant->id.'/seats', ['role_seats' => [
            'admin' => 2, 'engineer' => 40, // platform may exceed plan limit
        ]])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(42, SeatService::summary($tenant->fresh())['total_allowed']);

        $this->post('/platform/tenants/'.$tenant->id.'/company-profile', [
            'company_type' => 'infrastructure',
            'specializations' => ['طرق وبنية تحتية'],
            'specializations_other' => 'جسور، أنفاق',
        ])->assertRedirect()->assertSessionHas('success');
        $tenant->refresh();
        $this->assertSame('infrastructure', $tenant->company_type);
        $this->assertSame(['طرق وبنية تحتية', 'جسور', 'أنفاق'], $tenant->specializations);

        // A tenant admin cannot use platform endpoints.
        [, $tenantAdmin] = $this->makeTenant('real-estate');
        $this->actingAs($tenantAdmin)
            ->post('/platform/tenants/'.$tenant->id.'/seats', ['role_seats' => ['admin' => 9]])
            ->assertForbidden();
    }

    /* ------------------------- module entitlements ------------------------- */

    public function test_engineer_module_entitlements(): void
    {
        [$tenant, $admin] = $this->makeTenant('engineer');
        $this->asTenant($tenant, $admin);

        // Allowed: own work tracking + profile.
        $this->api('GET', '/erp/api/jobs')->assertOk();
        $this->api('GET', '/erp/api/tasks')->assertOk();
        $this->api('GET', '/erp/api/profiles')->assertOk();
        $this->get('/erp/projects')->assertOk();
        // Denied: contracting, real-estate and finance-heavy modules.
        $this->api('GET', '/erp/api/boqItems')->assertForbidden();
        $this->api('GET', '/erp/api/units')->assertForbidden();
        $this->api('GET', '/erp/api/invoices')->assertForbidden();
        $this->api('GET', '/erp/api/accounting/accounts')->assertForbidden();
        $this->api('GET', '/erp/api/e-invoices')->assertForbidden();
        $this->api('GET', '/erp/api/ai/history')->assertForbidden();
        $this->api('GET', '/erp/api/workforce/employees')->assertForbidden();
        $this->api('GET', '/erp/api/maintenance')->assertForbidden();
        $this->api('GET', '/erp/api/crmLeads')->assertForbidden();
        $this->api('GET', '/erp/api/service-packages')->assertForbidden();
        $this->get('/erp/invoices')->assertForbidden();
        $this->get('/erp/units')->assertForbidden();
        $this->get('/erp/boq')->assertForbidden();
        // Boot data carries the package modules for the ERP menu.
        $this->get('/erp/dashboard')->assertOk()
            ->assertSee('"accountType":"engineer"', false)
            ->assertSee('"profiles"', false);
    }

    public function test_contracting_module_entitlements(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);

        $this->api('GET', '/erp/api/boqItems')->assertOk();
        $this->api('GET', '/erp/api/workforce/employees')->assertOk();
        $this->api('GET', '/erp/api/accounting/accounts')->assertOk();
        $this->api('GET', '/erp/api/equipment/map-data')->assertOk();
        $this->get('/erp/boq')->assertOk();
        // Real-estate-only modules are closed.
        $this->api('GET', '/erp/api/units')->assertForbidden();
        $this->api('GET', '/erp/api/developments')->assertForbidden();
        $this->api('GET', '/erp/api/real-estate/reports/inventory')->assertForbidden();
        $this->api('GET', '/erp/api/maintenance')->assertForbidden();
        $this->get('/erp/units')->assertForbidden();
        $this->get('/erp/developments')->assertForbidden();
    }

    public function test_real_estate_module_entitlements(): void
    {
        [$tenant, $admin] = $this->makeTenant('real-estate');
        $this->asTenant($tenant, $admin);

        $this->api('GET', '/erp/api/units')->assertOk();
        $this->api('GET', '/erp/api/maintenance')->assertOk();
        $this->api('GET', '/erp/api/crmLeads')->assertOk();
        $this->api('GET', '/erp/api/employees')->assertOk();
        $this->get('/erp/units')->assertOk();
        // Contracting-only modules are closed (incl. workforce/payroll/OCR).
        $this->api('GET', '/erp/api/boqItems')->assertForbidden();
        $this->api('GET', '/erp/api/workforce/employees')->assertForbidden();
        $this->api('GET', '/erp/api/payroll')->assertForbidden();
        $this->api('GET', '/erp/api/equipment/map-data')->assertForbidden();
        $this->api('GET', '/erp/api/ocr/documents')->assertForbidden();
        $this->api('GET', '/erp/api/hr/payslip/1')->assertForbidden();
        $this->get('/erp/boq')->assertForbidden();
        $this->get('/erp/workforce')->assertForbidden();
    }

    public function test_combined_package_opens_everything(): void
    {
        [$tenant, $admin] = $this->makeTenant('combined');
        $this->asTenant($tenant, $admin);

        $this->api('GET', '/erp/api/units')->assertOk();
        $this->api('GET', '/erp/api/boqItems')->assertOk();
        $this->api('GET', '/erp/api/maintenance')->assertOk();
        $this->api('GET', '/erp/api/workforce/employees')->assertOk();
        $this->get('/erp/units')->assertOk();
        $this->get('/erp/boq')->assertOk();
    }

    /* --------------------- company type / specializations --------------------- */

    public function test_tenant_admin_edits_company_profile_shown_publicly(): void
    {
        [$tenant, $admin] = $this->makeTenant('real-estate');
        // Sprint 23: provisioning already created the public profile.
        Profile::withoutTenantScope()->updateOrCreate(
            ['slug' => $tenant->slug],
            ['tenant_id' => $tenant->id, 'type' => 'company',
                'name' => $tenant->name, 'published' => true]);
        $this->asTenant($tenant, $admin);

        $this->post('/erp/billing/company-profile', [
            'company_type' => 'property-management',
            'specializations' => ['إدارة أملاك', 'صيانة وتشغيل'],
            'specializations_other' => 'تأجير قصير الأجل',
        ])->assertRedirect()->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('property-management', $tenant->company_type);
        $this->assertContains('تأجير قصير الأجل', $tenant->specializations);
        $this->assertSame('إدارة أملاك', $tenant->companyTypeLabel());
        $this->assertSame('property-management', $tenant->branding()['companyType']);

        // Shown on the public profile; invalid company type rejected.
        $this->get('/profile/'.$tenant->slug)->assertOk()
            ->assertSee('إدارة أملاك')->assertSee('تأجير قصير الأجل');
        $this->post('/erp/billing/company-profile', ['company_type' => 'nope'])
            ->assertSessionHasErrors('company_type');
    }

    public function test_engineer_skips_company_fields(): void
    {
        [$tenant, $admin] = $this->makeTenant('engineer');
        $this->asTenant($tenant, $admin);

        $this->get('/erp/billing')->assertOk()->assertDontSee('نوع الشركة والتخصصات');
        $this->post('/erp/billing/company-profile', ['company_type' => 'mep'])
            ->assertSessionHasErrors('company_type');
        $this->assertNull($tenant->fresh()->company_type);
    }

    /* -------------------------------- quotas -------------------------------- */

    public function test_company_quotas_enforced_for_account_plans(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);

        // Projects quota (tightened on the account plan) gates creation.
        $plan = Plan::where('slug', 'contracting')->firstOrFail();
        $plan->update(['limits' => array_merge($plan->limits, ['projects' => 1, 'storage_mb' => 0])]);
        $this->api('POST', '/erp/api/jobs', ['title' => ['ar' => 'مشروع', 'en' => 'Project One']])->assertCreated();
        $this->api('POST', '/erp/api/jobs', ['title' => ['ar' => 'مشروع ٢', 'en' => 'Project Two']])
            ->assertForbidden()->assertJsonPath('quota.key', 'projects');

        // Storage quota gates new media.
        $this->api('POST', '/erp/api/media', ['src' => 'uploads/x.jpg', 'name' => 'x.jpg'])
            ->assertForbidden()->assertJsonPath('quota.key', 'storage_mb');

        // Units quota is zero on contracting (module also closed).
        $this->assertSame(0, QuotaService::limitFor($tenant->fresh(), 'units'));
        $this->assertTrue(QuotaService::exceeded($tenant->fresh(), 'units'));
    }

    /* ----------------------------- package change ----------------------------- */

    public function test_platform_package_change_updates_entitlements(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);
        $this->api('GET', '/erp/api/units')->assertForbidden();

        $platform = User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
        $combined = Plan::where('slug', 'combined')->firstOrFail();
        $this->actingAs($platform)->put('/platform/subscriptions/'.$tenant->subscription->id, [
            'plan_id' => $combined->id, 'status' => 'active',
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
        ])->assertRedirect();

        $tenant->refresh();
        $this->assertSame('combined', $tenant->account_type);
        $this->assertSame('combined', $tenant->plan()->slug);

        // Entitlements follow the new package immediately.
        $this->asTenant($tenant, $admin);
        $this->api('GET', '/erp/api/units')->assertOk();
        $this->api('GET', '/erp/api/maintenance')->assertOk();
        $this->get('/erp/billing')->assertOk()->assertSee('مقاولات وعقارات معاً');
    }

    public function test_package_change_to_engineer_forces_single_seat(): void
    {
        [$tenant] = $this->makeTenant('real-estate');
        $platform = User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
        $engineer = Plan::where('slug', 'engineer')->firstOrFail();

        $this->actingAs($platform)->put('/platform/subscriptions/'.$tenant->subscription->id, [
            'plan_id' => $engineer->id, 'status' => 'active',
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
        ])->assertRedirect();

        $tenant->refresh();
        $this->assertSame('engineer', $tenant->account_type);
        $this->assertNull($tenant->company_type);
        $this->assertSame(1, SeatService::summary($tenant)['total_allowed']);
    }
}
