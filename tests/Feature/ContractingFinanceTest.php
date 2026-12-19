<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\ProgressCertificate;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VariationOrder;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Sprint 3: line items, contracting depth, procurement, finance reports. */
class ContractingFinanceTest extends TestCase
{
    private function project(): Project
    {
        return Project::orderBy('id')->firstOrFail();
    }

    public function test_invoice_line_items_recompute_header_totals(): void
    {
        $this->actingAs($this->staff());
        $client = Client::orderBy('id')->firstOrFail();

        $created = $this->api('POST', '/erp/api/invoices', [
            'number' => 'INV-LINES-1', 'clientId' => $client->id, 'jobId' => $this->project()->id,
            'amount' => 1, 'vat' => 0, 'total' => 1, 'paid' => 0, 'currency' => 'egp',
            'issueDate' => '2026-10-01', 'dueDate' => '2026-11-01', 'status' => 'unpaid',
            'items' => [
                ['description' => 'Concrete', 'qty' => 10, 'unit' => 'm3', 'unitPrice' => 100, 'discount' => 50, 'taxRate' => 15],
                ['description' => 'Steel', 'qty' => 2, 'unit' => 'ton', 'unitPrice' => 500, 'taxRate' => 0],
            ],
        ])->assertCreated();

        // subtotal 2000, discount 50, net 1950, tax 142.50, total 2092.50
        $created->assertJsonPath('subtotal', 2000)
            ->assertJsonPath('discount', 50)
            ->assertJsonPath('amount', 1950)
            ->assertJsonPath('vat', 142.5)
            ->assertJsonPath('total', 2092.5)
            ->assertJsonPath('currency', 'EGP')
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.lineTotal', 1092.5);

        // Direct item CRUD also recomputes the header
        $itemId = $created->json('items.1.id');
        $this->api('DELETE', "/erp/api/invoiceItems/$itemId")->assertOk();
        $inv = Invoice::findOrFail($created->json('id'));
        $this->assertSame('950.00', (string) $inv->amount);
        $this->assertSame('1092.50', (string) $inv->total);

        // Invalid currency is rejected
        $this->api('POST', '/erp/api/invoices', [
            'number' => 'INV-BAD-CUR', 'clientId' => $client->id, 'amount' => 10, 'vat' => 0,
            'total' => 10, 'currency' => 'SAR1', 'issueDate' => '2026-10-01', 'dueDate' => '2026-11-01',
        ])->assertUnprocessable();
    }

    public function test_quotation_and_po_items_recompute_and_header_only_still_works(): void
    {
        $this->actingAs($this->staff());
        $supplier = Supplier::orderBy('id')->firstOrFail();

        $q = $this->api('POST', '/erp/api/quotations', [
            'number' => 'QT-LINES-1', 'subject' => 'Works', 'status' => 'draft',
            'items' => [['description' => 'Chiller', 'qty' => 2, 'unitPrice' => 1000, 'discount' => 100, 'taxRate' => 15]],
        ])->assertCreated();
        $q->assertJsonPath('subtotal', 2000)->assertJsonPath('tax', 285)
            ->assertJsonPath('total', 2185)->assertJsonPath('amount', 2185)
            ->assertJsonPath('currency', 'SAR');

        $po = $this->api('POST', '/erp/api/purchaseOrders', [
            'number' => 'PO-LINES-1', 'supplierId' => $supplier->id, 'desc' => 'Materials',
            'amount' => 5, 'date' => '2026-10-01', 'status' => 'approved',
            'items' => [['description' => 'Cement', 'qty' => 100, 'unitPrice' => 20, 'taxRate' => 15]],
        ])->assertCreated();
        $po->assertJsonPath('subtotal', 2000)->assertJsonPath('total', 2300)->assertJsonPath('amount', 2300);

        // Header-only legacy record: amounts untouched
        $legacy = $this->api('POST', '/erp/api/purchaseOrders', [
            'number' => 'PO-LEGACY-1', 'supplierId' => $supplier->id, 'desc' => 'Legacy',
            'amount' => 777, 'date' => '2026-10-01', 'status' => 'pending',
        ])->assertCreated();
        $legacy->assertJsonPath('amount', 777)->assertJsonPath('total', 0);
    }

    public function test_variation_approval_feeds_revised_contract_value_and_workflow(): void
    {
        $this->actingAs($this->staff());
        $contract = Contract::orderBy('id')->firstOrFail();
        $base = (float) $contract->value;
        $before = $contract->revisedValue();

        $vo = $this->api('POST', '/erp/api/variationOrders', [
            'number' => 'VO-TEST-1', 'title' => 'Extra works', 'jobId' => $this->project()->id,
            'contractId' => $contract->id, 'amount' => 50000, 'status' => 'draft',
        ])->assertCreated();
        $this->assertSame($before, $contract->fresh()->revisedValue());

        $this->api('PUT', '/erp/api/variationOrders/'.$vo->json('id'), ['status' => 'submitted'])->assertOk();
        $this->api('PUT', '/erp/api/variationOrders/'.$vo->json('id'), ['status' => 'approved'])
            ->assertOk()->assertJsonPath('status', 'approved');
        $this->assertSame(round($before + 50000, 2), $contract->fresh()->revisedValue());
        $this->assertGreaterThan($base, $contract->fresh()->revisedValue());

        // Approved is terminal
        $this->api('PUT', '/erp/api/variationOrders/'.$vo->json('id'), ['status' => 'draft'])
            ->assertUnprocessable();

        // Computed fields exposed on contracts resource
        $row = collect($this->api('GET', '/erp/api/contracts')->assertOk()->json())
            ->firstWhere('id', $contract->id);
        $this->assertSame($contract->fresh()->revisedValue(), (float) $row['revisedValue']);
    }

    public function test_progress_certificate_net_computation(): void
    {
        $this->actingAs($this->staff());
        $cert = $this->api('POST', '/erp/api/progressCertificates', [
            'number' => 'IPC-TEST-1', 'jobId' => $this->project()->id,
            'gross' => 200000, 'retention' => 10, 'advanceRecovery' => 15000, 'status' => 'certified',
        ])->assertCreated();
        $cert->assertJsonPath('retentionAmount', 20000)->assertJsonPath('net', 165000);

        // Explicit retention amount (no percent)
        $cert2 = ProgressCertificate::create([
            'project_id' => $this->project()->id, 'number' => 'IPC-TEST-2',
            'gross_amount' => 100000, 'retention_amount' => 5000, 'advance_recovery' => 0,
        ]);
        $this->assertSame('95000.00', (string) $cert2->net_amount);
    }

    public function test_boq_amount_and_seeded_demo_data(): void
    {
        $this->actingAs($this->staff());
        $boq = $this->api('GET', '/erp/api/boqItems')->assertOk()->json();
        $this->assertGreaterThanOrEqual(3, count($boq));
        foreach ($boq as $row) {
            $this->assertEqualsWithDelta($row['qty'] * $row['rate'], $row['amount'], 0.01);
        }
        // Seeded demo documents with items + partial receipt
        $this->assertDatabaseHas('invoices', ['number' => 'INV-DEMO-LINES']);
        $po = PurchaseOrder::where('number', 'PO-DEMO-LINES')->firstOrFail();
        $this->assertSame('partial', $po->status);
        $this->assertSame('20.00', (string) $po->items()->first()->received_qty);
        $this->assertDatabaseHas('warehouses', ['code' => 'WH-MAIN']);
        $this->assertDatabaseHas('progress_certificates', ['number' => 'IPC-001', 'net_amount' => 348000]);
    }

    public function test_negative_stock_prevention_and_warehouse_balance(): void
    {
        $this->actingAs($this->staff());
        $warehouse = Warehouse::create(['code' => 'WH-TEST', 'name' => 'Test Warehouse']);
        $item = InventoryItem::create([
            'sku' => 'TEST-SKU-1', 'name' => 'Test item', 'qty' => 10,
            'warehouse_id' => $warehouse->id, 'warehouse' => 'Test Warehouse',
        ]);

        // Issue more than balance → 422
        $this->api('POST', '/erp/api/stockMoves', [
            'itemId' => $item->id, 'warehouseId' => $warehouse->id, 'type' => 'out', 'qty' => 15,
        ])->assertUnprocessable();

        // Issue within balance → signed qty stored, balance drops
        $this->api('POST', '/erp/api/stockMoves', [
            'itemId' => $item->id, 'warehouseId' => $warehouse->id, 'type' => 'out', 'qty' => 4,
        ])->assertCreated()->assertJsonPath('qty', -4);
        $this->assertSame(6.0, $item->fresh()->balance($warehouse->id));

        // Configurable: allowing negative stock lifts the block
        config(['upc.inventory.allow_negative_stock' => true]);
        $this->api('POST', '/erp/api/stockMoves', [
            'itemId' => $item->id, 'warehouseId' => $warehouse->id, 'type' => 'out', 'qty' => 20,
        ])->assertCreated();
    }

    public function test_goods_receipt_flow_updates_received_qty_and_po_status(): void
    {
        $this->actingAs($this->staff());
        $supplier = Supplier::orderBy('id')->firstOrFail();
        $item = InventoryItem::create(['sku' => 'TEST-SKU-2', 'name' => 'Receipt item', 'qty' => 0]);
        $warehouse = Warehouse::firstOrCreate(['code' => 'WH-MAIN'], ['name' => 'Main']);

        $po = $this->api('POST', '/erp/api/purchaseOrders', [
            'number' => 'PO-RECEIVE-1', 'supplierId' => $supplier->id, 'desc' => 'Receipt test',
            'amount' => 0, 'date' => '2026-10-01', 'status' => 'approved',
            'items' => [['description' => 'Receipt item', 'qty' => 30, 'unitPrice' => 10,
                'taxRate' => 15, 'inventoryItemId' => $item->id]],
        ])->assertCreated();
        $lineId = $po->json('items.0.id');

        $r1 = $this->api('POST', '/erp/api/purchase-orders/'.$po->json('id').'/receive', [
            'items' => [['itemId' => $lineId, 'qty' => 10, 'warehouseId' => $warehouse->id]],
        ])->assertCreated();
        $r1->assertJsonPath('purchaseOrder.status', 'partial')
            ->assertJsonPath('items.0.receivedQty', 10)
            ->assertJsonPath('items.0.outstandingQty', 20);

        // Over-receipt rejected
        $this->api('POST', '/erp/api/purchase-orders/'.$po->json('id').'/receive', [
            'items' => [['itemId' => $lineId, 'qty' => 25, 'warehouseId' => $warehouse->id]],
        ])->assertUnprocessable();

        $r2 = $this->api('POST', '/erp/api/purchase-orders/'.$po->json('id').'/receive', [
            'items' => [['itemId' => $lineId, 'qty' => 20, 'warehouseId' => $warehouse->id]],
        ])->assertCreated();
        $r2->assertJsonPath('purchaseOrder.status', 'received');
        $this->assertSame(30.0, $item->fresh()->balance($warehouse->id));
        $this->assertSame(2, StockMovement::where('purchase_order_item_id', $lineId)->count());
    }

    public function test_finance_reports_aging_vat_payables_cost_control(): void
    {
        $this->actingAs($this->staff());
        $client = Client::create(['name' => 'Aging Client', 'email' => 'aging@example.test']);
        foreach ([['AGE-CUR', '2026-12-01'], ['AGE-45', '2026-10-01'], ['AGE-120', '2026-07-01']] as [$num, $due]) {
            Invoice::create([
                'number' => $num, 'client_id' => $client->id, 'amount' => 1000, 'vat' => 150,
                'total' => 1150, 'paid' => 150, 'issue_date' => '2026-06-01', 'due_date' => $due,
                'status' => 'partial',
            ]);
        }

        $aging = $this->api('GET', '/erp/api/reports/aging?as_of=2026-11-15')->assertOk()->json();
        $row = collect($aging['clients'])->firstWhere('clientId', $client->id);
        $this->assertSame(1000.0, (float) $row['current']);   // due 2026-12-01
        $this->assertSame(1000.0, (float) $row['d31_60']);    // 45 days overdue
        $this->assertSame(1000.0, (float) $row['d90_plus']);  // 137 days overdue
        $this->assertSame(3000.0, (float) $row['total']);

        $vat = $this->api('GET', '/erp/api/reports/vat-summary?from=2026-06-01&to=2026-06-30')
            ->assertOk()->json();
        $this->assertGreaterThanOrEqual(450, $vat['outputVat']);
        $this->assertEqualsWithDelta($vat['outputVat'] - $vat['inputVat'], $vat['netVatPayable'], 0.01);

        $pay = $this->api('GET', '/erp/api/reports/payables')->assertOk()->json();
        $this->assertArrayHasKey('suppliers', $pay);
        $this->assertArrayHasKey('commitments', $pay['totals']);

        $cost = $this->api('GET', '/erp/api/reports/project-cost-control?project_id='.$this->project()->id)
            ->assertOk()->json();
        $this->assertCount(1, $cost['projects']);
        $p = $cost['projects'][0];
        $this->assertEqualsWithDelta($p['contractValue'] + $p['approvedVariations'], $p['revisedValue'], 0.01);
        $this->assertGreaterThan(0, $p['certified']); // seeded IPC-001

        // Pages render
        foreach (['boq', 'variation-orders', 'subcontractors', 'subcontract-agreements',
            'progress-certificates', 'warehouses', 'finance-reports'] as $page) {
            $this->get("/erp/$page")->assertOk();
        }
    }

    public function test_tenant_isolation_and_plan_gating_on_new_resources(): void
    {
        Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting', 'slug' => 'acme',
            '--admin-email' => 'owner@acme.example', '--admin-password' => 'secret-password-1',
            '--plan' => 'basic',
        ]);
        $acmeAdmin = User::withoutTenantScope()->where('email', 'owner@acme.example')->firstOrFail();
        $acme = Tenant::where('slug', 'acme')->firstOrFail();

        // Basic plan has no contracting modules → gated
        $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin);
        $this->api('GET', '/erp/api/boqItems')->assertForbidden();
        $this->api('GET', '/erp/api/variationOrders')->assertForbidden();
        // Warehouses ride the inventory module (in Basic) and are isolated
        $wh = $this->api('POST', '/erp/api/warehouses', ['code' => 'WH-ACME', 'name' => 'Acme Store'])
            ->assertCreated();
        $this->assertSame($acme->id, Warehouse::withoutTenantScope()->find($wh->json('id'))->tenant_id);

        // Tenant #1 cannot see Acme's warehouse, and vice versa for seeded BOQ
        $this->withHeaders(['X-Tenant-Slug' => 'upc'])->actingAs($this->staff());
        $codes = collect($this->api('GET', '/erp/api/warehouses')->assertOk()->json())->pluck('code');
        $this->assertNotContains('WH-ACME', $codes);
        $this->api('DELETE', '/erp/api/warehouses/'.$wh->json('id'))->assertNotFound();

        // Upgrade Acme to Pro (contracting included): still cannot see tenant #1 BOQ
        $acme->subscription->update(['plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id')]);
        $boq = $this->withHeaders(['X-Tenant-Slug' => 'acme'])->actingAs($acmeAdmin)
            ->api('GET', '/erp/api/boqItems')->assertOk()->json();
        $this->assertSame([], $boq);
    }
}
