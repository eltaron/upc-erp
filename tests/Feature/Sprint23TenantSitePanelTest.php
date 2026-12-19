<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\ProvisionTenantService;
use Tests\TestCase;

/**
 * Sprint 23 — tenant control panel + themed public pages for every
 * account: theme picker, appearance/contact/socials, services &
 * packages CRUD (tenant-scoped, entitlement-gated), /site/{slug},
 * suspended/unpublished 404, provisioning creates themed pages.
 */
class Sprint23TenantSitePanelTest extends TestCase
{
    /** Provision a tenant on an account package; returns [Tenant, admin]. */
    private function makeTenant(string $planSlug): array
    {
        $plan = Plan::where('slug', $planSlug)->firstOrFail();
        $slug = $planSlug.'-co-'.uniqid();
        $result = app(ProvisionTenantService::class)->provision(
            ucfirst($planSlug).' Co', $slug, $plan,
            "owner@{$slug}.example", 'Owner', 'Secret-password-1', 'SA', null,
            [
                'account_type' => $plan->account_type,
                'company_type' => $plan->account_type === 'engineer' ? null : 'general-contracting',
                'specializations' => ['مقاولات عامة'],
                'role_seats' => $plan->account_type === 'engineer'
                    ? ['admin' => 1]
                    : ['admin' => 1, 'manager' => 1, 'engineer' => 2],
            ],
        );

        return [$result['tenant'], $result['admin']];
    }

    private function asTenant(Tenant $tenant, User $user): static
    {
        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])->actingAs($user);

        return $this;
    }

    public function test_provisioning_creates_themed_public_pages_with_defaults(): void
    {
        [$company] = $this->makeTenant('contracting');
        $this->assertSame('upc', $company->theme);
        $profile = Profile::withoutTenantScope()->where('slug', $company->slug)->firstOrFail();
        $this->assertSame('upc', $profile->theme);
        $this->assertTrue((bool) $profile->published);
        $this->get('/site/'.$company->slug)->assertOk()
            ->assertSee('theme-upc', false)->assertSee($company->name);
        $this->get('/profile/'.$company->slug)->assertOk()->assertSee('theme-upc', false);

        [$engineer] = $this->makeTenant('engineer');
        $this->assertSame('eng-nour', $engineer->theme);
        $this->assertSame('eng-nour',
            Profile::withoutTenantScope()->where('slug', $engineer->slug)->value('theme'));
        $this->get('/site/'.$engineer->slug)->assertOk()
            ->assertSee('theme-eng-nour', false)
            ->assertSee('/profile/'.$engineer->slug.'/cv', false); // CV prominent
        $this->get('/profile/'.$engineer->slug)->assertOk()
            ->assertSee('theme-eng-nour', false);
    }

    public function test_upc_site_and_legacy_company_page_both_work(): void
    {
        $this->get('/site/upc')->assertOk()->assertSee('theme-upc', false);
        $this->get('/company')->assertOk();
        $this->get('/eng-nour')->assertOk();
        $this->get('/profile/upc')->assertOk()->assertSee('theme-upc', false);
    }

    public function test_theme_picker_and_appearance_reflect_immediately(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);

        $this->get('/erp/site-panel')->assertOk()
            ->assertSee('/site/'.$tenant->slug, false)      // copyable public URL
            ->assertSee('theme-card', false);               // theme picker

        $this->postJson('/erp/site-panel', [
            'theme' => 'modern', 'primary_color' => '#123456',
            'display_name' => 'شركة النور الحديثة', 'headline' => 'نبني المستقبل',
            'bio' => 'نبذة الشركة', 'email' => 'hi@example.com', 'phone' => '+966500000000',
            'location' => 'الخبر', 'site_published' => true,
            'socials' => ['linkedin' => 'https://linkedin.com/company/example'],
        ])->assertOk()->assertJsonPath('theme', 'modern');

        $this->assertSame('modern', $tenant->fresh()->theme);
        $this->get('/site/'.$tenant->slug)->assertOk()
            ->assertSee('theme-modern', false)
            ->assertSee('--site-primary:#123456', false)
            ->assertSee('شركة النور الحديثة')->assertSee('نبني المستقبل')
            ->assertSee('https://linkedin.com/company/example', false);
        $this->get('/profile/'.$tenant->slug)->assertOk()
            ->assertSee('theme-modern', false)->assertSee('نبني المستقبل');

        // Invalid theme / colour / social URL are rejected.
        $this->postJson('/erp/site-panel', ['theme' => 'neon'])->assertUnprocessable();
        $this->postJson('/erp/site-panel', [
            'theme' => 'upc', 'primary_color' => 'red;}</style><script>',
        ])->assertUnprocessable();
    }

    public function test_staff_denied_and_cross_tenant_impossible(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        [$other, $otherAdmin] = $this->makeTenant('contracting');

        $role = Role::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->where('slug', 'engineer')->firstOrFail();
        $staff = User::withoutTenantScope()->create([
            'tenant_id' => $tenant->id, 'name' => 'Staff',
            'email' => 'staff@'.$tenant->slug.'.example',
            'password' => 'Secret-password-1', 'status' => 'active', 'role_id' => $role->id,
        ]);

        $this->asTenant($tenant, $staff);
        $this->get('/erp/site-panel')->assertForbidden();
        $this->postJson('/erp/site-panel', ['theme' => 'modern'])->assertForbidden();
        $this->postJson('/erp/site-panel/services', ['title' => 'X'])->assertForbidden();

        // Admin of A pointing at tenant B is refused; B stays untouched.
        $this->asTenant($other, $admin);
        $this->get('/erp/site-panel')->assertForbidden();
        $this->postJson('/erp/site-panel', ['theme' => 'modern', 'display_name' => 'Hacked'])
            ->assertForbidden();
        $this->assertSame('upc', $other->fresh()->theme);
        $this->assertNotSame('Hacked', $other->fresh()->display_name);

        // And B's own admin still works.
        $this->asTenant($other, $otherAdmin);
        $this->get('/erp/site-panel')->assertOk();
    }

    public function test_services_and_packages_crud_tenant_scoped(): void
    {
        [$tenant, $admin] = $this->makeTenant('contracting');
        [$other, $otherAdmin] = $this->makeTenant('contracting');
        $this->asTenant($tenant, $admin);

        $created = $this->postJson('/erp/site-panel/services', [
            'title' => 'مقاولات عامة', 'text' => 'تنفيذ متكامل',
            'price' => 50000, 'published' => true,
        ])->assertCreated();
        $serviceId = $created->json('id');
        $this->assertDatabaseHas('services', ['id' => $serviceId, 'tenant_id' => $tenant->id]);
        $package = ServicePackage::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->where('service_id', $serviceId)->firstOrFail();
        $this->assertSame('50000.00', (string) $package->price);

        $this->get('/site/'.$tenant->slug)->assertOk()
            ->assertSee('مقاولات عامة')->assertSee('50,000.00');

        // Edit + unpublish: disappears from the public site at once.
        $this->putJson('/erp/site-panel/services/'.$serviceId, [
            'title' => 'مقاولات عامة', 'published' => false,
        ])->assertOk()->assertJsonPath('published', false);
        $this->get('/site/'.$tenant->slug)->assertOk()->assertDontSee('تنفيذ متكامل');

        // Package price edit + publish toggle.
        $this->putJson('/erp/site-panel/packages/'.$package->id, [
            'name' => $package->name, 'price' => 45000, 'published' => true,
        ])->assertOk()->assertJsonPath('price', 45000);
        $this->get('/site/'.$tenant->slug)->assertSee('45,000.00');

        // Other tenant cannot touch these records (404, untouched).
        $this->asTenant($other, $otherAdmin);
        $this->putJson('/erp/site-panel/services/'.$serviceId, ['title' => 'Stolen'])
            ->assertNotFound();
        $this->deleteJson('/erp/site-panel/packages/'.$package->id)->assertNotFound();
        $this->assertSame('مقاولات عامة',
            Service::withoutTenantScope()->find($serviceId)->getTranslation('title', 'ar', false));
        $this->get('/site/'.$other->slug)->assertOk()->assertDontSee('45,000.00');

        // Delete own package works.
        $this->asTenant($tenant, $admin);
        $this->deleteJson('/erp/site-panel/packages/'.$package->id)->assertOk();
        $this->assertDatabaseMissing('service_packages', ['id' => $package->id]);
    }

    public function test_services_require_service_packages_entitlement(): void
    {
        [$engineer, $admin] = $this->makeTenant('engineer'); // no service-packages module
        $this->asTenant($engineer, $admin);

        $this->get('/erp/site-panel')->assertOk(); // appearance/profile still manageable
        $this->postJson('/erp/site-panel/services', ['title' => 'استشارات'])->assertForbidden();
        $this->postJson('/erp/site-panel/packages', ['name' => 'P', 'price' => 100])
            ->assertForbidden();
        // Theme change still allowed for the engineer.
        $this->postJson('/erp/site-panel', ['theme' => 'modern', 'site_published' => true])
            ->assertOk();
        $this->get('/site/'.$engineer->slug)->assertSee('theme-modern', false);
    }

    public function test_suspended_or_unpublished_tenant_public_pages_404(): void
    {
        [$tenant, $admin] = $this->makeTenant('real-estate');
        $this->get('/site/'.$tenant->slug)->assertOk();

        $this->asTenant($tenant, $admin);
        $this->postJson('/erp/site-panel', ['theme' => 'upc', 'site_published' => false])
            ->assertOk();
        $this->get('/site/'.$tenant->slug)->assertNotFound();
        $this->get('/profile/'.$tenant->slug)->assertNotFound();

        $tenant->refresh()->forceFill(['site_published' => true, 'status' => 'suspended'])->save();
        $this->get('/site/'.$tenant->slug)->assertNotFound();
        $this->get('/profile/'.$tenant->slug)->assertNotFound();
        $this->get('/profile/'.$tenant->slug.'/cv')->assertNotFound();

        $tenant->forceFill(['status' => 'active'])->save();
        $this->get('/site/'.$tenant->slug)->assertOk();
    }
}
