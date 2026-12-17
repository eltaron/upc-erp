<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 10 — PWA offline for workers/engineers.
 * sync_operations is the idempotency ledger for offline-queued actions:
 * every queued operation carries a client-generated UUID; replaying the
 * same UUID returns the stored result instead of applying twice.
 * Attendance gains GPS capture columns for check-in/out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_operations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_op_id', 64);
            $table->string('type', 40); // attendance.check_in|attendance.check_out|task.complete|task.create|daily_report.create
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('applied'); // applied|rejected
            $table->json('result')->nullable();
            $table->timestamp('occurred_at')->nullable(); // device clock when queued
            $table->timestamp('applied_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id', 'client_op_id']);
            $table->index(['tenant_id', 'type', 'created_at']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->unsignedInteger('gps_accuracy_m')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng', 'gps_accuracy_m']);
        });
        Schema::dropIfExists('sync_operations');
    }
};
