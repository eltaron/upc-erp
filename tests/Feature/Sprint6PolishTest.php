<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\CrmLead;
use App\Models\Deal;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\InstallmentLateFee;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\RentPayment;
use App\Models\SaleContract;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Sprint 6: CRM/CMS/HR/portal/reporting polish + ledgers + line-item editor. */
class Sprint6PolishTest extends TestCase
{
    public function test_new_pages_render_for_admin(): void
    {
        $this->actingAs($this->staff());
        foreach (['line-items', 'client-360', 'supplier-payments', 'rent-ledger', 'late-fees', 'hr-insights', 'payslip'] as $page) {
            $this->get("/erp/$page")->assertOk()->assertSee('polish.js', false);
        }
        $this->actingAs($this->client(), 'client');
        $this->get('/portal/notifications')->assertOk();
        $this->get('/portal/units')->assertOk();
    }

    public function test_line_item_editor_save_recomputes_totals(): void
    {
        $this->actingAs($this->staff());
        $q = Quotation::create(['number' => 'QT-S6-1', 'client_name' => 'Acme', 'subject' => 'Works',
            'amount' => 0, 'date' => now()->toDateString(), 'status' => 'draft', 'currency' => 'SAR']);

        $res = $this->api('PUT', "/erp/api/quotations/$q->id", ['items' => [
            ['description' => 'Concrete', 'qty' => 2, 'unit' => 'm3', 'unitPrice' => 1000, 'discount' => 100, 'taxRate' => 15],
            ['description' => 'Steel', 'qty' => 1, 'unit' => 'ton', 'unitPrice' => 500, 'discount' => 0, 'taxRate' => 15],
        ]])->assertOk()->json();

        // (2000-100)*1.15 + 500*1.15 = 2185 + 575
        $this->assertEqualsWithDelta(2760.0, (float) $res['total'], 0.01);
        $this->assertCount(2, $q->fresh()->items);
    }

    public function test_lead_conversion_idempotent_and_deal_history(): void
    {
        $this->actingAs($this->staff());
        $lead = CrmLead::create(['name' => 'S6 Lead Co', 'status' => 'new', 'source' => 'website']);

        $first = $this->api('POST', "/erp/api/crm/leads/$lead->id/convert", ['value' => 75000])
            ->assertCreated()->json();
        $dealId = $first['deal']['id'];
        $this->assertSame('qualified', $first['deal']['stage']);
        $this->assertSame(25, (int) $first['deal']['probability']);

        $second = $this->api('POST', "/erp/api/crm/leads/$lead->id/convert", [])
            ->assertOk()->assertJsonPath('alreadyConverted', true)->json();
        $this->assertSame($dealId, $second['deal']['id']);
        $this->assertSame(1, Deal::where('crm_lead_id', $lead->id)->count());
        $this->assertNotNull($lead->fresh()->converted_at);

        // Stage change is recorded + probability synced
        Deal::findOrFail($dealId)->update(['stage' => 'negotiation']);
        $this->assertSame(70, (int) Deal::findOrFail($dealId)->probability);
        $history = $this->api('GET', "/erp/api/crm/deals/$dealId/history")->assertOk()->json('history');
        $this->assertGreaterThanOrEqual(2, count($history));
        $this->assertSame('negotiation', collect($history)->last()['to']);
    }

    public function test_deal_quotation_and_quotation_invoice_conversion_copies_items(): void
    {
        $this->actingAs($this->staff());
        $client = $this->client();
        $deal = Deal::create(['title' => 'S6 Deal', 'company' => $client->name, 'value' => 10000,
            'stage' => 'qualified', 'probability' => 25]);

        $q = $this->api('POST', "/erp/api/crm/deals/$deal->id/quotation", ['items' => [
            ['description' => 'Item A', 'qty' => 2, 'unitPrice' => 1000, 'taxRate' => 15],
        ]])->assertCreated()->json();
        $this->assertSame('proposal', $deal->fresh()->stage);
        $this->assertEqualsWithDelta(2300.0, (float) $q['total'], 0.01);

        $inv = $this->api('POST', "/erp/api/crm/quotations/{$q['id']}/convert-invoice", ['clientId' => $client->id])
            ->assertCreated()->json('invoice');
        $this->assertEqualsWithDelta(2300.0, (float) $inv['total'], 0.01);
        $this->assertCount(1, Invoice::findOrFail($inv['id'])->items);
        $this->assertSame('won', $deal->fresh()->stage);

        $again = $this->api('POST', "/erp/api/crm/quotations/{$q['id']}/convert-invoice", ['clientId' => $client->id])
            ->assertOk()->assertJsonPath('alreadyConverted', true)->json('invoice');
        $this->assertSame($inv['id'], $again['id']);
    }

    public function test_activities_due_filters_and_complete(): void
    {
        $this->actingAs($this->staff());
        $overdue = Activity::create(['type' => 'call', 'subject' => 'S6 overdue', 'date' => now()->subDays(2)->toDateString(), 'done' => false]);
        Activity::create(['type' => 'call', 'subject' => 'S6 today', 'date' => now()->toDateString(), 'done' => false]);
        Activity::create(['type' => 'call', 'subject' => 'S6 upcoming', 'date' => now()->addDays(3)->toDateString(), 'done' => false]);

        $res = $this->api('GET', '/erp/api/crm/activities/due?filter=overdue')->assertOk()->json();
        $this->assertContains('S6 overdue', array_column($res['data'], 'subject'));
        $this->assertNotContains('S6 today', array_column($res['data'], 'subject'));
        $this->assertGreaterThanOrEqual(1, $res['counts']['today']);
        $this->assertGreaterThanOrEqual(1, $res['counts']['upcoming']);

        $this->api('POST', "/erp/api/crm/activities/$overdue->id/complete")->assertOk();
        $this->assertTrue((bool) $overdue->fresh()->done);
        $this->assertNotNull($overdue->fresh()->completed_at);
    }

    public function test_client_360_payload(): void
    {
        $this->actingAs($this->staff());
        $client = $this->client();
        $res = $this->api('GET', "/erp/api/clients/$client->id/360")->assertOk()->json();
        $this->assertSame($client->id, $res['client']['id']);
        foreach (['invoiced', 'paid', 'outstanding', 'projects', 'openDeals', 'units', 'installmentsRemaining'] as $k) {
            $this->assertArrayHasKey($k, $res['summary']);
        }
        foreach (['contacts', 'deals', 'quotations', 'invoices', 'payments', 'projects', 'units', 'leases', 'requests'] as $k) {
            $this->assertArrayHasKey($k, $res);
        }
    }

    public function test_supplier_payment_syncs_po_and_expense_and_rejects_overpayment(): void
    {
        $this->actingAs($this->staff());
        $supplier = Supplier::create(['name' => 'S6 Supplier', 'status' => 'active']);
        $po = PurchaseOrder::create(['number' => 'PO-S6-1', 'supplier_id' => $supplier->id,
            'description' => 'Materials', 'amount' => 10000, 'total' => 10000,
            'date' => now()->toDateString(), 'status' => 'approved', 'currency' => 'SAR']);
        $expense = Expense::create(['date' => now()->toDateString(), 'category' => 'materials',
            'description' => 'S6 expense', 'amount' => 2000, 'status' => 'approved', 'supplier_id' => $supplier->id]);

        $this->api('POST', '/erp/api/supplier-payments', [
            'supplierId' => $supplier->id, 'purchaseOrderId' => $po->id, 'amount' => 4000,
        ])->assertCreated();
        $this->assertEqualsWithDelta(4000.0, (float) $po->fresh()->paid_amount, 0.01);
        $this->assertEqualsWithDelta(6000.0, $po->fresh()->balance(), 0.01);

        $this->api('POST', '/erp/api/supplier-payments', [
            'supplierId' => $supplier->id, 'purchaseOrderId' => $po->id, 'amount' => 7000,
        ])->assertUnprocessable();

        $this->api('POST', '/erp/api/supplier-payments', [
            'supplierId' => $supplier->id, 'expenseId' => $expense->id, 'amount' => 2000,
        ])->assertCreated();
        $this->assertEqualsWithDelta(2000.0, (float) $expense->fresh()->paid_amount, 0.01);

        $ledger = $this->api('GET', '/erp/api/reports/payables-ledger')->assertOk()->json();
        $row = collect($ledger['suppliers'])->firstWhere('supplierId', $supplier->id);
        $this->assertEqualsWithDelta(6000.0, (float) $row['openBalance'], 0.01);
    }

    public function test_rent_schedule_idempotent_and_collection(): void
    {
        $this->actingAs($this->staff());
        $lease = Lease::where('number', 'LEASE-DEMO-1')->firstOrFail();
        $before = $lease->rentPayments()->count();
        $this->assertGreaterThan(0, $before);

        $res = $this->api('POST', "/erp/api/real-estate/leases/$lease->id/rent-schedule")->assertOk()->json();
        $this->assertSame(0, $res['created']);
        $this->assertSame($before, $res['rows']);

        $row = $lease->rentPayments()->where('amount_paid', 0)->orderBy('due_date')->firstOrFail();
        $paid = $this->api('POST', "/erp/api/real-estate/rent-payments/$row->id/pay", ['amount' => 1000])
            ->assertOk()->json();
        $this->assertSame('partial', $paid['status']);

        $ledger = $this->api('GET', '/erp/api/real-estate/rent-ledger')->assertOk()->json();
        $this->assertGreaterThan(0, $ledger['summary']['due']);
        $this->assertGreaterThanOrEqual(1000, $ledger['summary']['collected']);
    }

    public function test_late_fees_assess_idempotent_waive_and_pay(): void
    {
        $this->actingAs($this->staff());
        $sale = SaleContract::where('number', 'SALE-DEMO-1')->firstOrFail();
        $overdue = InstallmentSchedule::where('sale_contract_id', $sale->id)
            ->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '<', now()->subDays(10))
            ->firstOrFail();

        $this->api('PUT', '/erp/api/real-estate/late-fee-settings', [
            'percent' => 5, 'flat' => 0, 'graceDays' => 0, 'enabled' => true,
        ])->assertOk()->assertJsonPath('percent', 5);

        $first = $this->api('POST', '/erp/api/real-estate/late-fees/assess')->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, $first['assessed']);
        $fee = InstallmentLateFee::where('installment_schedule_id', $overdue->id)
            ->where('period_key', now()->format('Y-m'))->firstOrFail();
        $this->assertEqualsWithDelta(round($overdue->remaining() * 0.05, 2), (float) $fee->amount, 0.01);

        $second = $this->api('POST', '/erp/api/real-estate/late-fees/assess')->assertOk()->json();
        $this->assertSame(0, $second['assessed']);

        $this->api('POST', "/erp/api/real-estate/late-fees/$fee->id/waive")->assertOk()
            ->assertJsonPath('status', 'waived');
        $this->api('POST', "/erp/api/real-estate/late-fees/$fee->id/pay")->assertUnprocessable();
    }

    public function test_hr_payslip_attendance_leave_balance_expiry(): void
    {
        $this->actingAs($this->staff());
        $run = PayrollRun::orderBy('id')->firstOrFail();
        $employee = Employee::where('status', 'active')->orderBy('id')->firstOrFail();
        $item = PayrollItem::create(['payroll_run_id' => $run->id, 'employee_id' => $employee->id,
            'basic' => 8000, 'allowances' => 1500, 'overtime' => 500, 'deductions' => 300, 'net' => 9700]);
        $slip = $this->api('GET', "/erp/api/hr/payslip/$item->id")->assertOk()->json();
        $this->assertSame($item->employee->name, $slip['employee']['name']);
        $this->assertEqualsWithDelta((float) $item->net, (float) $slip['net'], 0.01);

        $byRun = $this->api('GET', "/erp/api/hr/payslip/run/$item->payroll_run_id/employee/$item->employee_id")
            ->assertOk()->json();
        $this->assertSame($item->id, $byRun['itemId']);

        $att = $this->api('GET', '/erp/api/hr/attendance-summary?month='.now()->format('Y-m'))->assertOk()->json();
        $this->assertNotEmpty($att['data']);
        $this->assertArrayHasKey('present', $att['data'][0]);

        $bal = $this->api('GET', '/erp/api/hr/leave-balances')->assertOk()->json();
        $row = collect($bal['data'])->first();
        $this->assertSame($row['entitlement'] - $row['taken'], $row['balance']);

        $emp = Employee::where('status', 'active')->orderBy('id')->firstOrFail();
        $emp->forceFill(['passport_expiry' => now()->addDays(10)->toDateString()])->saveQuietly();
        $alerts = $this->api('GET', '/erp/api/hr/expiry-alerts?days=60')->assertOk()->json();
        $this->assertContains($emp->id, array_column($alerts['data'], 'employeeId'));
        $this->assertContains('passport', array_column($alerts['data'], 'type'));
    }

    public function test_dashboard_kpis_search_exports_notifications_center(): void
    {
        $this->actingAs($this->staff());
        $kpis = $this->api('GET', '/erp/api/dashboard/kpis')->assertOk()->json('kpis');
        foreach (['pipeline', 'receivables', 'projects', 'realEstate', 'hr', 'activities', 'notifications'] as $k) {
            $this->assertArrayHasKey($k, $kpis);
        }
        $this->assertArrayHasKey('weightedValue', $kpis['pipeline']);
        $this->assertArrayHasKey('collectionsThisMonth', $kpis['receivables']);

        $unit = Unit::where('code', 'A-101')->firstOrFail();
        $search = $this->api('GET', '/erp/api/search?q=A-101')->assertOk()->json('results');
        $this->assertContains('unit', array_column($search, 'type'));

        foreach (['aging', 'units', 'installments-overdue', 'crm-contacts'] as $report) {
            $res = $this->get("/erp/api/exports/$report");
            $res->assertOk();
            $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
            $this->assertNotSame('', $res->streamedContent());
        }
        $this->get('/erp/api/exports/nope')->assertNotFound();

        $n = AppNotification::create(['icon' => 'fa-solid fa-bell',
            'title' => ['ar' => 'تنبيه اختبار', 'en' => 'Test alert'], 'link' => 'dashboard']);
        $center = $this->api('GET', '/erp/api/notifications-center')->assertOk()->json();
        $this->assertContains($n->id, array_column($center['data'], 'id'));
        $this->api('POST', "/erp/api/notifications-center/$n->id/read")->assertOk();
        $this->assertNotNull($n->fresh()->read_at);
        $this->api('POST', '/erp/api/notifications-center/read-all')->assertOk()
            ->assertJsonPath('unread', 0);
    }

    public function test_search_and_exports_permission_filtered(): void
    {
        // Worker role has no CRM/finance modules: no contact results, export forbidden.
        $this->actingAs($this->staff('worker'));
        $search = $this->api('GET', '/erp/api/search?q=A-101')->assertOk()->json('results');
        $this->assertNotContains('contact', array_column($search, 'type'));
        $this->get('/erp/api/exports/crm-contacts')->assertForbidden();
        $this->get('/erp/api/exports/aging')->assertForbidden();
    }

    public function test_portal_notifications_timeline_and_document_download_scoping(): void
    {
        $me = $this->client();
        $other = Client::where('email', 'hamad@example.com')->firstOrFail();
        $mine = AppNotification::create(['client_id' => $me->id, 'icon' => 'fa-solid fa-bell',
            'title' => ['ar' => 'لك', 'en' => 'For you'], 'link' => 'requests']);
        AppNotification::create(['client_id' => $other->id, 'icon' => 'fa-solid fa-bell',
            'title' => ['ar' => 'لغيرك', 'en' => 'For other'], 'link' => 'requests']);
        AppNotification::create(['icon' => 'fa-solid fa-bell',
            'title' => ['ar' => 'للموظفين', 'en' => 'Staff only'], 'link' => 'dashboard']);

        $this->actingAs($me, 'client');
        $list = $this->api('GET', '/portal/api/notifications-center')->assertOk()->json();
        $titles = collect($list['data'])->map(fn ($n) => is_array($n['title']) ? ($n['title']['en'] ?? null) : $n['title'])->all();
        $ids = array_column($list['data'], 'id');
        $this->assertContains($mine->id, $ids);
        foreach (['For other', 'Staff only', 'لغيرك', 'للموظفين'] as $foreign) {
            $this->assertNotContains($foreign, $titles);
        }
        $this->api('POST', "/portal/api/notifications-center/$mine->id/read")->assertOk();
        $this->assertNotNull($mine->fresh()->read_at);

        $req = $me->requests()->firstOrFail();
        $timeline = $this->api('GET', "/portal/api/requests/$req->id/timeline")->assertOk()->json();
        $this->assertSame('created', $timeline['timeline'][0]['type']);
        $otherReq = $other->requests()->first();
        if ($otherReq) {
            $this->api('GET', "/portal/api/requests/$otherReq->id/timeline")->assertNotFound();
        }

        Storage::fake('public');
        Storage::disk('public')->put('docs/s6.txt', 'hello');
        $own = Document::create(['title' => 'S6 own', 'category' => 'other', 'client_id' => $me->id,
            'shared' => true, 'path' => 'docs/s6.txt', 'date' => now()->toDateString()]);
        $foreign = Document::create(['title' => 'S6 foreign', 'category' => 'other', 'client_id' => $other->id,
            'shared' => true, 'path' => 'docs/s6.txt', 'date' => now()->toDateString()]);
        $unshared = Document::create(['title' => 'S6 unshared', 'category' => 'other', 'client_id' => $me->id,
            'shared' => false, 'path' => 'docs/s6.txt', 'date' => now()->toDateString()]);

        $this->get("/portal/documents/$own->id/download")->assertOk();
        $this->get("/portal/documents/$foreign->id/download")->assertNotFound();
        $this->get("/portal/documents/$unshared->id/download")->assertNotFound();
    }

    public function test_cms_site_content_tenant_scoped(): void
    {
        // A second tenant's portfolio project must not leak into tenant #1 site boot.
        $tenant2 = Tenant::create(['name' => 'Other Co', 'slug' => 'other-co', 'status' => 'active']);
        \App\Models\PortfolioProject::withoutTenantScope()->create([
            'tenant_id' => $tenant2->id, 'slug' => 'other-tenant-secret-project',
            'title' => ['ar' => 'مشروع شركة أخرى', 'en' => 'Other tenant project'],
            'published' => true, 'sort' => 999,
        ]);
        // Sprint 21: company site boot data moved from `/` (SaaS landing) to /company.
        $html = $this->get('/company')->assertOk()->getContent();
        $this->assertStringNotContainsString('other-tenant-secret-project', $html);
    }

    public function test_polish_seeder_idempotent(): void
    {
        Artisan::call('db:seed', ['--class' => 'PolishSeeder', '--force' => true]);
        $counts = [\App\Models\SupplierPayment::count(), RentPayment::count()];
        Artisan::call('db:seed', ['--class' => 'PolishSeeder', '--force' => true]);
        $this->assertSame($counts, [\App\Models\SupplierPayment::count(), RentPayment::count()]);
        $this->assertGreaterThanOrEqual(1, $counts[0]);
        $this->assertGreaterThan(0, $counts[1]);
    }
}
