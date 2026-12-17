<?php

namespace App\Saas;

/** Business tables carrying tenant_id (single source for migration/backfill). */
class TenantTables
{
    public static function all(): array
    {
        return [
            'users', 'roles', 'clients',
            'categories', 'certificates', 'equipment', 'inquiries', 'media',
            'partners', 'portfolio_images', 'portfolio_projects', 'services', 'track_records',
            'client_request_replies', 'client_requests', 'documents',
            'project_milestones', 'project_updates', 'projects',
            'daily_reports', 'drawings', 'meetings', 'quality_records',
            'rfis', 'safety_records', 'submittals', 'tasks',
            'activities', 'crm_companies', 'crm_contacts', 'crm_leads', 'deals', 'quotations',
            'contracts', 'expenses', 'inventory_items', 'invoices', 'payments',
            'purchase_orders', 'stock_movements', 'suppliers',
            'attendances', 'employees', 'leave_requests', 'payroll_items',
            'payroll_runs', 'timesheets',
            'activity_log', 'app_notifications',
            'quotation_items', 'invoice_items', 'purchase_order_items', 'warehouses',
            'boq_items', 'variation_orders', 'subcontractors', 'subcontract_agreements', 'progress_certificates',
            'developments', 'units', 'brokers', 'reservations', 'sale_contracts',
            'installment_schedules', 'installment_payments', 'commissions', 'leases',
            'deal_stage_history', 'supplier_payments', 'rent_payments', 'installment_late_fees',
            'shifts', 'employee_skills', 'crews', 'crew_members', 'employee_assignments', 'custody_records',
        ];
    }
}
