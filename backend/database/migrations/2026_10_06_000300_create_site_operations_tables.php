<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Project execution: tasks, daily reports, RFIs, submittals, drawings, QA/QC, HSE, meetings */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->string('priority', 10)->default('medium');
            $table->string('status', 20)->default('todo');      // todo | in_progress | review | done
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('manpower')->default(0);
            $table->string('weather', 20)->nullable();
            $table->text('work')->nullable();
            $table->text('issues')->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->timestamps();
        });

        Schema::create('rfis', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->string('addressed_to')->nullable();
            $table->date('date')->nullable();
            $table->date('due_date')->nullable();
            $table->text('answer')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('submittals', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('revision', 10)->nullable();
            $table->date('date')->nullable();
            $table->string('status', 30)->default('under_review');
            $table->string('path')->nullable();
            $table->timestamps();
        });

        Schema::create('drawings', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('revision', 10)->nullable();
            $table->string('discipline', 30)->nullable();
            $table->string('status', 30)->nullable();
            $table->string('path')->nullable();
            $table->timestamps();
        });

        Schema::create('quality_records', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                          // inspection | ncr
            $table->string('title');
            $table->date('date')->nullable();
            $table->string('result', 20)->nullable();
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('safety_records', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                          // observation | toolbox | incident | inspection
            $table->string('title');
            $table->date('date')->nullable();
            $table->string('severity', 10)->default('low');
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->time('time')->nullable();
            $table->string('place')->nullable();
            $table->string('attendees')->nullable();
            $table->text('minutes')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['meetings', 'safety_records', 'quality_records', 'drawings', 'submittals', 'rfis', 'daily_reports', 'tasks'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
