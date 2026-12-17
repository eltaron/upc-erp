<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clients (portal accounts) and operational projects with everything the
 * client portal exposes: milestones, updates, shared documents, requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('type', 20)->default('company');   // company | individual
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->string('vat_number')->nullable();
            $table->boolean('portal_access')->default(false);
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->json('title');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_name')->nullable();        // for clients without an account
            $table->foreignId('portfolio_project_id')->nullable()->constrained()->nullOnDelete(); // linked website project
            $table->json('location')->nullable();
            $table->json('scope')->nullable();
            $table->decimal('contract_value', 14, 2)->default(0);
            $table->decimal('cost', 14, 2)->default(0);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status')->default('planning');     // planning | active | on_hold | completed | cancelled
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cover')->nullable();
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->json('title');
            $table->date('date')->nullable();
            $table->boolean('done')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Progress updates visible to the client in the portal
        Schema::create('project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->json('body');
            $table->json('images')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 30)->default('other');  // contract | drawing | submittal | report | certificate | invoice | other
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('shared')->default(false);           // visible in the client portal
            $table->string('path')->nullable();
            $table->string('size')->nullable();
            $table->date('date')->nullable();
            $table->timestamps();
        });

        Schema::create('client_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                          // change | maintenance | inquiry | complaint | quote
            $table->string('subject');
            $table->text('body')->nullable();
            $table->string('priority', 10)->default('medium');
            $table->string('status', 20)->default('open');       // open | in_progress | waiting | closed
            $table->timestamps();
        });

        Schema::create('client_request_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_request_id')->constrained()->cascadeOnDelete();
            $table->string('author_type', 10);                   // staff | client
            $table->string('author_name');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['client_request_replies', 'client_requests', 'documents', 'project_updates', 'project_milestones', 'projects', 'clients'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
