<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 13 — equipment GPS tracking + preventive maintenance:
 * last known position on equipment, ping history, maintenance schedules
 * by calendar days and/or operating hours, and work orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->string('gps_device_id')->nullable()->index();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->timestamp('last_ping_at')->nullable();
            $table->decimal('operating_hours', 12, 2)->default(0);
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('equipment_locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('speed_kmh', 8, 2)->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->decimal('operating_hours', 12, 2)->nullable();
            $table->string('source', 20)->default('device'); // device|manual|pwa
            $table->timestamp('recorded_at');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['equipment_id', 'recorded_at']);
        });

        Schema::create('equipment_maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('interval_days')->nullable();
            $table->decimal('interval_hours', 10, 2)->nullable();
            $table->date('last_done_on')->nullable();
            $table->decimal('last_done_hours', 12, 2)->nullable();
            $table->date('next_due_on')->nullable();
            $table->decimal('next_due_hours', 12, 2)->nullable();
            $table->string('status', 20)->default('active'); // active|paused
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'next_due_on']);
        });

        Schema::create('equipment_work_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('equipment_maintenance_schedules')->nullOnDelete();
            $table->string('title');
            $table->string('type', 20)->default('preventive'); // preventive|corrective|inspection
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('open'); // open|in_progress|done|cancelled
            $table->foreignId('technician_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_work_orders');
        Schema::dropIfExists('equipment_maintenance_schedules');
        Schema::dropIfExists('equipment_locations');
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_id');
            $table->dropColumn(['gps_device_id', 'last_lat', 'last_lng', 'last_ping_at', 'operating_hours']);
        });
    }
};
