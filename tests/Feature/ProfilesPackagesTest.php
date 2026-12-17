<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PackageOrder;
use App\Models\Profile;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use Tests\TestCase;

/** Sprint 19: profiles/CV + service packages + UPC as tenant. */
class ProfilesPackagesTest extends TestCase
{
    public function test_upc_tenant_profile_and_packages_seeded(): void
    {
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        $profile = Profile::where('slug', 'upc')->firstOrFail();
        $this->assertSame('company', $profile->type);
        $this->assertSame($tenant->id, $profile->tenant_id);

        $this->get('/profile/upc')->assertOk()->assertSee('UPC', false);
        $this->get('/profile/upc/cv')->assertOk()->assertSee('CV', false);

        $services = Service::count();
        $this->assertGreaterThan(0, $services);
        $this->assertSame($services, ServicePackage::where('tenant_id', $tenant->id)->count());
        $this->get('/packages')->assertOk()->assertSee('باقات خدماتنا', false);
    }

    public function test_engineer_profile_created_and_public(): void
    {
        $this->actingAs($this->staff('admin'));
        $res = $this->api('POST', '/erp/api/profiles', [
            'type' => 'engineer', 'name' => 'Eng. Test Nour', 'slug' => 'eng-test-nour',
            'headline' => 'MEP Engineer', 'bio' => 'خبرة 10 سنوات',
            'skills' => ['AutoCAD', 'Revit'],
            'experience' => [['title' => 'Senior Engineer', 'company' => 'UPC', 'from' => '2020', 'to' => null, 'summary' => 'MEP']],
            'projects' => [['title' => 'Tower A', 'year' => '2024', 'summary' => 'HVAC']],
            'education' => [['degree' => 'BSc Mechanical', 'school' => 'Cairo University', 'year' => '2015']],
        ])->assertCreated()->assertJsonPath('slug', 'eng-test-nour');

        $this->flushSession();
        $this->get('/profile/eng-test-nour')->assertOk()
            ->assertSee('Eng. Test Nour', false)->assertSee('AutoCAD', false)
            ->assertSee('Tower A', false);
        $this->get('/profile/eng-test-nour/cv')->assertOk()->assertSee('BSc Mechanical', false);
        $this->get('/profile/does-not-exist')->assertNotFound();
    }

    public function test_package_order_creates_invoice_and_lead_then_paid(): void
    {
        $package = ServicePackage::where('published', true)->firstOrFail();
        $res = $this->postJson("/packages/{$package->id}/order", [
            'name' => 'Buyer One', 'phone' => '+201000000001',
            'email' => 'buyer1@example.com', 'company' => 'Buyer Co',
        ])->assertCreated();
        $this->assertNotEmpty($res->json('paymentReference'));
        $this->assertNotEmpty($res->json('invoiceNumber'));

        $order = PackageOrder::findOrFail($res->json('orderId'));
        $this->assertSame('pending', $order->status);
        $invoice = Invoice::findOrFail($order->invoice_id);
        $this->assertEqualsWithDelta((float) $order->total, (float) $invoice->total, 0.01);
        $this->assertDatabaseHas('crm_leads', ['email' => 'buyer1@example.com', 'source' => 'service-package']);
        $this->assertDatabaseHas('clients', ['email' => 'buyer1@example.com']);

        $this->actingAs($this->staff('admin'));
        $this->api('POST', "/erp/api/package-orders/{$order->id}/confirm-paid")
            ->assertOk()->assertJsonPath('status', 'paid');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->api('POST', "/erp/api/package-orders/{$order->id}/confirm-paid")->assertStatus(422);
    }

    public function test_staff_creates_package(): void
    {
        $this->actingAs($this->staff('admin'));
        $this->api('POST', '/erp/api/service-packages', [
            'name' => 'Solar Starter', 'nameAr' => 'باقة طاقة شمسية', 'price' => 12000,
            'billingPeriod' => 'one_time', 'features' => ['دراسة', 'تركيب'],
        ])->assertCreated();
        $list = $this->getJson('/packages')->assertOk()->json('data');
        $this->assertTrue(collect($list)->pluck('name')->contains('Solar Starter'));
    }
}
