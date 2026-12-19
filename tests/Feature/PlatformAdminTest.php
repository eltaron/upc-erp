<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Platform Admin UI: gating, tenants, plans, subscriptions, users. */
class PlatformAdminTest extends TestCase
{
    private function platformAdmin(): User
    {
        return User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
    }

    private function provisionAcme(): User
    {
        $code = Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting', 'slug' => 'acme',
            '--admin-email' => 'owner@acme.example',
            '--admin-password' => 'secret-password-1', '--plan' => 'basic',
        ]);
        $this->assertSame(0, $code, Artisan::output());

        return User::withoutTenantScope()->where('email', 'owner@acme.example')->firstOrFail();
    }

    public function test_platform_area_is_gated_to_platform_admins(): void
    {
        $this->get('/platform')->assertRedirect(route('erp.login'));

        // Tenant staff (even tenant admin role) are refused.
        $acmeAdmin = $this->provisionAcme();
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->get('/platform')->assertForbidden();
        $this->actingAs($this->staff('accountant'))->get('/platform/tenants')->assertForbidden();

        // Platform admin reaches every platform page.
        $this->actingAs($this->platformAdmin());
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        $plan = Plan::where('slug', 'basic')->firstOrFail();
        $subscription = $tenant->subscription;
        foreach ([
            '/platform', '/platform/tenants', '/platform/tenants/create',
            "/platform/tenants/{$tenant->id}", "/platform/tenants/{$tenant->id}/edit",
            '/platform/plans', '/platform/plans/create', "/platform/plans/{$plan->id}/edit",
            '/platform/subscriptions', "/platform/subscriptions/{$subscription->id}/edit",
            '/platform/users',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_tenant_crud_and_suspend_enforcement(): void
    {
        $this->actingAs($this->platformAdmin());
        $basic = Plan::where('slug', 'basic')->firstOrFail();

        $this->post('/platform/tenants', [
            'name' => 'Beta Builders', 'slug' => 'beta', 'plan_id' => $basic->id,
            'admin_email' => 'owner@beta.example', 'admin_password' => 'secret-password-2',
        ])->assertRedirect();
        $beta = Tenant::where('slug', 'beta')->firstOrFail();
        $this->assertSame('trial', $beta->subscription->status);
        $betaAdmin = User::withoutTenantScope()->where('email', 'owner@beta.example')->firstOrFail();

        // Validation: duplicate slug rejected.
        $this->post('/platform/tenants', [
            'name' => 'Copy', 'slug' => 'beta', 'plan_id' => $basic->id,
            'admin_email' => 'x@beta.example',
        ])->assertSessionHasErrors('slug');

        // Edit + search/filter.
        $this->put("/platform/tenants/{$beta->id}", [
            'name' => 'Beta Builders LLC', 'slug' => 'beta', 'status' => 'active',
        ])->assertRedirect(route('platform.tenants.show', $beta));
        $this->get('/platform/tenants?q=Beta')->assertOk()->assertSee('Beta Builders LLC');

        // Suspend → tenant staff blocked from ERP, platform admin unaffected.
        $this->post("/platform/tenants/{$beta->id}/suspend")->assertRedirect();
        $this->withHeaders(['X-Tenant-Slug' => 'beta'])->actingAs($betaAdmin)
            ->get('/erp/dashboard')->assertForbidden();
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->platformAdmin())->get('/platform')->assertOk();

        // Activate + extend trial.
        $this->post("/platform/tenants/{$beta->id}/activate")->assertRedirect();
        $before = $beta->fresh()->subscription->trial_ends_at;
        $this->post("/platform/tenants/{$beta->id}/extend-trial", ['days' => 10])->assertRedirect();
        $this->assertTrue($beta->fresh()->subscription->trial_ends_at->gt($before));
        $this->withHeaders(['X-Tenant-Slug' => 'beta'])->actingAs($betaAdmin)
            ->get('/erp/dashboard')->assertOk();
    }

    public function test_plan_crud_and_entitlement_effect(): void
    {
        $this->actingAs($this->platformAdmin());

        $this->post('/platform/plans', [
            'name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 99,
            'currency' => 'sar', 'trial_days' => 7, 'is_active' => 1,
            'modules' => ['dashboard', 'invoices'],
        ])->assertRedirect(route('platform.plans.index'));
        $plan = Plan::where('slug', 'starter')->firstOrFail();
        $this->assertSame('SAR', $plan->currency);
        $this->assertSame(7, $plan->trial_days);
        $this->assertTrue($plan->allowsModule('invoices'));
        $this->assertFalse($plan->allowsModule('payroll'));

        // Invalid module key rejected.
        $this->post('/platform/plans', [
            'name' => 'Bad', 'slug' => 'bad', 'price_monthly' => 1, 'currency' => 'SAR',
            'trial_days' => 1, 'modules' => ['not-a-module'],
        ])->assertSessionHasErrors('modules.0');

        // Edit entitlements, then deactivate without breaking subscriptions.
        $this->put("/platform/plans/{$plan->id}", [
            'name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 129,
            'currency' => 'SAR', 'trial_days' => 7, 'is_active' => 1,
            'modules' => ['dashboard', 'invoices', 'payroll'],
        ])->assertRedirect(route('platform.plans.index'));
        $this->assertTrue($plan->fresh()->allowsModule('payroll'));

        $acmeAdmin = $this->provisionAcme();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();
        $acme->subscription->update(['plan_id' => $plan->id, 'status' => 'active']);
        $this->post("/platform/plans/{$plan->id}/toggle-active")->assertRedirect();
        $this->assertFalse($plan->fresh()->is_active);
        $this->assertSame($plan->id, $acme->fresh()->subscription->plan_id);

        // Entitlement effect through the generic API.
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $this->api('GET', '/erp/api/invoices')->assertOk();
        $this->api('GET', '/erp/api/employees')->assertForbidden();
    }

    public function test_subscription_change_preserves_history(): void
    {
        $this->actingAs($this->platformAdmin());
        $this->provisionAcme();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();
        $old = $acme->subscription;
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        // Plan change → new row, old row cancelled but kept.
        $this->put("/platform/subscriptions/{$old->id}", [
            'plan_id' => $pro->id, 'status' => 'active',
            'current_period_start' => now()->format('Y-m-d'),
            'current_period_end' => now()->addMonth()->format('Y-m-d'),
        ])->assertRedirect(route('platform.subscriptions.index'));
        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertSame('pro', $acme->fresh()->plan()->slug);
        $this->assertSame(2, Subscription::where('tenant_id', $acme->id)->count());

        // Status/date-only edit updates the current row in place.
        $current = $acme->fresh()->subscription;
        $this->put("/platform/subscriptions/{$current->id}", [
            'plan_id' => $pro->id, 'status' => 'past_due',
            'current_period_end' => now()->addDays(5)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertSame('past_due', $current->fresh()->status);
        $this->assertSame(2, Subscription::where('tenant_id', $acme->id)->count());

        $this->get('/platform/subscriptions?status=past_due')->assertOk()->assertSee('Acme Contracting');
    }

    public function test_platform_admin_promotion_and_last_admin_guard(): void
    {
        $admin = $this->platformAdmin();
        $other = $this->staff('accountant');
        $this->actingAs($admin);

        // Last platform admin cannot be demoted.
        $this->post("/platform/users/{$admin->id}/toggle-platform-admin")
            ->assertRedirect()->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isPlatformAdmin());

        // Promote another user, then demotion of the first is allowed.
        $this->post("/platform/users/{$other->id}/toggle-platform-admin")->assertSessionHas('success');
        $this->assertTrue($other->fresh()->isPlatformAdmin());
        $this->post("/platform/users/{$admin->id}/toggle-platform-admin")->assertSessionHas('success');
        $this->assertFalse($admin->fresh()->isPlatformAdmin());

        // Users list is filterable per tenant.
        $this->actingAs($other->fresh());
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        $this->get("/platform/users?tenant_id={$tenant->id}")->assertOk()->assertSee($admin->email);
    }
}
