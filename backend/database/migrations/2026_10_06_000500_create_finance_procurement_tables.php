<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Finance (contracts, invoices, payments, expenses) + procurement & assets */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('title');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('value', 14, 2)->default(0);
            $table->decimal('retention_percent', 5, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('path')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->json('description')->nullable();
            $table->decimal('amount', 14, 2);                    // excl. VAT
            $table->decimal('vat', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('paid', 14, 2)->default(0);
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 20)->default('unpaid')->index(); // draft | unpaid | partial | paid | overdue | cancelled
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20)->default('transfer');   // transfer | cheque | cash
            $table->date('date');
            $table->string('reference')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('category', 30);
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending');    // pending | approved | rejected
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->date('delivery_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('unit', 20)->default('pcs');
            $table->decimal('qty', 12, 2)->default(0);
            $table->decimal('min_qty', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('warehouse')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 12, 2);                       // + in / - out
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // ONE table for the fleet: ERP tracking + the public "equipment" list (show_on_website)
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable()->unique();
            $table->json('name');
            $table->string('icon')->nullable();
            $table->string('qty_label')->nullable();             // e.g. "2 Sets", "As required"
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('available')->default(0);
            $table->string('location')->nullable();
            $table->string('ownership', 10)->default('owned');   // owned | leased
            $table->date('next_service')->nullable();
            $table->string('status', 20)->default('available');
            $table->boolean('show_on_website')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['equipment', 'stock_movements', 'inventory_items', 'purchase_orders', 'suppliers', 'expenses', 'payments', 'invoices', 'contracts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
