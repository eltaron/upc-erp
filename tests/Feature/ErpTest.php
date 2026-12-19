<?php

namespace Tests\Feature;

use App\Erp\Registry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErpTest extends TestCase
{
    public function test_every_erp_page_renders_for_admin(): void
    {
        $this->actingAs($this->staff());
        foreach (array_merge(...array_map(fn ($s) => array_column($s['items'], 0), config('upc.erp_nav'))) as $page) {
            $this->get("/erp/$page")->assertOk()->assertSee('window.UPC_BOOT', false);
        }
        $this->get('/erp/project?id=1')->assertOk();
        $this->get('/erp/invoices.html')->assertOk();   // legacy link form still served
        $this->get('/erp/unknown-page')->assertNotFound();
    }

    public function test_every_registered_collection_is_readable_by_admin(): void
    {
        $this->actingAs($this->staff());
        foreach (array_keys(Registry::all()) as $res) {
            $this->api('GET', "/erp/api/$res")->assertOk();
        }
        foreach (Registry::SETTINGS as $key) {
            $this->api('GET', "/erp/api/$key")->assertOk();
        }
        $this->api('GET', '/erp/api/crmContacts')->assertJsonCount(1371);
        $this->api('GET', '/erp/api/nope')->assertNotFound();
    }

    public function test_invoice_crud_with_translations_and_meta(): void
    {
        $this->actingAs($this->staff('accountant'));
        $client = $this->client();

        $res = $this->api('POST', '/erp/api/invoices', [
            'number' => 'INV-T-1', 'clientId' => $client->id, 'amount' => 1000, 'vat' => 150, 'total' => 1150, 'paid' => 0,
            'issueDate' => '2026-10-01', 'dueDate' => '2026-11-01', 'status' => 'unpaid',
            'desc' => ['ar' => 'دفعة', 'en' => 'Payment'], 'poRef' => 'PO-77',
        ])->assertCreated()->assertJsonPath('desc.en', 'Payment')->assertJsonPath('poRef', 'PO-77');

        $id = $res->json('id');
        $this->assertSame('PO-77', Invoice::find($id)->meta['poRef']);

        $this->api('PUT', "/erp/api/invoices/$id", ['paid' => 1150, 'status' => 'paid'])->assertOk()->assertJsonPath('status', 'paid');
        $this->api('DELETE', "/erp/api/invoices/$id")->assertOk();
        $this->assertDatabaseMissing('invoices', ['id' => $id]);
        $this->assertDatabaseHas('activity_log', ['action' => 'create', 'subject_type' => 'invoices']);
    }

    public function test_role_permissions_on_pages_and_api(): void
    {
        $editor = $this->staff('editor');   // website editor
        $this->actingAs($editor)->get('/erp/invoices')->assertForbidden();
        $this->api('POST', '/erp/api/invoices', ['number' => 'X'])->assertForbidden();
        $this->api('GET', '/erp/api/employees')->assertForbidden();          // salaries are HR-only
        $this->api('GET', '/erp/api/projects')->assertOk();                  // website projects → CMS
        $this->api('PUT', '/erp/api/services/solar', ['icon' => 'fa-solid fa-sun'])->assertOk();

        $pm = $this->staff('manager');
        $this->actingAs($pm)->api('GET', '/erp/api/invoices')->assertOk();   // read via finance read-group
        $this->api('DELETE', '/erp/api/invoices/1')->assertForbidden();      // …but not write
    }

    public function test_site_engineer_and_worker_accounts(): void
    {
        foreach (['site@ultra-progress.com' => 'site123', 'worker@ultra-progress.com' => 'worker123'] as $email => $pass) {
            $this->post('/erp/login', ['email' => $email, 'password' => $pass])->assertRedirect('/erp/dashboard');
            $this->post('/erp/logout');
        }

        $this->actingAs($this->staff('engineer'));
        foreach (['dashboard', 'projects', 'tasks', 'daily-reports', 'rfi', 'submittals', 'drawings', 'qaqc', 'safety', 'timesheets', 'notifications'] as $page) {
            $this->get("/erp/$page")->assertOk();
        }
        $this->get('/erp/invoices')->assertForbidden();
        $this->get('/erp/employees')->assertForbidden();

        $this->actingAs($this->staff('worker'));
        foreach (['dashboard', 'tasks', 'daily-reports', 'safety', 'timesheets', 'notifications'] as $page) {
            $this->get("/erp/$page")->assertOk();
        }
        foreach (['projects', 'invoices', 'employees', 'payroll', 'crm', 'cms-home', 'users'] as $page) {
            $this->get("/erp/$page")->assertForbidden();
        }
        $this->api('GET', '/erp/api/invoices')->assertForbidden();
        $emp = $this->api('GET', '/erp/api/employees')->assertOk()->json(0);   // names for timesheets…
        $this->assertArrayHasKey('name', $emp);
        $this->assertArrayNotHasKey('salary', $emp);                          // …but no salaries / iqama
        $this->assertArrayNotHasKey('iqamaNumber', $emp);
        $this->assertArrayHasKey('salary', $this->actingAs($this->staff('hr'))->api('GET', '/erp/api/employees')->json(0));

        $this->actingAs($this->staff('worker'));
        $this->api('POST', '/erp/api/tasks', ['title' => ['ar' => 'مهمة', 'en' => 'Task'], 'jobId' => Project::first()->id, 'status' => 'todo'])->assertCreated();
    }

    public function test_settings_bridge_round_trip(): void
    {
        $this->actingAs($this->staff('editor'));
        $settings = $this->api('GET', '/erp/api/settings')->assertOk()->json();
        $settings['phone'] = '+966 50 111 2222';
        $settings['hero']['title']['ar'] = 'عنوان *جديد*';
        $this->api('PUT', '/erp/api/settings/value', ['value' => $settings])->assertOk();

        $this->assertSame('+966 50 111 2222', Setting::read('contact.phone'));
        $this->assertSame('عنوان *جديد*', Setting::read('hero.title.ar'));
        // Sprint 21: `/` is the SaaS landing; company boot data is on /company.
        $this->get('/company')->assertSee('+966 50 111 2222', false);   // footer/boot data of the live site

        $this->api('PUT', '/erp/api/company/value', ['value' => ['vatRate' => 15]])->assertForbidden();   // company = System settings module
    }

    public function test_reorder_and_slug_keys(): void
    {
        $this->actingAs($this->staff());
        $ids = Service::orderBy('sort')->pluck('slug')->reverse()->values()->all();
        $this->api('POST', '/erp/api/services/order', ['ids' => $ids])->assertOk();
        $this->assertSame($ids, Service::orderBy('sort')->pluck('slug')->all());
    }

    public function test_nested_milestones_are_synced(): void
    {
        $this->actingAs($this->staff('manager'));
        $project = Project::where('code', 'UPC-26-014')->first();
        $this->api('PUT', "/erp/api/jobs/{$project->id}", ['milestones' => [
            ['title' => ['ar' => 'أ', 'en' => 'A'], 'date' => '2026-12-01', 'done' => true],
            ['title' => ['ar' => 'ب', 'en' => 'B'], 'date' => '2027-01-01', 'done' => false],
        ]])->assertOk()->assertJsonCount(2, 'milestones')->assertJsonPath('milestones.1.title.en', 'B');
    }

    public function test_data_url_uploads_are_stored_and_bad_types_dropped(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->staff());
        $png = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $res = $this->api('POST', '/erp/api/documents', ['title' => 'Plan', 'category' => 'drawing', 'file' => $png])->assertCreated();
        $path = $res->json('file');
        $this->assertStringStartsWith('erp/files/uploads/tenant-', $path);
        Storage::disk('local')->assertExists(substr($path, strlen('erp/files/')));

        $exe = 'data:application/x-msdownload;base64,'.base64_encode('MZ');
        $this->api('POST', '/erp/api/documents', ['title' => 'Bad', 'file' => $exe])->assertStatus(422);
    }

    public function test_attendance_office_and_project_sites(): void
    {
        $this->actingAs($this->staff('hr'));
        $emp = \App\Models\Employee::first();
        $date = '2030-01-15';

        // check-in at the office ('office' = no project) → stored as NULL, read back as 'office'
        $rec = $this->api('POST', '/erp/api/attendance', ['employeeId' => $emp->id, 'date' => $date, 'site' => 'office', 'checkIn' => '10:11', 'status' => 'late'])
            ->assertCreated()->assertJsonPath('site', 'office')->json();
        $this->assertDatabaseHas('attendances', ['id' => $rec['id'], 'project_id' => null]);

        // check-out update with the same 'office' keyword
        $this->api('PUT', "/erp/api/attendance/{$rec['id']}", ['checkOut' => '17:05', 'site' => 'office'])->assertOk()->assertJsonPath('site', 'office');

        // moved to a project site
        $project = Project::first();
        $this->api('PUT', "/erp/api/attendance/{$rec['id']}", ['site' => $project->id])->assertOk()->assertJsonPath('site', $project->id);

        // any other non-numeric value in a FK never reaches SQL
        $this->actingAs($this->staff('manager'));
        $this->api('POST', '/erp/api/tasks', ['title' => 'T', 'jobId' => 'not-a-number'])->assertStatus(422);
    }

    public function test_system_tools(): void
    {
        $this->actingAs($this->staff());
        $this->api('GET', '/erp/system/stats')->assertOk()->assertJsonStructure(['tables', 'records', 'uploads']);
        $this->get('/erp/system/backup')->assertStatus(405);
        $this->api('POST', '/erp/system/backup', ['password' => 'wrong', 'confirm' => 'BACKUP'])->assertStatus(422);
        $this->call('POST', '/erp/system/backup', ['password' => 'admin123', 'confirm' => 'BACKUP'])->assertOk()->assertDownload();
        $this->api('POST', '/erp/system/reset-site', ['password' => 'admin123', 'confirm' => 'RESET'])->assertOk();

        $this->actingAs($this->staff('sales'))->api('POST', '/erp/system/backup', ['password' => 'sales123', 'confirm' => 'BACKUP'])->assertForbidden();
    }

    public function test_impersonation_requires_permission_and_portal_access(): void
    {
        $client = $this->client();
        $this->actingAs($this->staff('hr'))->post("/erp/impersonate/{$client->id}", ['password' => 'hr123', 'confirm' => 'IMPERSONATE'])->assertForbidden();
        $this->actingAs($this->staff())->post("/erp/impersonate/{$client->id}", ['password' => 'admin123', 'confirm' => 'IMPERSONATE', 'to' => 'project?id=1'])->assertRedirect(url('portal/project?id=1'));
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertDatabaseHas('activity_log', ['action' => 'impersonate', 'subject_id' => $client->id]);
    }
}
