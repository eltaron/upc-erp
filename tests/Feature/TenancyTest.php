<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** SaaS foundation: tenant isolation, provisioning, plan gating, pagination. */
class TenancyTest extends TestCase
{
    private function provisionAcme(): User
    {
        $code = Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting',
            'slug' => 'acme',
            '--admin-email' => 'owner@acme.example',
            '--admin-password' => 'secret-password-1',
            '--plan' => 'basic',
        ]);
        $this->assertSame(0, $code, Artisan::output());

        return User::withoutTenantScope()->where('email', 'owner@acme.example')->firstOrFail();
    }

    private function invoicePayload(string $number): array
    {
        return [
            'number' => $number, 'amount' => 1000, 'vat' => 150, 'total' => 1150, 'paid' => 0,
            'issueDate' => '2026-10-01', 'dueDate' => '2026-11-01', 'status' => 'unpaid',
        ];
    }

    public function test_seeded_data_belongs_to_tenant_one_with_plans(): void
    {
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        // Sprint 25: UPC is a complete "combined" account (contracting +
        // real estate), same tier as the legacy enterprise plan.
        $this->assertSame('combined', $tenant->plan()?->slug);
        $this->assertSame('combined', $tenant->account_type);
        // 3 legacy tiers (basic/pro/enterprise) + 4 Sprint 21 account packages
        $this->assertSame(7, Plan::count());
        $this->assertSame(4, Plan::accountPackages()->count());
        $this->assertTrue($this->staff()->isPlatformAdmin());
        $this->assertDatabaseMissing('invoices', ['tenant_id' => null]);
        $this->assertDatabaseMissing('users', ['tenant_id' => null]);
    }

    public function test_provisioning_creates_tenant_roles_admin_and_trial(): void
    {
        $admin = $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();

        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertFalse($admin->isPlatformAdmin());
        $this->assertSame('admin', $admin->role->slug);
        $this->assertSame($tenant->id, $admin->role->tenant_id);
        $this->assertSame('trial', $tenant->subscription->status);
        $this->assertSame('basic', $tenant->plan()->slug);
        // Role templates were copied per-tenant (same slugs, own rows)
        $this->assertGreaterThan(1, \App\Models\Role::withoutTenantScope()->where('slug', 'admin')->count());
    }

    public function test_tenant_isolation_on_generic_api(): void
    {
        $acmeAdmin = $this->provisionAcme();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();

        // Tenant B creates its own client, then an invoice for it —
        // both stamped with tenant B automatically
        $client = $this->withHeaders(['X-Tenant-Slug' => 'acme'])
            ->actingAs($acmeAdmin)
            ->api('POST', '/erp/api/clients', ['name' => 'Acme Client', 'email' => 'client@acme.example'])
            ->assertCreated();
        $this->assertSame($acme->id, \App\Models\Client::withoutTenantScope()->find($client->json('id'))->tenant_id);

        $created = $this->withHeaders(['X-Tenant-Slug' => 'acme'])
            ->actingAs($acmeAdmin)
            ->api('POST', '/erp/api/invoices', $this->invoicePayload('INV-ACME-1') + ['clientId' => $client->json('id')])
            ->assertCreated();
        $acmeInvoiceId = $created->json('id');
        $this->assertSame($acme->id, Invoice::withoutTenantScope()->find($acmeInvoiceId)->tenant_id);

        // Tenant A cannot see, update or delete tenant B's invoice
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->staff());
        $numbers = collect($this->api('GET', '/erp/api/invoices')->assertOk()->json())->pluck('number');
        $this->assertNotContains('INV-ACME-1', $numbers);
        $this->api('PUT', "/erp/api/invoices/$acmeInvoiceId", ['paid' => 1150])->assertNotFound();
        $this->api('DELETE', "/erp/api/invoices/$acmeInvoiceId")->assertNotFound();
        $this->assertDatabaseHas('invoices', ['id' => $acmeInvoiceId, 'paid' => 0]);

        // Tenant B cannot see tenant A's seeded invoices either
        $acmeNumbers = collect($this->withHeaders(['X-Tenant-Slug' => 'acme'])
            ->actingAs($acmeAdmin)
            ->api('GET', '/erp/api/invoices')->assertOk()->json())->pluck('number');
        $this->assertSame(['INV-ACME-1'], $acmeNumbers->all());
    }

    public function test_tenant_user_refused_under_another_tenant(): void
    {
        $this->provisionAcme();
        // Non-platform staff of tenant #1 under tenant B's address → 403
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])
            ->actingAs($this->staff('accountant'))
            ->api('GET', '/erp/api/invoices')
            ->assertForbidden();
    }

    public function test_plan_entitlement_gates_modules(): void
    {
        $acmeAdmin = $this->provisionAcme(); // basic plan: no payroll/HR

        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $this->api('GET', '/erp/api/invoices')->assertOk();          // included
        $this->api('GET', '/erp/api/payroll')->assertForbidden();    // not in basic
        $this->api('POST', '/erp/api/payroll', ['month' => '2026-10'])->assertForbidden();
    }

    public function test_pagination_is_opt_in_and_backward_compatible(): void
    {
        $this->actingAs($this->staff());

        // Legacy shape: plain array
        $legacy = $this->api('GET', '/erp/api/crmContacts')->assertOk()->json();
        $this->assertIsArray($legacy);
        $this->assertArrayHasKey(0, $legacy);

        // Opt-in paginated shape
        $paged = $this->api('GET', '/erp/api/crmContacts?per_page=10&page=2')->assertOk()->json();
        $this->assertCount(10, $paged['data']);
        $this->assertSame(2, $paged['meta']['current_page']);
        $this->assertSame(10, $paged['meta']['per_page']);
        $this->assertGreaterThan(1000, $paged['meta']['total']);
    }
}
