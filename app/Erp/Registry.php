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
                'limited' => ['full' => ['clients', 'finance'], 'fields' => ['id','name','nameAr','contact','phone','email','city','type','status','portal']],
                'map' => ['nameAr' => 'name_ar', 'contact' => 'contact_person', 'portal' => 'portal_access'],
                'hidden' => ['password', 'remember_token'], 'order' => ['name', 'asc']],
            'jobs' => ['model' => Models\Project::class, 'module' => 'projects', 'read' => 'staff',
                'limited' => ['full' => ['projects','finance','contracts'], 'fields' => ['id','code','title','clientId','clientName','location','scope','progress','status','start','end','manager','engineer','cover','sitePortfolioId']],
                'map' => ['value' => 'contract_value', 'start' => 'start_date', 'end' => 'end_date', 'manager' => 'manager_id', 'engineer' => 'engineer_id', 'sitePortfolioId' => 'portfolio_project_id'],
                'nested' => [
                    'milestones' => ['milestones', ['title' => 'title', 'date' => 'date', 'done' => 'done'], 'sort'],
                    'updates' => ['updates', ['text' => 'body', 'images' => 'images', 'date' => 'date'], null],
                ],
                'order' => ['id', 'desc']],
            'documents' => ['model' => Models\Document::class, 'module' => 'documents', 'map' => ['jobId' => 'project_id', 'file' => 'path', 'sharedAll' => 'shared_all'], 'order' => ['date', 'desc']],
            'clientRequests' => ['model' => Models\ClientRequest::class, 'module' => 'client-requests', 'read' => 'staff',
                'map' => ['jobId' => 'project_id', 'date' => 'created_at'],
                'nested' => ['replies' => ['replies', ['by' => 'author_type', 'name' => 'author_name', 'text' => 'body', 'date' => 'created_at'], null]],
                'order' => ['id', 'desc']],

            // ───────────── Site operations ─────────────
            'tasks' => ['model' => Models\Task::class, 'module' => 'tasks', 'read' => 'staff',
                'map' => ['jobId' => 'project_id', 'assignee' => 'assignee_id', 'due' => 'due_date', 'employeeId' => 'employee_id', 'crewId' => 'crew_id', 'completionNotes' => 'completion_notes', 'completedAt' => 'completed_at'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name, 'crewName' => fn ($m) => $m->crew?->name],
                'with' => ['employee:id,name', 'crew:id,name'], 'order' => ['id', 'desc']],
            'dailyReports' => ['model' => Models\DailyReport::class, 'module' => 'daily-reports',
                'map' => ['jobId' => 'project_id', 'engineer' => 'engineer_id', 'workforceBreakdown' => 'workforce_breakdown', 'safetyNotes' => 'safety_notes'],
                'order' => ['date', 'desc']],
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
            'activities' => ['model' => Models\Activity::class, 'module' => 'crm-activities', 'read' => 'crm', 'map' => ['related' => 'deal_id', 'owner' => 'owner_id', 'leadId' => 'crm_lead_id', 'clientId' => 'client_id', 'contactId' => 'crm_contact_id', 'completedAt' => 'completed_at'],
                'computed' => ['overdue' => fn ($m) => ! $m->done && $m->date && $m->date->lt(now()->startOfDay())], 'order' => ['date', 'desc']],
            'dealStageHistory' => ['model' => Models\DealStageHistory::class, 'module' => 'crm-pipeline', 'read' => 'crm', 'map' => ['dealId' => 'deal_id', 'from' => 'from_stage', 'to' => 'to_stage'], 'readonly' => true, 'order' => ['id', 'desc']],
            'quotations' => ['model' => Models\Quotation::class, 'module' => 'quotations', 'read' => 'crm', 'map' => ['client' => 'client_name'],
                'nested' => ['items' => ['items', ['description' => 'description', 'qty' => 'qty', 'unit' => 'unit', 'unitPrice' => 'unit_price', 'discount' => 'discount', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total'], 'sort']], 'order' => ['id', 'desc']],
            'quotationItems' => ['model' => Models\QuotationItem::class, 'module' => 'quotations', 'read' => 'crm', 'map' => ['quotationId' => 'quotation_id', 'unitPrice' => 'unit_price', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total'], 'order' => ['sort', 'asc']],

            // ───────────── Finance & procurement ─────────────
            'invoices' => ['model' => Models\Invoice::class, 'module' => 'invoices', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'desc' => 'description'],
                'nested' => ['items' => ['items', ['description' => 'description', 'qty' => 'qty', 'unit' => 'unit', 'unitPrice' => 'unit_price', 'discount' => 'discount', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total'], 'sort']], 'order' => ['issue_date', 'desc']],
            'invoiceItems' => ['model' => Models\InvoiceItem::class, 'module' => 'invoices', 'read' => 'finance', 'map' => ['invoiceId' => 'invoice_id', 'unitPrice' => 'unit_price', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total'], 'order' => ['sort', 'asc']],
            'payments' => ['model' => Models\Payment::class, 'module' => 'payments', 'read' => 'finance', 'order' => ['date', 'desc']],
            'expenses' => ['model' => Models\Expense::class, 'module' => 'expenses', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'desc' => 'description', 'supplierId' => 'supplier_id', 'paidAmount' => 'paid_amount'],
                'computed' => ['balance' => fn ($m) => round((float) $m->amount - (float) $m->paid_amount, 2)], 'order' => ['date', 'desc']],
            'contracts' => ['model' => Models\Contract::class, 'module' => 'contracts', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'start' => 'start_date', 'end' => 'end_date', 'retention' => 'retention_percent'],
                'computed' => ['approvedVariations' => fn ($m) => $m->approvedVariationsTotal(), 'revisedValue' => fn ($m) => $m->revisedValue()], 'order' => ['id', 'desc']],
            'suppliers' => ['model' => Models\Supplier::class, 'module' => 'suppliers', 'read' => 'staff', 'map' => ['contact' => 'contact_person'],
                'limited' => ['full' => ['suppliers','purchase-orders','finance'], 'fields' => ['id','name','category','contact','status']],
                'computed' => ['openBalance' => fn ($m) => $m->openBalance()], 'order' => ['name', 'asc']],
            'supplierPayments' => ['model' => Models\SupplierPayment::class, 'module' => 'payments', 'read' => 'finance', 'map' => ['supplierId' => 'supplier_id', 'purchaseOrderId' => 'purchase_order_id', 'expenseId' => 'expense_id'],
                'computed' => ['supplierName' => fn ($m) => $m->supplier?->name], 'with' => ['supplier:id,name'], 'order' => ['date', 'desc']],
            'purchaseOrders' => ['model' => Models\PurchaseOrder::class, 'module' => 'purchase-orders', 'map' => ['jobId' => 'project_id', 'desc' => 'description', 'delivery' => 'delivery_date'],
                'nested' => ['items' => ['items', ['description' => 'description', 'qty' => 'qty', 'unit' => 'unit', 'unitPrice' => 'unit_price', 'discount' => 'discount', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total', 'inventoryItemId' => 'inventory_item_id', 'receivedQty' => 'received_qty'], 'sort']],
                'computed' => ['paidAmount' => fn ($m) => round((float) $m->paid_amount, 2), 'balance' => fn ($m) => $m->balance(), 'effectiveTotal' => fn ($m) => $m->effectiveTotal()],
                'order' => ['date', 'desc']],
            'purchaseOrderItems' => ['model' => Models\PurchaseOrderItem::class, 'module' => 'purchase-orders', 'map' => ['purchaseOrderId' => 'purchase_order_id', 'unitPrice' => 'unit_price', 'taxRate' => 'tax_rate', 'taxAmount' => 'tax_amount', 'lineTotal' => 'line_total', 'inventoryItemId' => 'inventory_item_id', 'receivedQty' => 'received_qty'], 'order' => ['sort', 'asc']],
            'inventory' => ['model' => Models\InventoryItem::class, 'module' => 'inventory', 'read' => 'staff', 'map' => ['min' => 'min_qty', 'warehouseId' => 'warehouse_id'], 'order' => ['name', 'asc'],
                'limited' => ['full' => ['inventory','purchase-orders','finance'], 'fields' => ['id','sku','name','category','unit','qty','min','warehouse','warehouseId']]],
            'warehouses' => ['model' => Models\Warehouse::class, 'module' => 'inventory', 'read' => 'staff', 'order' => ['name', 'asc']],
            'stockMoves' => ['model' => Models\StockMovement::class, 'module' => 'inventory', 'map' => ['itemId' => 'inventory_item_id', 'jobId' => 'project_id', 'warehouseId' => 'warehouse_id', 'purchaseOrderItemId' => 'purchase_order_item_id'], 'order' => ['id', 'desc']],
            'fleet' => ['model' => Models\Equipment::class, 'module' => 'fleet', 'read' => 'staff', 'map' => ['nextService' => 'next_service'], 'order' => ['sort', 'asc']],

            // ───────────── Contracting depth ─────────────
            'boqItems' => ['model' => Models\BoqItem::class, 'module' => 'contracting-boq', 'read' => 'contracting', 'map' => ['jobId' => 'project_id', 'contractId' => 'contract_id', 'desc' => 'description'], 'order' => ['sort', 'asc']],
            'variationOrders' => ['model' => Models\VariationOrder::class, 'module' => 'contracting-variations', 'read' => 'contracting', 'map' => ['jobId' => 'project_id', 'contractId' => 'contract_id', 'submittedAt' => 'submitted_at', 'approvedAt' => 'approved_at', 'desc' => 'description'], 'order' => ['id', 'desc']],
            'subcontractors' => ['model' => Models\Subcontractor::class, 'module' => 'contracting-subcontractors', 'read' => 'contracting', 'map' => ['contact' => 'contact_person'], 'order' => ['name', 'asc']],
            'subcontractAgreements' => ['model' => Models\SubcontractAgreement::class, 'module' => 'contracting-subcontracts', 'read' => 'contracting', 'map' => ['jobId' => 'project_id', 'subcontractorId' => 'subcontractor_id', 'contractId' => 'contract_id', 'retention' => 'retention_percent', 'start' => 'start_date', 'end' => 'end_date'], 'order' => ['id', 'desc']],
            'progressCertificates' => ['model' => Models\ProgressCertificate::class, 'module' => 'contracting-certificates', 'read' => 'finance', 'map' => ['jobId' => 'project_id', 'contractId' => 'contract_id', 'subcontractAgreementId' => 'subcontract_agreement_id', 'periodStart' => 'period_start', 'periodEnd' => 'period_end', 'gross' => 'gross_amount', 'retention' => 'retention_percent', 'retentionAmount' => 'retention_amount', 'advanceRecovery' => 'advance_recovery', 'net' => 'net_amount', 'certifiedDate' => 'certified_date'], 'order' => ['id', 'desc']],

            // ───────────── Real estate ─────────────
            'developments' => ['model' => Models\Development::class, 'module' => 'real-estate-developments', 'read' => 'staff',
                'map' => ['nameAr' => 'name_ar', 'handover' => 'handover_date', 'desc' => 'description'],
                'computed' => ['unitsCount' => fn ($m) => $m->units()->count(),
                    'availableCount' => fn ($m) => $m->units()->where('status', 'available')->count()],
                'order' => ['id', 'desc']],
            'units' => ['model' => Models\Unit::class, 'module' => 'real-estate-units', 'read' => 'staff',
                'map' => ['developmentId' => 'development_id', 'area' => 'area_sqm', 'desc' => 'description'],
                'computed' => ['development' => fn ($m) => $m->development?->name],
                'with' => ['development:id,name'], 'order' => ['code', 'asc']],
            'brokers' => ['model' => Models\Broker::class, 'module' => 'real-estate-brokers', 'read' => 'real-estate',
                'map' => ['commissionType' => 'commission_type', 'commissionPercent' => 'commission_percent', 'commissionFlat' => 'commission_flat'],
                'order' => ['name', 'asc']],
            'reservations' => ['model' => Models\Reservation::class, 'module' => 'real-estate-reservations', 'read' => 'real-estate',
                'map' => ['unitId' => 'unit_id', 'clientId' => 'client_id', 'leadId' => 'lead_id', 'brokerId' => 'broker_id',
                    'saleContractId' => 'sale_contract_id', 'reservedAt' => 'reserved_at', 'expiresAt' => 'expires_at'],
                'computed' => ['unitCode' => fn ($m) => $m->unit?->code, 'clientName' => fn ($m) => $m->client?->name],
                'with' => ['unit:id,code', 'client:id,name'], 'order' => ['id', 'desc']],
            'saleContracts' => ['model' => Models\SaleContract::class, 'module' => 'real-estate-sales', 'read' => 'real-estate',
                'map' => ['unitId' => 'unit_id', 'clientId' => 'client_id', 'brokerId' => 'broker_id',
                    'totalPrice' => 'total_price', 'downPayment' => 'down_payment', 'contractDate' => 'contract_date',
                    'installmentsCount' => 'installments_count', 'installmentFrequency' => 'installment_frequency',
                    'firstDueDate' => 'first_due_date'],
                'computed' => ['unitCode' => fn ($m) => $m->unit?->code, 'clientName' => fn ($m) => $m->client?->name,
                    'paidTotal' => fn ($m) => $m->statement()['paidTotal'],
                    'remaining' => fn ($m) => $m->statement()['remaining'],
                    'nextDueDate' => fn ($m) => $m->statement()['nextDue']['dueDate'] ?? null,
                    'overdueTotal' => fn ($m) => $m->statement()['overdueTotal']],
                'with' => ['unit:id,code', 'client:id,name'], 'order' => ['id', 'desc']],
            'installmentSchedules' => ['model' => Models\InstallmentSchedule::class, 'module' => 'real-estate-installments', 'read' => 'real-estate',
                'map' => ['saleContractId' => 'sale_contract_id', 'dueDate' => 'due_date', 'paidAmount' => 'paid_amount'],
                'computed' => ['remaining' => fn ($m) => $m->remaining(), 'displayStatus' => fn ($m) => $m->displayStatus(),
                    'unitCode' => fn ($m) => $m->saleContract?->unit?->code],
                'order' => ['due_date', 'asc']],
            'installmentPayments' => ['model' => Models\InstallmentPayment::class, 'module' => 'real-estate-installments', 'read' => 'real-estate',
                'map' => ['saleContractId' => 'sale_contract_id', 'scheduleId' => 'installment_schedule_id',
                    'clientId' => 'client_id', 'paidAt' => 'paid_at'],
                'order' => ['paid_at', 'desc']],
            'commissions' => ['model' => Models\Commission::class, 'module' => 'real-estate-brokers', 'read' => 'real-estate',
                'map' => ['brokerId' => 'broker_id', 'saleContractId' => 'sale_contract_id', 'paidAt' => 'paid_at'],
                'computed' => ['brokerName' => fn ($m) => $m->broker?->name],
                'with' => ['broker:id,name'], 'order' => ['id', 'desc']],
            'leases' => ['model' => Models\Lease::class, 'module' => 'real-estate-leases', 'read' => 'real-estate',
                'map' => ['unitId' => 'unit_id', 'clientId' => 'client_id', 'start' => 'start_date', 'end' => 'end_date',
                    'rent' => 'rent_amount'],
                'computed' => ['unitCode' => fn ($m) => $m->unit?->code, 'clientName' => fn ($m) => $m->client?->name,
                    'nextDueDate' => fn ($m) => $m->nextDueDate(),
                    'rentDueTotal' => fn ($m) => round((float) $m->rentPayments()->sum('amount_due'), 2),
                    'rentCollected' => fn ($m) => round((float) $m->rentPayments()->sum('amount_paid'), 2)],
                'with' => ['unit:id,code', 'client:id,name'], 'order' => ['id', 'desc']],
            'rentPayments' => ['model' => Models\RentPayment::class, 'module' => 'real-estate-leases', 'read' => 'real-estate',
                'map' => ['leaseId' => 'lease_id', 'clientId' => 'client_id', 'dueDate' => 'due_date', 'amountDue' => 'amount_due', 'amountPaid' => 'amount_paid', 'paidDate' => 'paid_date'],
                'computed' => ['remaining' => fn ($m) => $m->remaining(), 'overdue' => fn ($m) => $m->isOverdue(),
                    'unitCode' => fn ($m) => $m->lease?->unit?->code],
                'order' => ['due_date', 'asc']],
            'installmentLateFees' => ['model' => Models\InstallmentLateFee::class, 'module' => 'real-estate-installments', 'read' => 'real-estate',
                'map' => ['scheduleId' => 'installment_schedule_id', 'saleContractId' => 'sale_contract_id', 'period' => 'period_key', 'paidDate' => 'paid_date'],
                'order' => ['id', 'desc']],

            // ───────────── HR ─────────────
            // readers outside HR/payroll (e.g. timesheets) get the directory fields only — no salary / iqama / phone
            'employees' => ['model' => Models\Employee::class, 'module' => 'employees', 'read' => 'hr',
                'map' => ['nameEn' => 'name_en', 'dept' => 'department', 'workforceType' => 'workforce_type',
                    'employmentType' => 'employment_type', 'dailyRate' => 'daily_rate', 'hourlyRate' => 'hourly_rate',
                    'supervisorId' => 'supervisor_id', 'shiftId' => 'shift_id', 'userId' => 'user_id',
                    'hireDate' => 'hire_date', 'iqamaExpiry' => 'iqama_expiry', 'passportExpiry' => 'passport_expiry',
                    'contractEndDate' => 'contract_end_date', 'annualLeaveEntitlement' => 'annual_leave_entitlement'],
                'computed' => ['supervisorName' => fn ($m) => $m->supervisor?->name,
                    'currentProjectId' => fn ($m) => $m->currentAssignment()?->project_id,
                    'currentCrewId' => fn ($m) => $m->currentAssignment()?->crew_id],
                'with' => ['supervisor:id,name'], 'order' => ['code', 'asc'],
                'limited' => ['full' => ['employees', 'payroll'], 'fields' => ['id', 'code', 'name', 'nameEn', 'dept', 'position', 'status', 'workforceType', 'trade', 'employmentType', 'supervisorId', 'supervisorName', 'shiftId', 'currentProjectId', 'currentCrewId']]],
            // site = 'office' (no project) or a project id
            'attendance' => ['model' => Models\Attendance::class, 'module' => 'attendance', 'read' => 'hr',
                'map' => ['site' => 'project_id', 'employeeId' => 'employee_id', 'shiftId' => 'shift_id',
                    'checkIn' => 'check_in', 'checkOut' => 'check_out', 'approvalStatus' => 'approval_status',
                    'approvedBy' => 'approved_by', 'approvedAt' => 'approved_at', 'lateMinutes' => 'late_minutes',
                    'earlyLeaveMinutes' => 'early_leave_minutes', 'workedMinutes' => 'worked_minutes', 'overtimeMinutes' => 'overtime_minutes'],
                'nullAs' => ['site' => 'office'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name],
                'with' => ['employee:id,name'], 'order' => ['date', 'desc']],
            'leaves' => ['model' => Models\LeaveRequest::class, 'module' => 'leaves', 'read' => 'hr',
                'map' => ['from' => 'from_date', 'to' => 'to_date', 'employeeId' => 'employee_id', 'approvedBy' => 'approved_by'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name],
                'with' => ['employee:id,name'], 'order' => ['id', 'desc']],
            'payroll' => ['model' => Models\PayrollRun::class, 'module' => 'payroll', 'map' => ['employees' => 'employees_count'], 'order' => ['month', 'desc']],
            'timesheets' => ['model' => Models\Timesheet::class, 'module' => 'timesheets', 'read' => 'hr',
                'map' => ['week' => 'week_start', 'jobId' => 'project_id', 'employeeId' => 'employee_id', 'approvedBy' => 'approved_by', 'approvedAt' => 'approved_at'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name],
                'with' => ['employee:id,name'], 'order' => ['week_start', 'desc']],

            // ───────────── Workforce (engineers / workers / technicians) ─────────────
            'employeeSkills' => ['model' => Models\EmployeeSkill::class, 'module' => 'workforce-skills', 'read' => 'workforce',
                'map' => ['employeeId' => 'employee_id', 'certNumber' => 'cert_number', 'issuedOn' => 'issued_on', 'expiresOn' => 'expires_on'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name, 'expiringSoon' => fn ($m) => $m->isExpiringWithin(60)],
                'with' => ['employee:id,name'], 'order' => ['expires_on', 'asc']],
            'crews' => ['model' => Models\Crew::class, 'module' => 'workforce-crews', 'read' => 'workforce',
                'map' => ['leaderId' => 'leader_employee_id', 'jobId' => 'project_id'],
                'computed' => ['leaderName' => fn ($m) => $m->leader?->name, 'membersCount' => fn ($m) => $m->members()->count()],
                'with' => ['leader:id,name'], 'order' => ['name', 'asc']],
            'crewMembers' => ['model' => Models\CrewMember::class, 'module' => 'workforce-crews', 'read' => 'workforce',
                'map' => ['crewId' => 'crew_id', 'employeeId' => 'employee_id'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name, 'crewName' => fn ($m) => $m->crew?->name],
                'with' => ['employee:id,name', 'crew:id,name'], 'order' => ['id', 'asc']],
            'employeeAssignments' => ['model' => Models\EmployeeAssignment::class, 'module' => 'workforce-assignments', 'read' => 'workforce',
                'map' => ['employeeId' => 'employee_id', 'jobId' => 'project_id', 'crewId' => 'crew_id', 'shiftId' => 'shift_id',
                    'roleOnSite' => 'role_on_site', 'startsOn' => 'starts_on', 'endsOn' => 'ends_on'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name, 'crewName' => fn ($m) => $m->crew?->name,
                    'isCurrent' => fn ($m) => $m->isCurrent()],
                'with' => ['employee:id,name', 'crew:id,name'], 'order' => ['starts_on', 'desc']],
            'shifts' => ['model' => Models\Shift::class, 'module' => 'workforce-shifts', 'read' => 'workforce',
                'map' => ['startsAt' => 'starts_at', 'endsAt' => 'ends_at', 'graceMinutes' => 'grace_minutes',
                    'overtimeAfterMinutes' => 'overtime_after_minutes', 'overtimeMultiplier' => 'overtime_multiplier', 'isNight' => 'is_night'],
                'computed' => ['scheduledMinutes' => fn ($m) => $m->scheduledMinutes()],
                'order' => ['starts_at', 'asc']],
            'custodyRecords' => ['model' => Models\CustodyRecord::class, 'module' => 'workforce-custody', 'read' => 'workforce',
                'map' => ['employeeId' => 'employee_id', 'equipmentId' => 'equipment_id', 'itemName' => 'item_name',
                    'itemType' => 'item_type', 'issuedOn' => 'issued_on', 'dueOn' => 'due_on', 'returnedOn' => 'returned_on',
                    'conditionOut' => 'condition_out', 'conditionIn' => 'condition_in', 'signatureNote' => 'signature_note'],
                'computed' => ['employeeName' => fn ($m) => $m->employee?->name, 'displayStatus' => fn ($m) => $m->displayStatus(),
                    'overdue' => fn ($m) => $m->isOverdue()],
                'with' => ['employee:id,name'], 'order' => ['due_on', 'asc']],

            // ───────────── System ─────────────
            'users' => ['model' => Models\User::class, 'module' => 'users', 'read' => 'staff',
                'limited' => ['full' => ['users'], 'fields' => ['id','name','email','phone','role','status']],
                'lookups' => ['role' => ['role_id', Models\Role::class, 'slug']],
                'map' => ['lastLogin' => 'last_login_at'],
                'hidden' => ['password', 'remember_token', 'email_verified_at'], 'order' => ['id', 'asc']],
            'roles' => ['model' => Models\Role::class, 'module' => 'roles', 'read' => 'users', 'key' => 'slug', 'order' => ['id', 'asc']],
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

    /** Unique ERP module keys across all resources (plan entitlements). */
    public static function modules(): array
    {
        return collect(self::all())->pluck('module')->unique()->sort()->values()->all();
    }

    public static function get(string $resource): ?array
    {
        return static::all()[$resource] ?? null;
    }
}
