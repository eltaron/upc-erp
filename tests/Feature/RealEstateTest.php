<?php

namespace Tests\Feature;

use App\Models\Broker;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Development;
use App\Models\InstallmentPayment;
use App\Models\Lease;
use App\Models\Plan;
use App\Models\Reservation;
use App\Models\SaleContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Sprint 4: real-estate vertical — units, reservations, sales, installments, brokers, leases. */
class RealEstateTest extends TestCase
{
    private function makeUnit(string $code, float $price = 500000, string $status = 'available'): Unit
    {
        $dev = Development::orderBy('id')->firstOrFail();

        return Unit::create([
            'development_id' => $dev->id, 'code' => $code, 'type' => 'apartment',
            'area_sqm' => 120, 'rooms' => 3, 'bathrooms' => 2,
            'price' => $price, 'currency' => 'SAR', 'status' => $status,
        ]);
    }

    public function test_seeded_demo_real_estate_data(): void
    {
        $this->actingAs($this->staff());
        $units = collect($this->api('GET', '/erp/api/units')->assertOk()->json());
        $this->assertGreaterThanOrEqual(8, $units->count());
        $this->assertSame('sold', $units->firstWhere('code', 'A-101')['status']);
        $this->assertSame('reserved', $units->firstWhere('code', 'A-102')['status']);
        $this->assertSame('rented', $units->firstWhere('code', 'O-301')['status']);

        $sale = SaleContract::where('number', 'SALE-DEMO-1')->firstOrFail();
        $st = $sale->statement();
        $this->assertSame(850000.0, $st['totalPrice']);
        $this->assertSame(680000.0, $st['installmentsTotal']);
        $this->assertSame(2, collect($st['schedule'])->where('status', 'paid')->count());
        $this->assertGreaterThan(0, $st['overdueTotal']);
        // Broker commission auto-created at 2.5% of 850k
        $this->assertSame('21250.00', (string) Commission::where('sale_contract_id', $sale->id)->value('amount'));
    }

    public function test_unit_status_transitions_enforced(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-TRANS-1');

        // available → blocked → available is legal; blocked → sold is not
        $this->api('PUT', "/erp/api/units/$unit->id", ['status' => 'blocked'])->assertOk();
        $this->api('PUT', "/erp/api/units/$unit->id", ['status' => 'sold'])->assertUnprocessable();
        $this->api('PUT', "/erp/api/units/$unit->id", ['status' => 'available'])->assertOk();

        // Duplicate code in same tenant rejected
        $this->api('POST', '/erp/api/units', ['code' => 'T-TRANS-1', 'type' => 'villa', 'price' => 1])
            ->assertUnprocessable();
        // Invalid type rejected
        $this->api('POST', '/erp/api/units', ['code' => 'T-BAD', 'type' => 'castle', 'price' => 1])
            ->assertUnprocessable();
    }

    public function test_reservation_holds_releases_and_expires_unit(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-RES-1');
        $client = Client::orderBy('id')->firstOrFail();

        $res = $this->api('POST', '/erp/api/reservations', [
            'number' => 'RES-T1', 'unitId' => $unit->id, 'clientId' => $client->id,
            'fee' => 5000, 'status' => 'active',
            'reservedAt' => now()->toDateString(), 'expiresAt' => now()->addDays(7)->toDateString(),
        ])->assertCreated();
        $this->assertSame('reserved', $unit->fresh()->status);

        // Second active reservation on the same unit is refused
        $this->api('POST', '/erp/api/reservations', [
            'unitId' => $unit->id, 'clientId' => $client->id, 'status' => 'active',
        ])->assertUnprocessable();

        // Cancel releases the unit
        $this->api('PUT', '/erp/api/reservations/'.$res->json('id'), ['status' => 'cancelled'])->assertOk();
        $this->assertSame('available', $unit->fresh()->status);

        // Expired reservations release via the expire-due endpoint
        $res2 = Reservation::create([
            'number' => 'RES-T2', 'unit_id' => $unit->id, 'client_id' => $client->id,
            'status' => 'active', 'reserved_at' => now()->subDays(20)->toDateString(),
            'expires_at' => now()->subDay()->toDateString(),
        ]);
        $this->assertSame('reserved', $unit->fresh()->status);
        $this->api('POST', '/erp/api/real-estate/reservations/expire-due')->assertOk()
            ->assertJsonPath('expired', 1);
        $this->assertSame('expired', $res2->fresh()->status);
        $this->assertSame('available', $unit->fresh()->status);
    }

    public function test_convert_reservation_creates_sale_schedule_and_commission(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-CONV-1', 600000);
        $client = Client::orderBy('id')->firstOrFail();
        $broker = Broker::create(['name' => 'Conv Broker', 'commission_type' => 'percent', 'commission_percent' => 2]);
        $res = Reservation::create([
            'number' => 'RES-CONV', 'unit_id' => $unit->id, 'client_id' => $client->id,
            'broker_id' => $broker->id, 'fee' => 10000, 'status' => 'active',
            'expires_at' => now()->addDays(7)->toDateString(),
        ]);

        $sale = $this->api('POST', "/erp/api/real-estate/reservations/$res->id/convert", [
            'downPayment' => 120000, 'installmentsCount' => 12, 'installmentFrequency' => 'monthly',
            'firstDueDate' => now()->addMonth()->toDateString(),
        ])->assertCreated();

        $this->assertEquals(600000, $sale->json('totalPrice'));
        $this->assertEquals(480000, $sale->json('remaining'));
        $this->assertSame('sold', $unit->fresh()->status);
        $this->assertSame('converted', $res->fresh()->status);
        $this->assertSame($sale->json('id'), $res->fresh()->sale_contract_id);

        $contract = SaleContract::findOrFail($sale->json('id'));
        $this->assertCount(12, $contract->installmentSchedules);
        $this->assertSame(480000.0, (float) $contract->installmentSchedules()->sum('amount'));
        // 2% of 600k
        $this->assertSame('12000.00', (string) Commission::where('sale_contract_id', $contract->id)->value('amount'));

        // Converting again is refused
        $this->api('POST', "/erp/api/real-estate/reservations/$res->id/convert", [])->assertUnprocessable();
    }

    public function test_installment_generation_math_and_remainder(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-MATH-1', 100000);
        $client = Client::orderBy('id')->firstOrFail();

        // Financed 90,000 over 7 quarterly installments — remainder on last row
        $sale = SaleContract::create([
            'number' => 'SALE-MATH', 'unit_id' => $unit->id, 'client_id' => $client->id,
            'total_price' => 100000, 'down_payment' => 10000, 'status' => 'active',
            'installments_count' => 7, 'installment_frequency' => 'quarterly',
            'first_due_date' => '2027-01-15', 'contract_date' => '2026-12-15',
        ]);
        $rows = $sale->installmentSchedules()->orderBy('sequence')->get();
        $this->assertCount(7, $rows);
        $this->assertSame(90000.0, (float) $rows->sum('amount'));
        $this->assertSame('12857.14', (string) $rows[0]->amount);
        $this->assertSame('12857.16', (string) $rows[6]->amount);
        $this->assertSame('2027-01-15', $rows[0]->due_date->toDateString());
        $this->assertSame('2027-04-15', $rows[1]->due_date->toDateString());
        $this->assertSame('sold', $unit->fresh()->status);
    }

    public function test_payment_allocation_partial_targeted_and_overdue(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-PAY-1', 120000);
        $client = Client::orderBy('id')->firstOrFail();
        $sale = SaleContract::create([
            'number' => 'SALE-PAY', 'unit_id' => $unit->id, 'client_id' => $client->id,
            'total_price' => 120000, 'down_payment' => 20000, 'status' => 'active',
            'installments_count' => 4, 'installment_frequency' => 'monthly',
            'first_due_date' => now()->subMonths(2)->toDateString(),
        ]);
        // 4 × 25,000; first two due in the past
        $rows = $sale->installmentSchedules()->orderBy('sequence')->get();

        // Partial payment → first row partial, still overdue
        InstallmentPayment::create(['sale_contract_id' => $sale->id, 'amount' => 10000, 'method' => 'cash']);
        $this->assertSame('partial', $rows[0]->fresh()->status);
        $this->assertSame('overdue', $rows[0]->fresh()->displayStatus());
        $this->assertSame(15000.0, $rows[0]->fresh()->remaining());

        // Targeted payment settles row 2 first, excess flows FIFO to row 1
        InstallmentPayment::create([
            'sale_contract_id' => $sale->id, 'installment_schedule_id' => $rows[1]->id,
            'amount' => 30000, 'method' => 'transfer',
        ]);
        $this->assertSame('paid', $rows[1]->fresh()->status);
        $this->assertSame(10000.0, $rows[0]->fresh()->remaining());

        $st = $sale->statement();
        $this->assertSame(60000.0, $st['paidTotal']); // 20k down + 40k installments
        $this->assertSame(60000.0, $st['remaining']);
        $this->assertSame(10000.0, $st['overdueTotal']);
        $this->assertSame($rows[0]->id, $st['nextDue']['scheduleId']);
        $this->assertTrue($st['nextDue']['overdue']);

        // Statement endpoint agrees
        $this->api('GET', "/erp/api/real-estate/sales/$sale->id/statement")->assertOk()
            ->assertJsonPath('remaining', 60000)->assertJsonPath('overdueTotal', 10000);
    }

    public function test_commission_flat_and_paid_flow(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-COMM-1', 300000);
        $client = Client::orderBy('id')->firstOrFail();
        $broker = Broker::create(['name' => 'Flat Broker', 'commission_type' => 'flat', 'commission_flat' => 7500]);

        $sale = SaleContract::create([
            'number' => 'SALE-COMM', 'unit_id' => $unit->id, 'client_id' => $client->id,
            'broker_id' => $broker->id, 'total_price' => 300000, 'down_payment' => 300000,
            'status' => 'active', 'installments_count' => 0,
        ]);
        $commission = Commission::where('sale_contract_id', $sale->id)->firstOrFail();
        $this->assertSame('7500.00', (string) $commission->amount);
        $this->assertSame('pending', $commission->status);

        $this->api('PUT', "/erp/api/commissions/$commission->id", ['status' => 'approved'])->assertOk();
        $this->api('PUT', "/erp/api/commissions/$commission->id", ['status' => 'paid'])->assertOk();
        $this->assertNotNull($commission->fresh()->paid_at);
        // Paid is terminal
        $this->api('PUT', "/erp/api/commissions/$commission->id", ['status' => 'pending'])->assertUnprocessable();
    }

    public function test_lease_flips_unit_and_blocks_overlap(): void
    {
        $this->actingAs($this->staff());
        $unit = $this->makeUnit('T-LEASE-1');
        $client = Client::orderBy('id')->firstOrFail();

        $lease = $this->api('POST', '/erp/api/leases', [
            'number' => 'LEASE-T1', 'unitId' => $unit->id, 'clientId' => $client->id,
            'start' => now()->subMonth()->toDateString(), 'end' => now()->addMonths(11)->toDateString(),
            'rent' => 5000, 'frequency' => 'monthly', 'deposit' => 10000, 'status' => 'active',
        ])->assertCreated();
        $this->assertSame('rented', $unit->fresh()->status);
        $this->assertNotNull($lease->json('nextDueDate'));

        // Overlapping active lease refused
        $this->api('POST', '/erp/api/leases', [
            'unitId' => $unit->id, 'clientId' => $client->id, 'rent' => 1, 'status' => 'active',
        ])->assertUnprocessable();

        // Ending the lease releases the unit
        $this->api('PUT', '/erp/api/leases/'.$lease->json('id'), ['status' => 'ended'])->assertOk();
        $this->assertSame('available', $unit->fresh()->status);
    }

    public function test_portal_buyer_sees_only_own_units_and_statement(): void
    {
        $buyer = $this->client(); // seeded buyer of SALE-DEMO-1
        $sale = SaleContract::where('number', 'SALE-DEMO-1')->firstOrFail();

        $this->actingAs($buyer, 'client');
        $units = collect($this->api('GET', '/portal/api/units')->assertOk()->json());
        $this->assertContains('A-101', $units->pluck('code')->all());
        $this->assertNotContains('B-01', $units->pluck('code')->all());

        $sales = collect($this->api('GET', '/portal/api/saleContracts')->assertOk()->json());
        $this->assertSame([$sale->id], $sales->pluck('id')->all());

        $this->api('GET', "/portal/api/real-estate/statement/$sale->id")->assertOk()
            ->assertJsonPath('unitCode', 'A-101')->assertJsonPath('totalPrice', 850000);

        // Another client sees none of it
        $other = Client::where('id', '!=', $buyer->id)->orderBy('id')->firstOrFail();
        $this->actingAs($other, 'client');
        $otherUnits = collect($this->api('GET', '/portal/api/units')->assertOk()->json());
        $this->assertNotContains('A-101', $otherUnits->pluck('code')->all());
        $this->api('GET', "/portal/api/real-estate/statement/$sale->id")->assertNotFound();

        // Portal page renders for the buyer
        $this->actingAs($buyer, 'client')->get('/portal/units')->assertOk();
    }

    public function test_reports_and_pages_render(): void
    {
        $this->actingAs($this->staff());

        $inv = $this->api('GET', '/erp/api/real-estate/reports/inventory')->assertOk();
        $this->assertGreaterThanOrEqual(8, $inv->json('totals.units'));
        $this->assertGreaterThanOrEqual(1, $inv->json('totals.byStatus.sold'));

        $pipe = $this->api('GET', '/erp/api/real-estate/reports/pipeline')->assertOk();
        $this->assertGreaterThanOrEqual(1, $pipe->json('salesCount'));

        $col = $this->api('GET', '/erp/api/real-estate/reports/collections')->assertOk();
        $this->assertGreaterThan(0, $col->json('overdueTotal'));
        $this->assertGreaterThan(0, $col->json('collectedTotal'));

        $comm = $this->api('GET', '/erp/api/real-estate/reports/commissions')->assertOk();
        $this->assertGreaterThanOrEqual(21250, $comm->json('payable'));

        $rent = $this->api('GET', '/erp/api/real-estate/reports/rent-due')->assertOk();
        $this->assertGreaterThanOrEqual(1, count($rent->json('leases')));

        foreach (['developments', 'units', 'reservations', 'sale-contracts', 'installments',
            'brokers', 'commissions', 'leases', 'real-estate-reports'] as $page) {
            $this->get("/erp/$page")->assertOk();
        }
    }

    public function test_tenant_isolation_and_plan_gating_on_real_estate(): void
    {
        Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting', 'slug' => 'acme',
            '--admin-email' => 'owner@acme.example', '--admin-password' => 'secret-password-1',
            '--plan' => 'basic',
        ]);
        $acmeAdmin = User::withoutTenantScope()->where('email', 'owner@acme.example')->firstOrFail();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();

        // Basic plan has no real-estate modules → gated
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $this->api('GET', '/erp/api/units')->assertForbidden();
        $this->api('GET', '/erp/api/real-estate/reports/inventory')->assertForbidden();

        // Upgrade to Pro (real-estate included): empty, isolated, own code space
        $acme->subscription->update(['plan_id' => Plan::where('slug', 'pro')->value('id')]);
        $this->assertSame([], $this->api('GET', '/erp/api/units')->assertOk()->json());
        $this->assertSame([], $this->api('GET', '/erp/api/saleContracts')->assertOk()->json());

        $unit = $this->api('POST', '/erp/api/units', [
            'code' => 'A-101', 'type' => 'apartment', 'price' => 100,
        ])->assertCreated(); // same code as tenant #1 is fine per-tenant
        $this->assertSame($acme->id, Unit::withoutTenantScope()->find($unit->json('id'))->tenant_id);

        // Tenant #1 cannot see or delete Acme's unit
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->staff());
        $ids = collect($this->api('GET', '/erp/api/units')->assertOk()->json())->pluck('id');
        $this->assertNotContains($unit->json('id'), $ids->all());
        $this->api('DELETE', '/erp/api/units/'.$unit->json('id'))->assertNotFound();
    }
}
