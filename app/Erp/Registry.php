<?php

namespace App\Erp;

use App\Models;

/**
 * Resource registry — maps every UI collection (the names used by UPC.store in
 * the front-end) to its Eloquent model. This is the ONLY place where UI field
 * names meet database columns.
 *
 * Definition keys:
 *  model    Eloquent class
 *  module   ERP module key required to WRITE (and to read, unless `read` says otherwise)
 *  read     'staff' = any signed-in staff can read (reference data) | module key | null (= module)
 *  key      column exposed as the UI `id` (default 'id'; 'slug' for website content)
 *  map      [uiField => column] — anything not listed: camelCase → snake_case if the column exists, else stored in `meta`
 *  lookups  [uiField => [column, Model, matchColumn]] — UI sends a slug / code, DB stores the FK
 *  nested   [uiField => [relation, [uiField => column], orderColumn]] — child rows saved with the parent
 *  hidden   columns never sent to the browser
 *  computed [uiField => fn(Model): mixed] — read-only values for the UI
 *  nullAs   [uiField => 'value'] — UI keyword stored as NULL in a FK column (e.g. attendance site 'office')
 *  order    default ordering [column, direction]
 */
class Registry
{
    public static function all(): array
    {
        return [
            // ───────────── Website content (CMS) ─────────────
            'projects' => ['model' => Models\PortfolioProject::class, 'module' => 'cms-projects', 'read' => 'staff', 'key' => 'slug',
                'map' => ['desc' => 'description'],
                'lookups' => ['category' => ['category_id', Models\Category::class, 'slug']],
                'nested' => ['images' => ['images', ['@value' => 'path'], 'sort']],
                'order' => ['sort', 'asc']],
            'categories' => ['model' => Models\Category::class, 'module' => 'cms-projects', 'read' => 'staff', 'key' => 'slug', 'map' => ['label' => 'name'], 'order' => ['sort', 'asc']],
            'services' => ['model' => Models\Service::class, 'module' => 'cms-services', 'read' => 'staff', 'key' => 'slug', 'order' => ['sort', 'asc']],
            'partners' => ['model' => Models\Partner::class, 'module' => 'cms-partners', 'read' => 'staff', 'order' => ['sort', 'asc']],
            'certificates' => ['model' => Models\Certificate::class, 'module' => 'cms-certificates', 'read' => 'staff', 'key' => 'slug', 'order' => ['sort', 'asc']],
            'records' => ['model' => Models\TrackRecord::class, 'module' => 'cms-records', 'read' => 'staff', 'order' => ['sort', 'asc']],
            'equipment' => ['model' => Models\Equipment::class, 'module' => 'cms-equipment', 'read' => 'staff', 'map' => ['qty' => 'qty_label'], 'order' => ['sort', 'asc']],
            'media' => ['model' => Models\Media::class, 'module' => 'cms-media', 'read' => 'staff', 'map' => ['src' => 'path'], 'order' => ['id', 'desc']],
            'inquiries' => ['model' => Models\Inquiry::class, 'module' => 'inquiries', 'map' => ['date' => 'created_at'], 'order' => ['id', 'desc']],

            // ───────────── Clients & projects ─────────────
            'clients' => ['model' => Models\Client::class, 'module' => 'clients', 'read' => 'staff',
                'map' => ['nameAr' => 'name_ar', 'contact' => 'contact_person', 'portal' => 'portal_access'],
                'hidden' => ['password', 'remember_token'], 'order' => ['name', 'asc']],
            'jobs' => ['model' => Models\Project::class, 'module' => 'projects', 'read' => 'staff',
                'map' => ['value' => 'contract_value', 'start' => 'start_date', 'end' => 'end_date', 'manager' => 'manager_id', 'engineer' => 'engineer_id', 'sitePortfolioId' => 'portfolio_project_id'],
                'nested' => [
                    'milestones' => ['milestones', ['title' => 'title', 'date' => 'date', 'done' => 'done'], 'sort'],
                    'updates' => ['updates', ['text' => 'body', 'images' => 'images', 'date' => 'date'], null],
                ],
                'order' => ['id', 'desc']],
            'documents' => ['model' => Models\Document::class, 'module' => 'documents', 'map' => ['jobId' => 'project_id', 'file' => 'path'], 'order' => ['date', 'desc']],
            'clientRequests' => ['model' => Models\ClientRequest::class, 'module' => 'client-requests', 'read' => 'staff',
                'map' => ['jobId' => 'project_id', 'date' => 'created_at'],
                'nested' => ['replies' => ['replies', ['by' => 'author_type', 'name' => 'author_name', 'text' => 'body', 'date' => 'created_at'], null]],
                'order' => ['id', 'desc']],

            // ───────────── Site operations ─────────────
            'tasks' => ['model' => Models\Task::class, 'module' => 'tasks', 'read' => 'staff', 'map' => ['jobId' => 'project_id', 'assignee' => 'assignee_id', 'due' => 'due_date'], 'order' => ['id', 'desc']],
            'dailyReports' => ['model' => Models\DailyReport::class, 'module' => 'daily-reports', 'map' => ['jobId' => 'project_id', 'engineer' => 'engineer_id'], 'order' => ['date', 'desc']],
            'rfis' => ['model' => Models\Rfi::class, 'module' => 'rfi', 'map' => ['jobId' => 'project_id', 'to' => 'addressed_to', 'due' => 'due_date'], 'order' => ['id', 'desc']],
            'submittals' => ['model' => Models\Submittal::class, 'module' => 'submittals', 'map' => ['jobId' => 'project_id', 'rev' => 'revision', 'file' => 'path'], 'order' => ['id', 'desc']],
            'drawings' => ['model' => Models\Drawing::class, 'module' => 'drawings', 'map' => ['jobId' => 'project_id', 'rev' => 'revision', 'file' => 'path'], 'order' => ['id', 'desc']],
            'qaqc' => ['model' => Models\QualityRecord::class, 'module' => 'qaqc', 'map' => ['jobId' => 'project_id', 'inspector' => 'inspector_id'], 'order' => ['id', 'desc']],
            'safety' => ['model' => Models\SafetyRecord::class, 'module' => 'safety', 'map' => ['jobId' => 'project_id'], 'order' => ['id', 'desc']],
            'meetings' => ['model' => Models\Meeting::class, 'module' => 'meetings', 'map' => ['jobId' => 'project_id'], 'order' => ['date', 'desc']],

            // ───────────── CRM ─────────────
            'crmCompanies' => ['model' => Models\CrmCompany::class, 'module' => 'crm-companies', 'read' => 'crm', 'order' => ['name', 'asc']],
            'crmContacts' => ['model' => Models\CrmContact::class, 'module' => 'crm-contacts', 'read' => 'crm', 'map' => ['companyId' => 'crm_company_id', 'title' => 'job_title'],
                'computed' => ['company' => fn ($m) => $m->company?->name], 'with' => ['company:id,name'], 'order' => ['id', 'asc']],
            'crmLeads' => ['model' => Models\CrmLead::class, 'module' => 'crm-leads', 'read' => 'crm', 'map' => ['owner' => 'owner_id'], 'order' => ['id', 'desc']],
            'deals' => ['model' => Models\Deal::class, 'module' => 'crm-pipeline', 'read' => 'crm', 'map' => ['owner' => 'owner_id', 'close' => 'close_date'], 'order' => ['sort', 'asc']],
            'activities' => ['model' => Models\Activity::class, 'module' => 'crm-activities', 'read' => 'crm', 'map' => ['related' => 'deal_id', 'owner' => 'owner_id'], 'order' => ['date', 'desc']],
            'quotations' => ['model' => Models\Quotation::class, 'module' => 'quotations', 'read' => 'crm', 'map' => ['client' => 'client_name'], 'order' => ['id', 'desc']],

            // ───────────── Finance & procurement ─────────────
            'invoices' => ['model' => Models\Invoice::class, 'module' => 'invoices', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'desc' => 'description'], 'order' => ['issue_date', 'desc']],
            'payments' => ['model' => Models\Payment::class, 'module' => 'payments', 'read' => 'finance', 'order' => ['date', 'desc']],
            'expenses' => ['model' => Models\Expense::class, 'module' => 'expenses', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'desc' => 'description'], 'order' => ['date', 'desc']],
            'contracts' => ['model' => Models\Contract::class, 'module' => 'contracts', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'start' => 'start_date', 'end' => 'end_date', 'retention' => 'retention_percent'], 'order' => ['id', 'desc']],
            'suppliers' => ['model' => Models\Supplier::class, 'module' => 'suppliers', 'read' => 'staff', 'map' => ['contact' => 'contact_person'], 'order' => ['name', 'asc']],
            'purchaseOrders' => ['model' => Models\PurchaseOrder::class, 'module' => 'purchase-orders', 'map' => ['jobId' => 'project_id', 'desc' => 'description', 'delivery' => 'delivery_date'], 'order' => ['date', 'desc']],
            'inventory' => ['model' => Models\InventoryItem::class, 'module' => 'inventory', 'read' => 'staff', 'map' => ['min' => 'min_qty'], 'order' => ['name', 'asc']],
            'stockMoves' => ['model' => Models\StockMovement::class, 'module' => 'inventory', 'map' => ['itemId' => 'inventory_item_id', 'jobId' => 'project_id'], 'order' => ['id', 'desc']],
            'fleet' => ['model' => Models\Equipment::class, 'module' => 'fleet', 'read' => 'staff', 'map' => ['nextService' => 'next_service'], 'order' => ['sort', 'asc']],

            // ───────────── HR ─────────────
            // readers outside HR/payroll (e.g. timesheets) get the directory fields only — no salary / iqama / phone
            'employees' => ['model' => Models\Employee::class, 'module' => 'employees', 'read' => 'hr', 'map' => ['nameEn' => 'name_en', 'dept' => 'department'], 'order' => ['code', 'asc'],
                'limited' => ['full' => ['employees', 'payroll', 'attendance', 'leaves'], 'fields' => ['id', 'code', 'name', 'nameEn', 'dept', 'position', 'status']]],
            // site = 'office' (no project) or a project id
            'attendance' => ['model' => Models\Attendance::class, 'module' => 'attendance', 'read' => 'hr', 'map' => ['site' => 'project_id'], 'nullAs' => ['site' => 'office'], 'order' => ['date', 'desc']],
            'leaves' => ['model' => Models\LeaveRequest::class, 'module' => 'leaves', 'read' => 'hr', 'map' => ['from' => 'from_date', 'to' => 'to_date'], 'order' => ['id', 'desc']],
            'payroll' => ['model' => Models\PayrollRun::class, 'module' => 'payroll', 'map' => ['employees' => 'employees_count'], 'order' => ['month', 'desc']],
            'timesheets' => ['model' => Models\Timesheet::class, 'module' => 'timesheets', 'read' => 'hr', 'map' => ['week' => 'week_start', 'jobId' => 'project_id'], 'order' => ['week_start', 'desc']],

            // ───────────── System ─────────────
            'users' => ['model' => Models\User::class, 'module' => 'users', 'read' => 'staff',
                'lookups' => ['role' => ['role_id', Models\Role::class, 'slug']],
                'map' => ['lastLogin' => 'last_login_at'],
                'hidden' => ['password', 'remember_token', 'email_verified_at'], 'order' => ['id', 'asc']],
            'roles' => ['model' => Models\Role::class, 'module' => 'roles', 'read' => 'staff', 'key' => 'slug', 'order' => ['id', 'asc']],
            'notifications' => ['model' => Models\AppNotification::class, 'module' => 'notifications', 'read' => 'staff',
                'map' => ['date' => 'created_at', 'to' => 'role_slug'],
                'computed' => ['read' => fn ($m) => $m->read_at !== null], 'order' => ['id', 'desc']],
            'auditLog' => ['model' => Models\ActivityLog::class, 'module' => 'audit',
                'map' => ['at' => 'created_at', 'coll' => 'subject_type', 'recId' => 'subject_id'],
                'computed' => ['user' => fn ($m) => $m->user?->name ?? 'system'], 'with' => ['user:id,name'], 'readonly' => true, 'order' => ['id', 'desc']],
        ];
    }

    /** UI keys stored in the `settings` table (handled by SettingsBridge, not by models). */
    public const SETTINGS = ['settings', 'values', 'whyUs', 'timeline', 'solar', 'gallery', 'company'];

    public static function get(string $resource): ?array
    {
        return static::all()[$resource] ?? null;
    }
}
