<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CRM: companies, contacts, leads, deals pipeline, activities, quotations */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('website')->nullable();
            $table->string('industry')->nullable();
            $table->string('city')->nullable();
            $table->string('status', 20)->default('prospect');  // prospect | customer | partner
            $table->string('source')->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); // once it becomes a client
            $table->timestamps();
        });

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crm_company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('job_title')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('location')->nullable();
            $table->string('website')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->nullable()->index();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->string('list')->nullable();                  // source sheet / campaign
            $table->string('status', 20)->default('new')->index(); // new | contacted | responded | qualified | unqualified
            $table->string('source')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('company')->nullable();
            $table->foreignId('crm_company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crm_lead_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('value', 14, 2)->default(0);
            $table->string('stage', 20)->default('lead')->index(); // lead | qualified | proposal | negotiation | won | lost
            $table->unsignedTinyInteger('probability')->default(10);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('close_date')->nullable();
            $table->string('source')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                          // call | meeting | email | whatsapp | visit | task
            $table->string('subject');
            $table->foreignId('deal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crm_lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date')->nullable();
            $table->boolean('done')->default(false);
            $table->timestamps();
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('deal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_name')->nullable();
            $table->string('subject');
            $table->decimal('amount', 14, 2)->default(0);
            $table->date('date')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['quotations', 'activities', 'deals', 'crm_leads', 'crm_contacts', 'crm_companies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
