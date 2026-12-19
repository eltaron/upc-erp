<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\CrmContact;
use App\Models\Document;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Sprint 7 — security hardening + performance budgets. */
class Sprint7SecurityPerfTest extends TestCase
{
    public function test_generic_crud_blocks_privilege_escalation_and_bad_input(): void
    {
        $this->actingAs($this->staff('manager'));
        // tenant spoof on create
        $this->api('POST', '/erp/api/clients', ['name' => 'X', 'tenantId' => 999])->assertStatus(422);
        // snake_case alias spoof
        $this->api('POST', '/erp/api/clients', ['name' => 'X', 'tenant_id' => 999])->assertStatus(422);
        // unknown field
        $this->api('POST', '/erp/api/clients', ['name' => 'X', 'evilField' => 1])->assertStatus(422);

        $this->actingAs($this->staff()); // admin role, not platform admin
        $this->api('POST', '/erp/api/users', [
            'name' => 'Esc', 'email' => 'esc@example.test', 'role' => 'worker',
            'isPlatformAdmin' => true, 'password' => 'Str0ngPassw0rd',
        ])->assertStatus(422);
        // weak password via dedicated flow
        $this->api('POST', '/erp/api/users', [
            'name' => 'Weak', 'email' => 'weak@example.test', 'role' => 'worker', 'password' => 'short',
        ])->assertStatus(422);

        $this->actingAs($this->staff('accountant'));
        // nonexistent FK
        $this->api('POST', '/erp/api/invoices', [
            'number' => 'INV-BAD-FK', 'clientId' => 999999, 'amount' => 10, 'total' => 10, 'status' => 'unpaid',
        ])->assertStatus(422);
        // oversized meta value
        $this->api('POST', '/erp/api/invoices', [
            'number' => 'INV-BIG-META', 'clientId' => $this->client()->id, 'amount' => 10, 'total' => 10,
            'status' => 'unpaid', 'poRef' => str_repeat('a', 70000),
        ])->assertStatus(422);
    }

    public function test_staff_reads_are_field_limited_and_roles_gated(): void
    {
        $this->actingAs($this->staff('worker'));
        $jobs = $this->api('GET', '/erp/api/jobs')->assertOk()->json();
        $this->assertNotEmpty($jobs);
        $this->assertArrayNotHasKey('cost', $jobs[0]);
        $this->assertArrayNotHasKey('value', $jobs[0]);

        $clients = $this->api('GET', '/erp/api/clients')->assertOk()->json();
        $this->assertArrayNotHasKey('vatNumber', $clients[0]);

        $this->api('GET', '/erp/api/roles')->assertForbidden();

        // notifications: only own / own-role rows
        $other = $this->staff('sales');
        AppNotification::create(['user_id' => $other->id, 'icon' => 'fa-solid fa-bell',
            'title' => ['ar' => 'سر', 'en' => 'Secret other'], 'link' => 'dashboard']);
        $notes = $this->api('GET', '/erp/api/notifications')->assertOk()->json();
        $titles = array_map(fn ($n) => is_array($n['title'] ?? null) ? ($n['title']['en'] ?? '') : '', $notes);
        $this->assertNotContains('Secret other', $titles);
    }

    public function test_pagination_cap_and_headers(): void
    {
        $this->actingAs($this->staff());
        $res = $this->api('GET', '/erp/api/crmContacts?per_page=9999&page=1')->assertOk();
        $this->assertSame(500, $res->json('meta.per_page'));
        $this->assertCount(500, $res->json('data'));

        $res = $this->api('GET', '/erp/api/crmContacts')->assertOk();
        $res->assertHeader('X-Collection-Cap', '2000');
        $this->assertLessThanOrEqual(2000, count($res->json()));
    }

    public function test_private_upload_download_is_tenant_scoped(): void
    {
        $admin = $this->staff();
        $tenant = (int) ($admin->tenant_id ?? 1);
        Storage::disk('local')->put("uploads/tenant-$tenant/s7-note.txt", 'hello');
        Storage::disk('local')->put('uploads/tenant-999999/s7-note.txt', 'other');

        $this->actingAs($admin);
        $this->get("/erp/files/uploads/tenant-$tenant/s7-note.txt")->assertOk();
        $this->actingAs($this->staff('manager')); // not platform admin
        $this->get('/erp/files/uploads/tenant-999999/s7-note.txt')->assertForbidden();
        $this->get('/erp/files/../.env')->assertNotFound();
    }

    public function test_portal_shared_documents_need_explicit_shared_all(): void
    {
        $me = $this->client();
        $doc = Document::create(['title' => 'S7 global', 'category' => 'other', 'client_id' => null,
            'shared' => true, 'shared_all' => false, 'tenant_id' => $me->tenant_id]);
        $this->actingAs($me, 'client');
        $ids = array_column($this->api('GET', '/portal/api/documents')->assertOk()->json(), 'id');
        $this->assertNotContains($doc->id, $ids);

        $doc->forceFill(['shared_all' => true])->save();
        $ids = array_column($this->api('GET', '/portal/api/documents')->assertOk()->json(), 'id');
        $this->assertContains($doc->id, $ids);

        $jobs = $this->api('GET', '/portal/api/jobs')->assertOk()->json();
        foreach ($jobs as $job) {
            $this->assertArrayNotHasKey('cost', $job);
        }
    }

    public function test_login_rate_limit_blocks_after_five_failures(): void
    {
        $user = $this->staff('sales');
        $user->forceFill(['password' => Hash::make('Corr3ctHorse9')])->save();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/erp/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }
        $this->post('/erp/login', ['email' => $user->email, 'password' => 'Corr3ctHorse9']);
        $this->assertGuest('web');
    }

    public function test_totp_two_factor_enroll_and_challenge(): void
    {
        $user = $this->staff('manager');
        $user->forceFill(['password' => Hash::make('Corr3ctHorse9')])->save();
        $this->actingAs($user);
        $this->get('/erp/2fa')->assertOk();
        $secret = $user->fresh()->two_factor_secret;
        $this->assertNotEmpty($secret);
        $this->post('/erp/2fa/confirm', ['password' => 'Corr3ctHorse9', 'code' => Totp::code($secret)])
            ->assertRedirect();
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);

        $this->post('/erp/logout');
        $this->post('/erp/login', ['email' => $user->email, 'password' => 'Corr3ctHorse9'])
            ->assertRedirect(route('erp.2fa.challenge'));
        $this->assertGuest('web');
        $this->post('/erp/2fa/challenge', ['code' => Totp::code($secret)])->assertRedirect();
        $this->assertAuthenticatedAs($user->fresh(), 'web');
    }

    public function test_client_password_reset_is_hashed_single_use_and_revokes_sessions(): void
    {
        Mail::fake();
        $client = $this->client();
        $before = (int) ($client->session_version ?? 1);
        $this->post('/portal/forgot-password', ['email' => $client->email])->assertRedirect();
        $row = DB::table('client_password_reset_tokens')->where('email', $client->email)->first();
        $this->assertNotNull($row);

        // plant a known token (hashed at rest) to complete the flow
        DB::table('client_password_reset_tokens')->where('email', $client->email)
            ->update(['token' => Hash::make('known-token-value'), 'created_at' => now()]);
        $this->post('/portal/reset-password', [
            'token' => 'known-token-value', 'email' => $client->email,
            'password' => 'NewPassw0rd9', 'password_confirmation' => 'NewPassw0rd9',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('NewPassw0rd9', $client->fresh()->password));
        $this->assertGreaterThan($before, (int) $client->fresh()->session_version);
        $this->assertDatabaseMissing('client_password_reset_tokens', ['email' => $client->email]);

        // token reuse fails
        $this->post('/portal/reset-password', [
            'token' => 'known-token-value', 'email' => $client->email,
            'password' => 'An0therPass9', 'password_confirmation' => 'An0therPass9',
        ]);
        $this->assertTrue(Hash::check('NewPassw0rd9', $client->fresh()->password));
    }

    public function test_production_seeding_does_not_load_demo_or_crm_data(): void
    {
        $contacts = CrmContact::count();
        $this->app['env'] = 'production';
        try {
            $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertSame($contacts, CrmContact::count());
    }

    public function test_dashboard_and_list_query_budgets(): void
    {
        $this->actingAs($this->staff());
        DB::enableQueryLog();
        $res = $this->api('GET', '/erp/api/dashboard/kpis')->assertOk();
        $kpiQueries = count(DB::getQueryLog());
        DB::flushQueryLog();
        $this->api('GET', '/erp/api/crmContacts?per_page=100&page=1')->assertOk();
        $listQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(40, $kpiQueries, "dashboard KPIs used $kpiQueries queries");
        $this->assertLessThanOrEqual(15, $listQueries, "contacts list used $listQueries queries");
        $this->assertLessThan(20000, strlen($res->getContent()));
    }
}
