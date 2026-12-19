<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real-estate vertical (Sprint 4): developments, units, reservations,
 * sale contracts, installment schedules/payments, brokers/commissions, leases.
 * All tables tenant-scoped (tenant_id + meta, like every registry table).
 */
return new class extends Migration
{
    private function tenantMeta(Blueprint $table): void
    {
        $table->foreignId('tenant_id')->nullable()->index()->constrained()->nullOnDelete();
        $table->json('meta')->nullable();
        $table->timestamps();
    }

    public function up(): void
    {
        Schema::create('developments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('location')->nullable();
            $table->string('type', 20)->default('residential'); // residential|commercial|mixed
            $table->string('status', 20)->default('selling');   // planning|under_construction|selling|completed
            $table->date('handover_date')->nullable();
            $table->text('description')->nullable();
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('commission_type', 10)->default('percent'); // percent|flat
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->decimal('commission_flat', 14, 2)->default(0);
            $table->string('status', 20)->default('active');
            $this->tenantMeta($table);
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('development_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code');
            $table->string('name')->nullable();
            $table->string('type', 20)->default('apartment'); // apartment|villa|office|shop|land
            $table->integer('floor')->nullable();
            $table->decimal('area_sqm', 10, 2)->nullable();
            $table->unsignedSmallInteger('rooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->decimal('price', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('available'); // available|reserved|sold|rented|blocked
            $table->text('description')->nullable();
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('sale_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('broker_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('total_price', 14, 2)->default(0);
            $table->decimal('down_payment', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->date('contract_date')->nullable();
            $table->string('status', 20)->default('active'); // active|completed|cancelled
            $table->unsignedSmallInteger('installments_count')->default(0);
            $table->string('installment_frequency', 20)->default('monthly'); // monthly|quarterly
            $table->date('first_due_date')->nullable();
            $table->text('notes')->nullable();
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'number']);
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->foreignId('broker_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('fee', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->date('reserved_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status', 20)->default('active'); // active|converted|cancelled|expired
            $table->text('notes')->nullable();
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'number']);
        });

        Schema::create('installment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->date('due_date');
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending|partial|paid (overdue is derived)
            $this->tenantMeta($table);
            $table->index(['tenant_id', 'due_date']);
        });

        Schema::create('installment_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->date('paid_at')->nullable();
            $table->string('method', 20)->default('transfer');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $this->tenantMeta($table);
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_contract_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending'); // pending|approved|paid
            $table->date('paid_at')->nullable();
            $table->text('notes')->nullable();
            $this->tenantMeta($table);
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('rent_amount', 14, 2)->default(0);
            $table->string('frequency', 20)->default('monthly'); // monthly|quarterly|yearly
            $table->decimal('deposit', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('active'); // active|ended|cancelled
            $table->text('notes')->nullable();
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'number']);
        });
    }

    public function down(): void
    {
        foreach (['leases', 'commissions', 'installment_payments', 'installment_schedules',
            'reservations', 'sale_contracts', 'units', 'brokers', 'developments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
