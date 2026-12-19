<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 12 — after-sales maintenance: warranties per unit/contract,
 * owner maintenance requests with SLA + priority, technician assignment
 * (workforce), status timeline and satisfaction rating.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scope', 40)->default('general'); // general|structure|finishing|mep|appliances
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('active'); // active|expired|void
            $table->text('terms')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'unit_id', 'status']);
        });

        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('number')->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warranty_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('under_warranty')->default(false);
            $table->string('category', 40)->default('general'); // plumbing|electrical|hvac|finishing|structure|general
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 10)->default('normal'); // low|normal|high|urgent
            $table->string('status', 20)->default('open'); // open|assigned|in_progress|on_hold|resolved|closed|cancelled
            $table->foreignId('technician_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('sla_due_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedTinyInteger('satisfaction_rating')->nullable(); // 1..5
            $table->text('satisfaction_comment')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'status', 'priority']);
        });

        Schema::create('maintenance_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('maintenance_request_id')->constrained()->cascadeOnDelete();
            $table->string('author_type', 10)->default('staff'); // staff|client|system
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('status', 20)->nullable();
            $table->text('body')->nullable();
            $table->boolean('visible_to_client')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_updates');
        Schema::dropIfExists('maintenance_requests');
        Schema::dropIfExists('warranties');
    }
};
