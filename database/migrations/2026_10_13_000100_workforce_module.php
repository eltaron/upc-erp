<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8 — Workforce layer on top of HR: engineer/worker/technician
 * profiles, skills & certifications, crews, site assignments, shifts,
 * attendance computation/approval, workforce tasks, tools/PPE custody.
 * All new tables are tenant-scoped (tenant_id) with a meta JSON column so
 * they plug into the generic registry API like every other resource.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // engineer | supervisor | technician | worker | driver | admin | other
            $table->string('workforce_type', 20)->default('other')->after('position');
            $table->string('trade')->nullable()->after('workforce_type');
            // full_time | daily | contract
            $table->string('employment_type', 20)->default('full_time')->after('trade');
            $table->decimal('daily_rate', 12, 2)->default(0)->after('employment_type');
            $table->decimal('hourly_rate', 12, 2)->default(0)->after('daily_rate');
            $table->foreignId('supervisor_id')->nullable()->after('daily_rate')
                ->constrained('employees')->nullOnDelete();
            $table->index(['tenant_id', 'workforce_type']);
            $table->index(['tenant_id', 'supervisor_id']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('code', 30)->nullable();
            $table->string('name');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->unsignedSmallInteger('grace_minutes')->default(10);
            // Overtime counts after this many worked minutes (null = scheduled length)
            $table->unsignedSmallInteger('overtime_after_minutes')->nullable();
            $table->decimal('overtime_multiplier', 4, 2)->default(1.5);
            $table->boolean('is_night')->default(false);
            $table->string('status', 20)->default('active');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->after('supervisor_id')
                ->constrained('shifts')->nullOnDelete();
        });

        Schema::create('employee_skills', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('skill');
            $table->string('level', 20)->default('intermediate'); // beginner|intermediate|advanced|expert
            $table->string('cert_number')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('status', 20)->default('active');       // active|expired|revoked
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'expires_on']);
        });

        Schema::create('crews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('code', 30)->nullable();
            $table->string('name');
            $table->foreignId('leader_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('trade')->nullable();
            $table->string('status', 20)->default('active');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('crew_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['crew_id', 'employee_id']);
        });

        Schema::create('employee_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crew_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role_on_site')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('active'); // active|completed|cancelled
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'employee_id', 'starts_on']);
            $table->index(['tenant_id', 'project_id', 'status']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20)->default('manual');        // manual|supervisor|self
            $table->string('approval_status', 20)->default('draft'); // draft|approved|locked
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->unsignedSmallInteger('worked_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->index(['tenant_id', 'date', 'approval_status']);
        });

        Schema::table('timesheets', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crew_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('photo')->nullable();
            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'crew_id', 'status']);
        });

        Schema::table('daily_reports', function (Blueprint $table) {
            // {"engineer":2,"technician":3,"worker":12,...} — manpower derived from it
            $table->json('workforce_breakdown')->nullable();
            $table->text('safety_notes')->nullable();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->string('asset_type', 20)->default('equipment'); // equipment|tool|ppe|vehicle
            $table->string('serial')->nullable();
            $table->string('condition', 20)->nullable();            // good|fair|damaged|maintenance
        });

        Schema::create('custody_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->string('item_type', 20)->default('tool');       // tool|ppe|equipment
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->date('issued_on');
            $table->date('due_on')->nullable();                     // return / PPE replacement due
            $table->date('returned_on')->nullable();
            $table->string('condition_out', 20)->nullable();
            $table->string('condition_in', 20)->nullable();
            $table->string('status', 20)->default('issued');        // issued|returned|lost|damaged
            $table->string('signature_note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'due_on']);
            $table->index(['tenant_id', 'employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custody_records');
        Schema::table('equipment', fn (Blueprint $t) => $t->dropColumn(['asset_type', 'serial', 'condition']));
        Schema::table('daily_reports', fn (Blueprint $t) => $t->dropColumn(['workforce_breakdown', 'safety_notes']));
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropConstrainedForeignId('crew_id');
            $table->dropColumn(['description', 'completion_notes', 'completed_at', 'photo']);
        });
        Schema::table('timesheets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn('approved_at');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['source', 'approval_status', 'approved_at', 'late_minutes',
                'early_leave_minutes', 'worked_minutes', 'overtime_minutes']);
        });
        Schema::dropIfExists('employee_assignments');
        Schema::dropIfExists('crew_members');
        Schema::dropIfExists('crews');
        Schema::dropIfExists('employee_skills');
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_id');
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn(['workforce_type', 'trade', 'employment_type', 'daily_rate', 'hourly_rate']);
        });
        Schema::dropIfExists('shifts');
    }
};
