<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `meta` JSON on every business table: extra attributes the UI stores that are
 * not (yet) first-class columns (e.g. payroll lines, project team, quotation items).
 * The resource layer merges it transparently, so no UI field is ever lost.
 */
return new class extends Migration
{
    private const TABLES = [
        'roles', 'users', 'categories', 'portfolio_projects', 'services', 'partners', 'certificates', 'track_records', 'media', 'inquiries',
        'clients', 'projects', 'project_milestones', 'project_updates', 'documents', 'client_requests',
        'tasks', 'daily_reports', 'rfis', 'submittals', 'drawings', 'quality_records', 'safety_records', 'meetings',
        'crm_companies', 'crm_contacts', 'crm_leads', 'deals', 'activities', 'quotations',
        'contracts', 'invoices', 'payments', 'expenses', 'suppliers', 'purchase_orders', 'inventory_items', 'stock_movements', 'equipment',
        'employees', 'attendances', 'leave_requests', 'payroll_runs', 'timesheets', 'app_notifications',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('meta')->nullable());
        }

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('type', 10)->default('in')->after('inventory_item_id');   // in | out
            $table->date('date')->nullable()->after('qty');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->unsignedSmallInteger('employees_count')->default(0)->after('month');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_runs', fn (Blueprint $table) => $table->dropColumn('employees_count'));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropColumn(['type', 'date']));
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('meta'));
        }
    }
};
