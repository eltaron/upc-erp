<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\SignupRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 21 — UPC-SaaS landing, four account packages, signup requests
 * with platform approval provisioning tenant + public profile.
 */
class Sprint21SaasLandingSignupTest extends TestCase
{
    private function platformAdmin(): User
    {
        return User::withoutTenantScope()->where('is_platform_admin', true)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'plan' => 'contracting',
            'name' => 'شركة النور للمقاولات',
            'slug' => 'alnoor-contracting',
            'contact_name' => 'أحمد النور',
            'contact_email' => 'owner@alnoor.example',
            'contact_phone' => '+966500000001',
            'market' => 'SA',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'company_type' => 'general-contracting',
            'specializations' => ['مقاولات عامة', 'أعمال MEP'],
            'role_seats' => ['admin' => 1, 'manager' => 2, 'engineer' => 5, 'accountant' => 1, 'worker' => 20],
        ], $overrides);
    }

    public function test_landing_presents_upc_saas_with_four_packages_and_dual_prices(): void
    {
        $plans = Plan::accountPackages()->get();
        $this->assertSame(['engineer', 'contracting', 'real-estate', 'combined'], $plans->pluck('slug')->all());
        // Legacy tiers keep working for existing tenants/tests.
        $this->assertSame(3, Plan::whereIn('slug', ['basic', 'pro', 'enterprise'])->count());

        $home = $this->get('/')->assertOk()
            ->assertSee('UPC-SaaS')
            ->assertSee('حساب مهندس')->assertSee('شركة مقاولات')
            ->assertSee('شركة عقارات')->assertSee('مقاولات وعقارات معاً')
            ->assertSee('ZATCA')->assertSee('ETA')
            ->assertSee(route('saas.signup'), false);
        foreach (['199 SAR', '1,499 EGP', '499 SAR', '2,999 EGP', '999 SAR', '5,999 EGP'] as $price) {
            $home->assertSee($price);
        }

        $this->get('/saas/packages')->assertOk()->assertSee('حساب مهندس')->assertSee('5,999 EGP');
        // UPC service packages catalog is untouched.
        $this->get('/packages')->assertOk();
    }

    public function test_package_detail_page_and_legacy_plan_not_in_catalog(): void
    {
        $this->get('/saas/packages/engineer')->assertOk()
            ->assertSee('حساب مهندس')->assertSee('199 SAR')->assertSee('1,499 EGP')
            ->assertSee('CV');
        $this->get('/saas/packages/combined')->assertOk()
            ->assertSee('999 SAR')->assertSee('5,999 EGP')->assertSee('كل وحدات المنصة');
        $this->get('/saas/packages/basic')->assertNotFound();
        $this->get('/saas/packages/nope')->assertNotFound();
    }

    public function test_upc_company_site_still_reachable(): void
    {
        foreach (['/company', '/about', '/services', '/projects', '/eng-nour', '/profile/upc'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_signup_creates_pending_request_with_hashed_password_and_notifies_admins(): void
    {
        $this->get('/saas/signup?plan=contracting')->assertOk()->assertSee('إنشاء حساب');

        $this->post('/saas/signup', $this->payload())
            ->assertRedirect(route('saas.signup.success'));

        $request = SignupRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertSame('contracting', $request->account_type);
        $this->assertSame('general-contracting', $request->company_type);
        $this->assertSame(['مقاولات عامة', 'أعمال MEP'], $request->specializations);
        $this->assertSame(5, $request->role_seats['engineer']);
        $this->assertNotSame('SecretPass123', $request->password);
        $this->assertTrue(Hash::check('SecretPass123', $request->password));
        $this->assertDatabaseMissing('tenants', ['slug' => 'alnoor-contracting']);

        $this->assertTrue(AppNotification::where('user_id', $this->platformAdmin()->id)
            ->where('link', '/platform/signup-requests/'.$request->id)->exists());

        $this->get('/saas/signup/success')->assertOk()->assertSee('قيد المراجعة');
    }

    public function test_engineer_signup_needs_no_company_fields(): void
    {
        $this->post('/saas/signup', $this->payload([
            'plan' => 'engineer', 'name' => 'مهندس سارة', 'slug' => 'eng-sara',
            'contact_email' => 'sara@example.com', 'market' => 'EG',
            'company_type' => null, 'specializations' => null, 'role_seats' => null,
        ]))->assertRedirect(route('saas.signup.success'));

        $request = SignupRequest::firstOrFail();
        $this->assertSame('engineer', $request->account_type);
        $this->assertNull($request->company_type);
        $this->assertSame(['admin' => 1], $request->role_seats);
    }

    public function test_duplicate_pending_slug_and_email_are_rejected(): void
    {
        $this->post('/saas/signup', $this->payload())->assertRedirect(route('saas.signup.success'));

        $this->post('/saas/signup', $this->payload(['contact_email' => 'other@example.com']))
            ->assertSessionHasErrors('slug');
        $this->post('/saas/signup', $this->payload(['slug' => 'another-slug']))
            ->assertSessionHasErrors('contact_email');
        $this->post('/saas/signup', $this->payload(['slug' => 'upc', 'contact_email' => 'x@example.com']))
            ->assertSessionHasErrors('slug');
        $this->assertSame(1, SignupRequest::count());
    }

    public function test_signup_validation_password_confirmation_and_company_requirements(): void
    {
        $this->post('/saas/signup', $this->payload(['password_confirmation' => 'different-pass']))
            ->assertSessionHasErrors('password');
        $this->post('/saas/signup', $this->payload(['company_type' => null]))
            ->assertSessionHasErrors('company_type');
        $this->post('/saas/signup', $this->payload(['role_seats' => ['engineer' => 3]]))
            ->assertSessionHasErrors('role_seats');
        $this->post('/saas/signup', $this->payload(['plan' => 'basic']))
            ->assertSessionHasErrors('plan');
        $this->assertSame(0, SignupRequest::count());
    }

    public function test_non_platform_admin_cannot_access_signup_requests(): void
    {
        $this->post('/saas/signup', $this->payload())->assertRedirect();
        $request = SignupRequest::firstOrFail();

        $this->get('/platform/signup-requests')->assertRedirect(route('erp.login'));

        // Tenant staff is not a platform admin (seeded tenant admin is one).
        $staff = $this->staff('manager');
        $this->assertFalse((bool) $staff->is_platform_admin);
        $this->actingAs($staff);
        $this->get('/platform/signup-requests')->assertForbidden();
        $this->get('/platform/signup-requests/'.$request->id)->assertForbidden();
        $this->post('/platform/signup-requests/'.$request->id.'/approve')->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_approve_provisions_tenant_subscription_admin_login_and_profile(): void
    {
        $this->post('/saas/signup', $this->payload(['market' => 'EG']))->assertRedirect();
        $request = SignupRequest::firstOrFail();

        $this->actingAs($this->platformAdmin());
        $this->get('/platform/signup-requests')->assertOk()->assertSee('شركة النور للمقاولات');
        $this->get('/platform/signup-requests/'.$request->id)->assertOk()->assertSee('alnoor-contracting');

        $this->post('/platform/signup-requests/'.$request->id.'/approve')
            ->assertRedirect(route('platform.signup-requests.show', $request));

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertNotNull($request->tenant_id);
        $this->assertNotNull($request->reviewed_at);

        $tenant = Tenant::findOrFail($request->tenant_id);
        $this->assertSame('alnoor-contracting', $tenant->slug);
        $this->assertSame('contracting', $tenant->account_type);
        $this->assertSame('general-contracting', $tenant->company_type);
        $this->assertSame(['مقاولات عامة', 'أعمال MEP'], $tenant->specializations);
        $this->assertSame(20, $tenant->role_seats['worker']);
        $this->assertSame('EG', $tenant->market);
        $this->assertSame('EGP', $tenant->currency);

        $subscription = $tenant->subscription;
        $this->assertNotNull($subscription);
        $this->assertSame('contracting', $subscription->plan->slug);
        $this->assertSame('trial', $subscription->status);

        $profile = Profile::withoutTenantScope()->where('slug', 'alnoor-contracting')->firstOrFail();
        $this->assertSame('company', $profile->type);
        $this->assertTrue((bool) $profile->published);
        $this->assertSame($tenant->id, $profile->tenant_id);
        $this->get('/profile/alnoor-contracting')->assertOk()->assertSee('شركة النور للمقاولات');

        // The admin signs in on the main domain with the signup password.
        $this->post('/erp/logout');
        $this->post('/erp/login', ['email' => 'owner@alnoor.example', 'password' => 'SecretPass123'])
            ->assertRedirect(route('erp.dashboard'));
        $this->assertAuthenticated('web');
        $this->get('/erp/dashboard')->assertOk();
    }

    public function test_double_approve_is_blocked(): void
    {
        $this->post('/saas/signup', $this->payload())->assertRedirect();
        $request = SignupRequest::firstOrFail();

        $this->actingAs($this->platformAdmin());
        $this->post('/platform/signup-requests/'.$request->id.'/approve')->assertSessionHas('success');
        $tenantCount = Tenant::count();

        $this->post('/platform/signup-requests/'.$request->id.'/approve')->assertSessionHas('error');
        $this->assertSame($tenantCount, Tenant::count());
        $this->assertSame(1, Tenant::where('slug', 'alnoor-contracting')->count());
        $this->assertSame(1, Profile::withoutTenantScope()->where('slug', 'alnoor-contracting')->count());
    }

    public function test_reject_sets_status_and_reason_and_blocks_approve(): void
    {
        $this->post('/saas/signup', $this->payload())->assertRedirect();
        $request = SignupRequest::firstOrFail();

        $this->actingAs($this->platformAdmin());
        $this->post('/platform/signup-requests/'.$request->id.'/reject', [])
            ->assertSessionHasErrors('rejection_reason');

        $this->post('/platform/signup-requests/'.$request->id.'/reject', [
            'rejection_reason' => 'بيانات غير مكتملة',
        ])->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('بيانات غير مكتملة', $request->rejection_reason);
        $this->assertNull($request->tenant_id);
        $this->assertDatabaseMissing('tenants', ['slug' => 'alnoor-contracting']);

        $this->post('/platform/signup-requests/'.$request->id.'/approve')->assertSessionHas('error');
        $this->assertDatabaseMissing('tenants', ['slug' => 'alnoor-contracting']);
    }
}
