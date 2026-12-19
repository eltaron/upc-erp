<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\BillingService;
use App\Saas\DocumentNumbering;
use App\Saas\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Sprint 5: billing, quotas, per-tenant settings/branding, numbering. */
class BillingQuotaSettingsTest extends TestCase
{
    private function provisionAcme(string $plan = 'basic'): User
    {
        $code = Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting', 'slug' => 'acme',
            '--admin-email' => 'owner@acme.example',
            '--admin-password' => 'secret-password-1', '--plan' => $plan,
        ]);
        $this->assertSame(0, $code, Artisan::output());

        return User::withoutTenantScope()->where('email', 'owner@acme.example')->firstOrFail();
    }

    public function test_seeded_demo_billing_and_tenant_settings(): void
    {
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        $this->assertSame(2, BillingInvoice::where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, BillingInvoice::where('tenant_id', $tenant->id)->where('status', 'paid')->count());
        $this->assertSame(1, BillingInvoice::where('tenant_id', $tenant->id)->where('status', 'issued')->count());
        $this->assertGreaterThan(0, \App\Models\TenantSetting::where('tenant_id', $tenant->id)->count());
    }

    public function test_provisioning_generates_draft_trial_invoice(): void
    {
        $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();
        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('199.00', (string) $invoice->amount);
        $this->assertSame('228.85', (string) $invoice->total); // +15% VAT
        $this->assertStringStartsWith('BILL-', $invoice->number);
    }

    public function test_plan_change_generates_full_period_invoice(): void
    {
        $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $this->actingAs($this->staff())
            ->put(route('platform.subscriptions.update', $tenant->subscription), [
                'plan_id' => $pro->id, 'status' => 'active',
                'current_period_start' => now()->toDateString(),
                'current_period_end' => now()->addMonth()->toDateString(),
            ])->assertRedirect();

        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->where('plan_id', $pro->id)->firstOrFail();
        $this->assertSame('issued', $invoice->status);
        $this->assertSame('499.00', (string) $invoice->amount);
    }

    public function test_partial_payment_then_paid_restores_subscription(): void
    {
        $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();
        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $invoice->update(['status' => 'past_due', 'due_date' => now()->subDay()->toDateString()]);
        $tenant->subscription->update(['status' => 'past_due',
            'meta' => ['grace_until' => now()->addDays(3)->toDateTimeString()]]);

        BillingService::recordPayment($invoice, 100, 'bank', 'REF-1', $this->staff());
        $invoice->refresh();
        $this->assertSame('past_due', $invoice->status);
        $this->assertSame(128.85, $invoice->balance());

        $this->actingAs($this->staff())
            ->post(route('platform.billing.mark-paid', $invoice))->assertRedirect();
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame('active', $tenant->fresh()->subscription->status);
        $this->assertSame(2, $invoice->payments()->count());
    }

    public function test_billing_cycle_past_due_and_grace_enforcement(): void
    {
        $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();
        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $invoice->update(['status' => 'issued', 'issued_at' => now()->subDays(10),
            'due_date' => now()->subDays(2)->toDateString()]);
        $tenant->subscription->update(['status' => 'active']);

        $counts = BillingService::runCycle();
        $this->assertGreaterThanOrEqual(1, $counts['past_due']);
        $this->assertSame('past_due', $invoice->fresh()->status);
        $subscription = $tenant->fresh()->subscription;
        $this->assertSame('past_due', $subscription->status);
        $this->assertTrue($subscription->isUsable()); // inside grace window

        $meta = $subscription->meta;
        $meta['grace_until'] = now()->subDay()->toDateTimeString();
        $subscription->update(['meta' => $meta]);
        $this->assertFalse($tenant->fresh()->entitledTo('invoices')); // grace expired
    }

    public function test_webhook_signature_and_idempotency(): void
    {
        config(['saas.billing.webhook_secret' => 'test-secret']);
        $this->provisionAcme();
        $tenant = Tenant::where('slug', 'acme')->firstOrFail();
        $invoice = BillingInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $invoice->update(['status' => 'issued', 'issued_at' => now()]);

        $payload = json_encode(['id' => 'evt_1', 'type' => 'payment.succeeded',
            'invoice_number' => $invoice->number, 'tenant_id' => $tenant->id,
            'amount' => (float) $invoice->total, 'reference' => 'gw-1']);
        $signature = hash_hmac('sha256', $payload, 'test-secret');

        $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_BILLING_SIGNATURE' => 'bad',
        ], $payload)->assertStatus(401);
        $this->assertSame('issued', $invoice->fresh()->status);

        $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_BILLING_SIGNATURE' => $signature,
        ], $payload)->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);

        // Replay: duplicate, no double payment.
        $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_BILLING_SIGNATURE' => $signature,
        ], $payload)->assertOk()->assertJson(['duplicate' => true]);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(1, BillingEvent::where('event_id', 'evt_1')->count());
    }

    public function test_quota_exceeded_for_users_and_projects(): void
    {
        $admin = $this->provisionAcme(); // basic: 5 users
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($admin);
        for ($i = 2; $i <= 5; $i++) {
            $this->api('POST', '/erp/api/users', [
                'name' => "User $i", 'email' => "user$i@acme.example",
                'password' => 'Secret-password-1', 'role' => 'admin', 'status' => 'active',
            ])->assertCreated();
        }
        $this->api('POST', '/erp/api/users', [
            'name' => 'User 6', 'email' => 'user6@acme.example',
            'password' => 'Secret-password-1', 'role' => 'admin', 'status' => 'active',
        ])->assertForbidden()->assertJsonPath('quota.key', 'users');

        // Tighten project limit to 1 and verify enforcement + usage endpoint.
        $plan = Plan::where('slug', 'basic')->firstOrFail();
        $plan->update(['limits' => array_merge($plan->limits, ['projects' => 1])]);
        $this->api('POST', '/erp/api/jobs', ['title' => ['ar' => 'مشروع', 'en' => 'Project One']])->assertCreated();
        $this->api('POST', '/erp/api/jobs', ['title' => ['ar' => 'مشروع ٢', 'en' => 'Project Two']])
            ->assertForbidden()->assertJsonPath('quota.key', 'projects');
        $this->api('GET', '/erp/api/billing/usage')->assertOk()
            ->assertJsonPath('usage.users.usage', 5)
            ->assertJsonPath('usage.projects.limit', 1);
    }

    public function test_tenant_settings_isolation_and_branding_boot(): void
    {
        $acmeAdmin = $this->provisionAcme();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();
        $upc = Tenant::where('slug', 'upc')->firstOrFail();

        app(TenantContext::class)->runAs($acme, fn () => Setting::write('contact', ['phone' => '+20 100 000 0000']));
        app(TenantContext::class)->runAs($acme,
            fn () => $this->assertSame('+20 100 000 0000', Setting::read('contact.phone')));
        app(TenantContext::class)->runAs($upc,
            fn () => $this->assertNotSame('+20 100 000 0000', Setting::read('contact.phone')));

        // Branding update via tenant billing page + boot data
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->post('/erp/billing/branding', [
                'display_name' => 'Acme Egypt', 'primary_color' => '#123456',
                'currency' => 'EGP', 'vat_rate' => 14, 'timezone' => 'Africa/Cairo', 'locale' => 'ar',
            ])->assertRedirect();
        $acme->refresh();
        $this->assertSame('EGP', $acme->currency);
        $this->assertSame('14.00', (string) $acme->vat_rate);

        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->get('/erp/billing')->assertOk()->assertSee('Acme Egypt');
        app(TenantContext::class)->runAs($acme, function () {
            $boot = \App\Support\Boot::erp();
            $this->assertSame('EGP', $boot['tenant']['currency']);
            $this->assertSame('#123456', $boot['tenant']['primaryColor']);
        });

        // Settings read now requires a settings module
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->staff('worker'));
        $this->api('GET', '/erp/api/company')->assertForbidden();
    }

    public function test_numbering_sequences_per_tenant_and_uniqueness(): void
    {
        $acmeAdmin = $this->provisionAcme();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();
        $upc = Tenant::where('slug', 'upc')->firstOrFail();

        // Same document number allowed for two tenants, unique within one.
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $acmeClient = $this->api('POST', '/erp/api/clients', ['name' => 'Acme Client', 'email' => 'c@acme.example'])
            ->assertCreated()->json('id');
        $this->api('POST', '/erp/api/invoices', ['number' => 'INV-SHARED-1', 'amount' => 100, 'status' => 'unpaid', 'clientId' => $acmeClient])->assertCreated();
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->staff());
        $upcClient = \App\Models\Client::withoutTenantScope()->where('tenant_id', $upc->id)->firstOrFail()->id;
        $this->api('POST', '/erp/api/invoices', ['number' => 'INV-SHARED-1', 'amount' => 100, 'status' => 'unpaid', 'clientId' => $upcClient])->assertCreated();

        // Auto-numbering from the tenant sequence when number is empty.
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $created = $this->api('POST', '/erp/api/invoices', ['amount' => 50, 'status' => 'unpaid', 'clientId' => $acmeClient])->assertCreated();
        $this->assertStringStartsWith('INV-', $created->json('number'));

        // Admin can view/set prefix + next number.
        $this->api('PUT', '/erp/api/numbering', ['sequences' => [
            'invoice' => ['prefix' => 'ACME-INV-', 'next_number' => 500, 'padding' => 5],
        ]])->assertOk()->assertJsonPath('invoice.prefix', 'ACME-INV-');
        $this->assertSame('ACME-INV-00500', DocumentNumbering::next($acme, 'invoice'));
        $this->assertNotSame('ACME-INV-00501', DocumentNumbering::next($upc, 'invoice'));
    }

    public function test_billing_isolation_and_pages_render(): void
    {
        $acmeAdmin = $this->provisionAcme();
        // Tenant sees only own billing invoices via API + page
        $rows = $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->api('GET', '/erp/api/billing/invoices')->assertOk()->json();
        $this->assertCount(1, $rows);
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->get('/erp/billing')->assertOk()->assertSee('BILL-');

        // Platform billing pages; tenant staff denied
        $this->actingAs($this->staff())->get('/platform/billing')->assertOk();
        $invoice = BillingInvoice::firstOrFail();
        $this->actingAs($this->staff())->get("/platform/billing/{$invoice->id}")->assertOk();
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->get('/platform/billing')->assertForbidden();

        // Plan gating unaffected: basic still denied payroll
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $this->api('GET', '/erp/api/payroll')->assertForbidden();
    }
}
