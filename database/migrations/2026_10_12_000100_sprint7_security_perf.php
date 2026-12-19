<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7 security + performance:
 *  - session_version on users/clients (revoke sessions on password/access change)
 *  - TOTP 2FA columns on users (off by default)
 *  - documents.shared_all explicit flag (NULL client no longer means everyone)
 *  - activity_log.client_id for portal audit
 *  - client password reset tokens (tenant-scoped)
 *  - hot-path indexes (tenant_id + status/date/FK)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'session_version')) {
                $t->unsignedInteger('session_version')->default(1);
            }
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                $t->text('two_factor_secret')->nullable();
                $t->text('two_factor_recovery_codes')->nullable();
                $t->timestamp('two_factor_confirmed_at')->nullable();
            }
        });
        Schema::table('clients', function (Blueprint $t) {
            if (! Schema::hasColumn('clients', 'session_version')) {
                $t->unsignedInteger('session_version')->default(1);
            }
        });
        Schema::table('documents', function (Blueprint $t) {
            if (! Schema::hasColumn('documents', 'shared_all')) {
                $t->boolean('shared_all')->default(false);
            }
        });
        Schema::table('activity_log', function (Blueprint $t) {
            if (! Schema::hasColumn('activity_log', 'client_id')) {
                $t->unsignedBigInteger('client_id')->nullable()->index();
            }
        });
        if (! Schema::hasTable('client_password_reset_tokens')) {
            Schema::create('client_password_reset_tokens', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id')->nullable()->index();
                $t->unsignedBigInteger('client_id')->index();
                $t->string('email');
                $t->string('token'); // hashed
                $t->timestamp('created_at')->nullable();
                $t->index(['email', 'tenant_id']);
            });
        }

        $indexes = [
            'invoices' => [['tenant_id', 'status', 'due_date'], ['tenant_id', 'client_id']],
            'payments' => [['tenant_id', 'date'], ['tenant_id', 'client_id']],
            'expenses' => [['tenant_id', 'date'], ['tenant_id', 'project_id']],
            'projects' => [['tenant_id', 'status'], ['tenant_id', 'client_id']],
            'clients' => [['tenant_id', 'status']],
            'users' => [['tenant_id', 'status']],
            'crm_contacts' => [['tenant_id', 'crm_company_id']],
            'crm_leads' => [['tenant_id', 'status']],
            'deals' => [['tenant_id', 'stage']],
            'activities' => [['tenant_id', 'date', 'done']],
            'tasks' => [['tenant_id', 'status'], ['tenant_id', 'assignee_id']],
            'documents' => [['tenant_id', 'client_id', 'shared']],
            'app_notifications' => [['tenant_id', 'user_id', 'read_at'], ['tenant_id', 'client_id', 'read_at'], ['tenant_id', 'role_slug', 'read_at']],
            'activity_log' => [['tenant_id', 'created_at']],
            'units' => [['tenant_id', 'status'], ['tenant_id', 'development_id']],
            'reservations' => [['tenant_id', 'status', 'expires_at']],
            'installment_schedules' => [['tenant_id', 'status', 'due_date']],
            'leases' => [['tenant_id', 'status', 'end_date']],
            'employees' => [['tenant_id', 'status']],
            'attendance' => [['tenant_id', 'date']],
            'stock_movements' => [['tenant_id', 'inventory_item_id']],
            'purchase_orders' => [['tenant_id', 'status']],
            'quotations' => [['tenant_id', 'status']],
            'contracts' => [['tenant_id', 'status', 'end_date']],
            'client_requests' => [['tenant_id', 'client_id', 'status']],
        ];
        foreach ($indexes as $table => $sets) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($sets as $cols) {
                $cols = array_values(array_filter($cols, fn ($c) => Schema::hasColumn($table, $c)));
                if (count($cols) < 2) {
                    continue;
                }
                $name = $table.'_'.implode('_', $cols).'_idx';
                if (strlen($name) > 60) {
                    $name = substr($name, 0, 50).'_'.substr(md5($name), 0, 8);
                }
                if (! Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name));
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_password_reset_tokens');
        foreach (['users' => ['session_version', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
            'clients' => ['session_version'], 'documents' => ['shared_all'], 'activity_log' => ['client_id']] as $table => $cols) {
            $cols = array_values(array_filter($cols, fn ($c) => Schema::hasColumn($table, $c)));
            if ($cols) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($cols));
            }
        }
    }
};
