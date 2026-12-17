<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** HR (employees, attendance, leaves, payroll, timesheets) + system (notifications, activity log) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('department', 30)->nullable();
            $table->string('position')->nullable();
            $table->decimal('salary', 12, 2)->default(0);
            $table->decimal('housing', 12, 2)->default(0);
            $table->decimal('transport', 12, 2)->default(0);
            $table->string('nationality', 5)->nullable();
            $table->date('hire_date')->nullable();
            $table->string('phone')->nullable();
            $table->string('iqama_number')->nullable();
            $table->date('iqama_expiry')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('status', 20)->default('present');    // present | late | absent | leave
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['employee_id', 'date']);
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                          // annual | sick | emergency | unpaid
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedSmallInteger('days');
            $table->string('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();                // YYYY-MM
            $table->decimal('gross', 14, 2)->default(0);
            $table->decimal('deductions', 14, 2)->default(0);
            $table->decimal('net', 14, 2)->default(0);
            $table->string('status', 20)->default('draft');      // draft | approved | paid
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('basic', 12, 2);
            $table->decimal('allowances', 12, 2)->default(0);
            $table->decimal('overtime', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net', 12, 2);
        });

        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('hours', 6, 2)->default(0);
            $table->decimal('overtime', 6, 2)->default(0);
            $table->string('status', 20)->default('submitted');
            $table->timestamps();
        });

        // In-app notifications for staff (targeted to a user, a role, or everyone)
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('role_slug')->nullable();
            $table->string('icon')->nullable();
            $table->json('title');
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);                        // create | update | delete | login …
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('label')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['activity_log', 'app_notifications', 'timesheets', 'payroll_items', 'payroll_runs', 'leave_requests', 'attendances', 'employees'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
