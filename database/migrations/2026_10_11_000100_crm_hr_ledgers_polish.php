<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 6: CRM depth, ledgers (supplier/rent payments, late fees),
 * HR polish fields, portal notifications.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->index();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->string('from_stage', 20)->nullable();
            $table->string('to_stage', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->index();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('SAR');
            $table->string('method', 20)->default('transfer');
            $table->date('date');
            $table->string('reference')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('rent_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->index();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->date('due_date');
            $table->decimal('amount_due', 14, 2);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending')->index(); // pending|partial|paid
            $table->date('paid_date')->nullable();
            $table->string('method', 20)->nullable();
            $table->string('reference')->nullable();
            $table->string('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['lease_id', 'due_date']);
        });

        Schema::create('installment_late_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->index();
            $table->foreignId('installment_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('period_key', 20); // YYYY-MM assessment period
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending')->index(); // pending|paid|waived
            $table->timestamp('assessed_at')->nullable();
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waived_at')->nullable();
            $table->date('paid_date')->nullable();
            $table->string('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            // Explicit short name: Laravel's generated name would be 73 chars,
            // exceeding MySQL's 64-char identifier limit (error 1059).
            $table->unique(['tenant_id', 'installment_schedule_id', 'period_key'], 'inst_late_fees_tenant_sched_period_unique');
        });

        Schema::table('crm_leads', function (Blueprint $table) {
            $table->foreignId('converted_deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->foreignId('converted_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crm_contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('priority', 10)->default('normal');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('paid_amount', 14, 2)->default(0);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('paid_amount', 14, 2)->default(0);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->date('passport_expiry')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->unsignedSmallInteger('annual_leave_entitlement')->default(21);
        });

        Schema::table('app_notifications', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', fn (Blueprint $t) => $t->dropConstrainedForeignId('client_id'));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['passport_expiry', 'contract_end_date', 'annual_leave_entitlement']));
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropColumn('paid_amount'));
        Schema::table('expenses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('supplier_id');
            $t->dropColumn('paid_amount');
        });
        Schema::table('activities', function (Blueprint $t) {
            $t->dropColumn(['completed_at', 'priority']);
            $t->dropConstrainedForeignId('client_id');
            $t->dropConstrainedForeignId('crm_contact_id');
        });
        Schema::table('quotations', fn (Blueprint $t) => $t->dropConstrainedForeignId('converted_invoice_id'));
        Schema::table('crm_leads', function (Blueprint $t) {
            $t->dropConstrainedForeignId('converted_deal_id');
            $t->dropColumn('converted_at');
        });
        Schema::dropIfExists('installment_late_fees');
        Schema::dropIfExists('rent_payments');
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('deal_stage_history');
    }
};
