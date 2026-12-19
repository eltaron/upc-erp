<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\EngNourSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 25 — UPC complete account (combined, all source data present)
 * + Eng. Nour complete engineer account (faithful to /eng-nour data),
 * themed public pages, demo login, idempotent re-seed.
 */
class Sprint25FullAccountsTest extends \Tests\TestCase
{
    private function source(string $file): array
    {
        return json_decode(file_get_contents(database_path("data/{$file}.json")), true);
    }

    /** Row count for a table scoped to a tenant when the column exists. */
    private function countFor(string $table, int $tenantId): int
    {
        $q = DB::table($table);
        if (Schema::hasColumn($table, 'tenant_id')) {
            $q->where('tenant_id', $tenantId);
        }

        return $q->count();
    }

    public function test_upc_is_complete_combined_account_with_all_source_data(): void
    {
        $upc = Tenant::where('slug', 'upc')->firstOrFail();
        // UPC runs contracting AND real-estate modules/data, so the
        // honest account type is combined (contracting-only would cut
        // off units/booking/maintenance its data uses).
        $this->assertSame('combined', $upc->account_type);
        $this->assertSame('combined', $upc->plan()?->slug);
        $this->assertSame('general-contracting', $upc->company_type);
        $this->assertNotEmpty($upc->specializations);
        $this->assertSame('upc', $upc->theme);
        $this->assertTrue($upc->isSitePublished());
        $this->assertTrue($upc->entitledTo('real-estate'));
        $this->assertTrue($upc->entitledTo('contracting'));

        $site = $this->source('site');
        $erp = $this->source('erp');
        $crm = $this->source('crm');

        // Source file → seeded DB, nothing missing.
        $expected = [
            'services' => count($site['services']),
            'categories' => count($site['categories']),
            'portfolio_projects' => count($site['projects']),
            'portfolio_images' => collect($site['projects'])->sum(fn ($p) => count($p['images'] ?? [])),
            'partners' => count($site['partners']),
            'certificates' => count($site['certificates']),
            'equipment' => count($site['equipment']),
            'track_records' => count($site['records']),
            'crm_companies' => count($crm['crmCompanies']),
            'crm_contacts' => count($crm['crmContacts']),
            'crm_leads' => count($crm['crmLeads']),
            'clients' => count($erp['clients']),
            'projects' => count($erp['jobs']),
            'employees' => null, // erp 14 + workforce demo additions
            'users' => count($erp['users']),
            'roles' => count($erp['roles']),
            'service_packages' => count($site['services']),
        ];
        foreach ($expected as $table => $count) {
            if ($count === null) {
                $this->assertGreaterThanOrEqual(count($erp['employees']), $this->countFor($table, $upc->id), $table);
            } else {
                $this->assertSame($count, $this->countFor($table, $upc->id), "{$table} source vs DB");
            }
        }

        // Settings groups carry values/whyUs/timeline/solar/gallery.
        $gallery = json_decode(DB::table('settings')->where('key', 'gallery')->value('value'), true);
        $this->assertCount(count($site['gallery']), $gallery);

        // UPC public profile complete: every project + certificate.
        $profile = Profile::withoutTenantScope()->where('slug', 'upc')->firstOrFail();
        $this->assertSame($upc->id, $profile->tenant_id);
        $this->assertSame('company', $profile->type);
        $this->assertSame('upc', $profile->theme);
        $this->assertTrue((bool) $profile->published);
        $this->assertCount(count($site['projects']), $profile->projects);
        $this->assertCount(count($site['certificates']), $profile->certifications);
        $this->assertSame($site['settings']['email'], $profile->email);
        $this->assertSame($site['settings']['phone'], $profile->phone);
    }

    public function test_eng_nour_engineer_account_complete_from_existing_data(): void
    {
        $tenant = Tenant::where('slug', 'eng-nour')->firstOrFail();
        $this->assertSame('engineer', $tenant->account_type);
        $this->assertSame('engineer', $tenant->plan()?->slug);
        $this->assertSame('eng-nour', $tenant->theme);
        $this->assertTrue($tenant->isSitePublished());
        $this->assertSame(['admin' => 1], $tenant->role_seats);

        $user = User::withoutTenantScope()->where('email', EngNourSeeder::EMAIL)->firstOrFail();
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame('admin', $user->role?->slug);
        $this->assertFalse((bool) $user->is_platform_admin);
        // Engineer package = exactly one user.
        $this->assertSame(1, User::withoutTenantScope()->where('tenant_id', $tenant->id)->count());

        $profile = Profile::withoutTenantScope()->where('slug', 'eng-nour')->firstOrFail();
        $this->assertSame('engineer', $profile->type);
        $this->assertSame('eng-nour', $profile->theme);
        $this->assertTrue((bool) $profile->published);
        $this->assertSame($user->id, $profile->user_id);
        $this->assertStringContainsString('نور الدين غانم يوسف', $profile->name);
        $this->assertSame('+966 55 126 1510', $profile->phone);
        $this->assertSame('/assets/img/nour/portrait.jpg', $profile->photo);
        $this->assertCount(6, $profile->experience);          // 2007 → GM today
        $this->assertCount(3, $profile->education);           // BSc, diploma, MSc
        $this->assertGreaterThanOrEqual(30, count($profile->certifications)); // PMP/RMP/SCE/courses/certs
        // 19 earlier projects + every UPC portfolio project under his GM role
        $upcProjects = $this->countFor('portfolio_projects', Tenant::where('slug', 'upc')->value('id'));
        $this->assertCount(19 + $upcProjects, $profile->projects);
        $this->assertSame('https://wa.me/966551261510', $profile->socials['whatsapp']);
        $this->assertSame('157117', $profile->meta['memberships'][0]['number']);
    }

    public function test_eng_nour_demo_login_and_site_panel(): void
    {
        $this->post('/erp/login', ['email' => EngNourSeeder::EMAIL, 'password' => EngNourSeeder::DEMO_PASSWORD])
            ->assertRedirect(route('erp.dashboard'));
        $this->assertAuthenticated('web');
        $this->get('/erp/dashboard')->assertOk();
        $this->get('/erp/site-panel')->assertOk();
        // Engineer account admin is NOT a platform admin.
        $this->get('/platform')->assertForbidden();
    }

    public function test_all_public_pages_return_200_with_themes(): void
    {
        foreach (['/', '/saas/packages', '/saas/packages/engineer', '/saas/packages/contracting',
            '/saas/packages/real-estate', '/saas/packages/combined', '/saas/signup',
            '/company', '/eng-nour', '/erp/login', '/portal/login'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/site/upc')->assertOk()->assertSee('theme-upc', false);
        $this->get('/profile/upc')->assertOk()->assertSee('theme-upc', false);
        $this->get('/site/eng-nour')->assertOk()->assertSee('theme-eng-nour', false)
            ->assertSee('نور الدين غانم يوسف');
        $this->get('/profile/eng-nour')->assertOk()->assertSee('theme-eng-nour', false)
            ->assertSee('PMP');
        $this->get('/profile/eng-nour/cv')->assertOk()->assertSee('نور الدين غانم يوسف')
            ->assertSee('جامعة القاهرة');
    }

    public function test_reseed_is_idempotent_no_duplicates(): void
    {
        $tables = ['tenants', 'profiles', 'users', 'roles', 'subscriptions', 'services',
            'portfolio_projects', 'portfolio_images', 'partners', 'certificates',
            'equipment', 'crm_companies', 'crm_contacts', 'crm_leads', 'clients',
            'projects', 'expenses', 'documents', 'tasks', 'deals', 'meetings',
            'daily_reports', 'leave_requests', 'timesheets', 'attendances',
            'service_packages', 'app_notifications'];
        $before = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

        $this->seed(); // full DatabaseSeeder again

        foreach ($before as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), "{$table} duplicated on re-seed");
        }
        $this->assertSame(1, Tenant::where('slug', 'eng-nour')->count());
        $this->assertSame(1, Profile::withoutTenantScope()->where('slug', 'eng-nour')->count());
    }
}
