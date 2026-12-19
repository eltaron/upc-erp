<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contracting + finance depth (Sprint 3):
 *  - line items for quotations / invoices / purchase orders (+ currency, totals)
 *  - BOQ, variation orders, subcontractors + agreements, progress certificates
 *  - warehouses as real entities; stock movements tied to warehouse / PO item
 * All new tables are tenant-scoped (tenant_id + meta, like every registry table).
 */
return new class extends Migration
{
    private function tenantMeta(Blueprint $table): void
    {
        $table->foreignId('tenant_id')->nullable()->index()->constrained()->nullOnDelete();
        $table->json('meta')->nullable();
        $table->timestamps();
    }

    private function lineItem(Blueprint $table, string $parent): void
    {
        $table->id();
        $table->foreignId($parent)->constrained()->cascadeOnDelete();
        $table->string('description');
        $table->decimal('qty', 12, 2)->default(1);
        $table->string('unit', 20)->nullable();
        $table->decimal('unit_price', 14, 2)->default(0);
        $table->decimal('discount', 14, 2)->default(0);       // amount, not %
        $table->decimal('tax_rate', 5, 2)->default(15);
        $table->decimal('tax_amount', 14, 2)->default(0);     // computed server-side
        $table->decimal('line_total', 14, 2)->default(0);     // computed server-side
        $table->unsignedSmallInteger('sort')->default(0);
        $this->tenantMeta($table);
    }

    public function up(): void
    {
        // ── Header totals + currency (existing amount/vat/total stay authoritative
        //    for header-only records; recomputed from items when items exist) ──
        Schema::table('quotations', function (Blueprint $table) {
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
        });
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
        });
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('currency', 3)->default('SAR');
        });

        // ── Warehouses (real entities; legacy free-text column stays readable) ──
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('status', 20)->default('active');
            $this->tenantMeta($table);
            $table->unique(['tenant_id', 'code']);
        });

        // ── Line items ──
        Schema::create('quotation_items', fn (Blueprint $t) => $this->lineItem($t, 'quotation_id'));
        Schema::create('invoice_items', fn (Blueprint $t) => $this->lineItem($t, 'invoice_id'));
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $this->lineItem($table, 'purchase_order_id');
            $table->foreignId('inventory_item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('received_qty', 12, 2)->default(0);
        });

        // ── Contracting ──
        Schema::create('boq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('section')->nullable();
            $table->string('description');
            $table->string('unit', 20)->nullable();
            $table->decimal('qty', 12, 2)->default(0);
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);     // qty × rate, server-side
            $table->unsignedSmallInteger('sort')->default(0);
            $this->tenantMeta($table);
        });

        Schema::create('variation_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('amount', 14, 2)->default(0);     // signed: + addition / − omission
            $table->string('status', 20)->default('draft');   // draft|submitted|approved|rejected
            $table->date('submitted_at')->nullable();
            $table->date('approved_at')->nullable();
            $this->tenantMeta($table);
        });

        Schema::create('subcontractors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trade')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('status', 20)->default('active');
            $this->tenantMeta($table);
        });

        Schema::create('subcontract_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subcontractor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->nullable();
            $table->string('title');
            $table->decimal('value', 14, 2)->default(0);
            $table->decimal('retention_percent', 5, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('draft');   // draft|active|completed|terminated
            $this->tenantMeta($table);
        });

        Schema::create('progress_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subcontract_agreement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->decimal('retention_percent', 5, 2)->nullable();
            $table->decimal('retention_amount', 14, 2)->default(0);
            $table->decimal('advance_recovery', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2)->default(0); // gross − retention − advance
            $table->string('status', 20)->default('draft');   // draft|submitted|certified|paid|rejected
            $table->date('certified_date')->nullable();
            $this->tenantMeta($table);
        });

        // ── Inventory depth ──
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
            // type (in|out) and date columns already exist from the meta-columns migration;
            // type now also accepts receipt|adjustment (see StockMovement).
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropConstrainedForeignId('purchase_order_item_id');
        });
        Schema::table('inventory_items', fn (Blueprint $t) => $t->dropConstrainedForeignId('warehouse_id'));
        foreach (['progress_certificates', 'subcontract_agreements', 'subcontractors', 'variation_orders', 'boq_items', 'purchase_order_items', 'invoice_items', 'quotation_items', 'warehouses'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('contracts', fn (Blueprint $t) => $t->dropColumn('currency'));
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropColumn(['subtotal', 'discount', 'tax', 'total', 'currency']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['subtotal', 'discount', 'currency']));
        Schema::table('quotations', fn (Blueprint $t) => $t->dropColumn(['subtotal', 'discount', 'tax', 'total', 'currency']));
    }
};
