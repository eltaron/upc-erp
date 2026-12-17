<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\Contract;
use App\Models\DailyReport;
use App\Models\Deal;
use App\Models\Document;
use App\Models\Drawing;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\QualityRecord;
use App\Models\Quotation;
use App\Models\Rfi;
use App\Models\SafetyRecord;
use App\Models\Submittal;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\Timesheet;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;

/**
 * DEMO operational data (clients from the brochure track record; amounts,
 * employees and documents are illustrative). Run only in local/staging.
 */
class ErpDemoSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $d = $this->data('erp');
        $u = fn ($k) => $this->idOf('user', $k);
        $p = fn ($k) => $this->idOf('project', $k);
        $c = fn ($k) => $this->idOf('client', $k);

        foreach ($d['clients'] as $r) {
            $client = Client::updateOrCreate(['name' => $r['name']], [
                'name_ar' => $r['nameAr'] ?? null, 'type' => $r['type'], 'contact_person' => $r['contact'] ?? null,
                'email' => $r['email'] ?: null, 'password' => $r['password'] ?: null, 'phone' => $r['phone'] ?: null,
                'city' => $r['city'] ?? null, 'portal_access' => (bool) $r['portal'], 'status' => $r['status'],
            ]);
            $this->remember('client', $r['id'], $client->id);
        }

        foreach ($d['jobs'] as $r) {
            $project = Project::updateOrCreate(['code' => $r['code']], [
                'title' => $r['title'], 'client_id' => $c($r['clientId'] ?? null), 'client_name' => $r['clientName'] ?? null,
                'portfolio_project_id' => $this->idOf('portfolio', $r['sitePortfolioId'] ?? null),
                'location' => $r['location'], 'scope' => $r['scope'], 'contract_value' => $r['value'], 'cost' => $r['cost'],
                'progress' => $r['progress'], 'status' => $r['status'], 'start_date' => $r['start'], 'end_date' => $r['end'],
                'manager_id' => $u($r['manager']), 'engineer_id' => $u($r['engineer']), 'cover' => $r['cover'] ?? null,
            ]);
            $this->remember('project', $r['id'], $project->id);
            $project->milestones()->delete();
            foreach ($r['milestones'] as $i => $m) {
                $project->milestones()->create(['title' => $this->bi($m['title']), 'date' => $m['date'], 'done' => $m['done'], 'sort' => $i]);
            }
            $project->updates()->delete();
            foreach ($r['updates'] as $m) {
                $project->updates()->create(['body' => $m['text'], 'images' => $m['images'] ?? [], 'date' => $m['date'], 'user_id' => $u($r['manager'])]);
            }
        }

        foreach ($d['invoices'] as $r) {
            $inv = Invoice::updateOrCreate(['number' => $r['number']], [
                'client_id' => $c($r['clientId']), 'project_id' => $p($r['jobId']), 'description' => $r['desc'],
                'amount' => $r['amount'], 'vat' => $r['vat'], 'total' => $r['total'], 'paid' => $r['paid'],
                'issue_date' => $r['issueDate'], 'due_date' => $r['dueDate'], 'status' => $r['status'],
            ]);
            $this->remember('invoice', $r['id'], $inv->id);
        }
        foreach ($d['payments'] as $r) {
            Payment::updateOrCreate(['number' => $r['number']], ['invoice_id' => $this->idOf('invoice', $r['invoiceId']), 'client_id' => $c($r['clientId']), 'amount' => $r['amount'], 'method' => $r['method'], 'date' => $r['date']]);
        }
        foreach ($d['expenses'] as $r) {
            Expense::create(['date' => $r['date'], 'category' => $r['category'], 'description' => $r['desc'], 'amount' => $r['amount'], 'project_id' => $p($r['jobId']), 'status' => $r['status']]);
        }
        foreach ($d['contracts'] as $r) {
            Contract::updateOrCreate(['number' => $r['number']], ['title' => $r['title'], 'client_id' => $c($r['clientId']), 'project_id' => $p($r['jobId']), 'value' => $r['value'], 'retention_percent' => $r['retention'], 'start_date' => $r['start'], 'end_date' => $r['end'], 'status' => $r['status']]);
        }
        foreach ($d['documents'] as $r) {
            Document::create(['title' => $r['title'], 'category' => $r['category'], 'project_id' => $p($r['jobId']), 'client_id' => $c($r['clientId']), 'shared' => $r['shared'], 'path' => $r['file'] ?: null, 'size' => $r['size'], 'date' => $r['date']]);
        }
        foreach ($d['clientRequests'] as $r) {
            $req = ClientRequest::updateOrCreate(['number' => $r['number']], ['client_id' => $c($r['clientId']), 'project_id' => $p($r['jobId']), 'type' => $r['type'], 'subject' => $r['subject'], 'body' => $r['body'], 'priority' => $r['priority'], 'status' => $r['status'], 'created_at' => $r['date']]);
            $req->replies()->delete();
            foreach ($r['replies'] as $m) {
                $req->replies()->create(['author_type' => $m['by'], 'author_name' => $m['name'], 'body' => $m['text'], 'created_at' => $m['date']]);
            }
        }

        // HR
        foreach ($d['employees'] as $r) {
            $e = Employee::updateOrCreate(['code' => $r['code']], ['name' => $r['name'], 'name_en' => $r['nameEn'], 'department' => $r['dept'], 'position' => $r['position'], 'salary' => $r['salary'], 'housing' => $r['housing'], 'transport' => $r['transport'], 'nationality' => $r['nationality'], 'hire_date' => $r['hireDate'], 'phone' => $r['phone'], 'iqama_expiry' => $r['iqamaExpiry'], 'status' => $r['status']]);
            $this->remember('employee', $r['id'], $e->id);
        }
        foreach ($d['attendance'] as $r) {
            Attendance::updateOrCreate(['employee_id' => $this->idOf('employee', $r['employeeId']), 'date' => $r['date']], ['check_in' => $r['checkIn'] ?: null, 'check_out' => $r['checkOut'] ?: null, 'status' => $r['status'], 'project_id' => $p($r['site'])]);
        }
        foreach ($d['leaves'] as $r) {
            LeaveRequest::create(['employee_id' => $this->idOf('employee', $r['employeeId']), 'type' => $r['type'], 'from_date' => $r['from'], 'to_date' => $r['to'], 'days' => $r['days'], 'status' => $r['status'], 'reason' => $r['reason']]);
        }
        foreach ($d['payroll'] as $r) {
            PayrollRun::updateOrCreate(['month' => $r['month']], ['gross' => $r['gross'], 'deductions' => $r['deductions'], 'net' => $r['gross'] - $r['deductions'], 'status' => $r['status']]);
        }
        foreach ($d['timesheets'] as $r) {
            Timesheet::create(['employee_id' => $this->idOf('employee', $r['employeeId']), 'week_start' => $r['week'], 'project_id' => $p($r['jobId']), 'hours' => $r['hours'], 'overtime' => $r['overtime'], 'status' => $r['status']]);
        }

        // Procurement & stock
        foreach ($d['suppliers'] as $r) {
            $s = Supplier::create(['name' => $r['name'], 'category' => $r['category'], 'contact_person' => $r['contact'], 'phone' => $r['phone'], 'email' => $r['email'] ?: null, 'rating' => $r['rating'], 'status' => $r['status']]);
            $this->remember('supplier', $r['id'], $s->id);
        }
        foreach ($d['purchaseOrders'] as $r) {
            PurchaseOrder::updateOrCreate(['number' => $r['number']], ['supplier_id' => $this->idOf('supplier', $r['supplierId']), 'project_id' => $p($r['jobId']), 'description' => $r['desc'], 'amount' => $r['amount'], 'date' => $r['date'], 'delivery_date' => $r['delivery'], 'status' => $r['status']]);
        }
        foreach ($d['inventory'] as $r) {
            InventoryItem::updateOrCreate(['sku' => $r['sku']], ['name' => $r['name'], 'category' => $r['category'], 'unit' => $r['unit'], 'qty' => $r['qty'], 'min_qty' => $r['min'], 'cost' => $r['cost'], 'warehouse' => $r['warehouse']]);
        }

        // Site operations
        foreach ($d['tasks'] as $r) {
            Task::create(['title' => $r['title'], 'project_id' => $p($r['jobId']), 'assignee_id' => $u($r['assignee']), 'due_date' => $r['due'], 'priority' => $r['priority'], 'status' => $r['status']]);
        }
        foreach ($d['dailyReports'] as $r) {
            DailyReport::create(['date' => $r['date'], 'project_id' => $p($r['jobId']), 'engineer_id' => $u($r['engineer']), 'manpower' => $r['manpower'], 'weather' => $r['weather'], 'work' => $r['work'], 'issues' => $r['issues'], 'progress' => $r['progress']]);
        }
        foreach ($d['rfis'] as $r) {
            Rfi::create(['number' => $r['number'], 'project_id' => $p($r['jobId']), 'subject' => $r['subject'], 'addressed_to' => $r['to'], 'date' => $r['date'], 'due_date' => $r['due'], 'status' => $r['status']]);
        }
        foreach ($d['submittals'] as $r) {
            Submittal::create(['number' => $r['number'], 'project_id' => $p($r['jobId']), 'title' => $r['title'], 'revision' => $r['rev'], 'date' => $r['date'], 'status' => $r['status']]);
        }
        foreach ($d['drawings'] as $r) {
            Drawing::create(['number' => $r['number'], 'project_id' => $p($r['jobId']), 'title' => $r['title'], 'revision' => $r['rev'], 'discipline' => $r['discipline'], 'status' => $r['status'], 'path' => $r['file'] ?: null]);
        }
        foreach ($d['qaqc'] as $r) {
            QualityRecord::create(['number' => $r['number'], 'project_id' => $p($r['jobId']), 'type' => $r['type'], 'title' => $r['title'], 'date' => $r['date'], 'result' => $r['result'], 'inspector_id' => $u($r['inspector'])]);
        }
        foreach ($d['safety'] as $r) {
            SafetyRecord::create(['number' => $r['number'], 'project_id' => $p($r['jobId']), 'type' => $r['type'], 'title' => $r['title'], 'date' => $r['date'], 'severity' => $r['severity'], 'status' => $r['status']]);
        }
        foreach ($d['meetings'] as $r) {
            Meeting::create(['title' => $r['title'], 'project_id' => $p($r['jobId']), 'date' => $r['date'], 'time' => $r['time'], 'place' => $r['place'], 'attendees' => $r['attendees'], 'status' => $r['status']]);
        }

        // CRM pipeline (contacts / leads come from CrmSeeder)
        foreach ($d['deals'] as $r) {
            $deal = Deal::create(['title' => $r['title'], 'company' => $r['company'], 'value' => $r['value'], 'stage' => $r['stage'], 'probability' => $r['probability'], 'owner_id' => $u($r['owner']), 'close_date' => $r['close'], 'source' => $r['source']]);
            $this->remember('deal', $r['id'], $deal->id);
        }
        foreach ($d['activities'] as $r) {
            Activity::create(['type' => $r['type'], 'subject' => $r['subject'], 'deal_id' => $this->idOf('deal', $r['related']), 'owner_id' => $u($r['owner']), 'date' => $r['date'], 'done' => $r['done']]);
        }
        foreach ($d['quotations'] as $r) {
            Quotation::updateOrCreate(['number' => $r['number']], ['client_name' => $r['client'], 'subject' => $r['subject'], 'amount' => $r['amount'], 'date' => $r['date'], 'valid_until' => $r['validUntil'], 'status' => $r['status']]);
        }

        foreach ($d['notifications'] as $r) {
            AppNotification::create(['icon' => $r['icon'], 'title' => $r['title'], 'link' => $r['link'], 'role_slug' => $r['to'] ?: null, 'read_at' => $r['read'] ? now() : null, 'created_at' => $r['date']]);
        }
    }
}
