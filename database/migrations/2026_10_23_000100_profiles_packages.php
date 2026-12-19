<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 19 — public engineer/company profiles + CV builder, and
 * service packages with orders so services can be sold/charged online.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('engineer'); // engineer|company
            $table->string('slug')->unique(); // public URL /profile/{slug}
            $table->string('name');
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo')->nullable();
            $table->string('location')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->json('skills')->nullable();        // ["AutoCAD", ...]
            $table->json('experience')->nullable();    // [{title, company, from, to, summary}]
            $table->json('projects')->nullable();      // [{title, role, year, summary, url}]
            $table->json('education')->nullable();     // [{degree, school, year}]
            $table->json('certifications')->nullable();
            $table->json('socials')->nullable();       // {linkedin, github, website, whatsapp}
            $table->boolean('published')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 14, 2)->default(0); // excl. VAT
            $table->string('currency', 3)->default('SAR');
            $table->string('billing_period', 20)->default('one_time'); // one_time|monthly|yearly|per_project
            $table->json('features')->nullable();
            $table->boolean('published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('package_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('service_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('buyer_name');
            $table->string('buyer_phone', 40)->nullable();
            $table->string('buyer_email')->nullable();
            $table->string('buyer_company')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('vat', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending'); // pending|paid|cancelled
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_orders');
        Schema::dropIfExists('service_packages');
        Schema::dropIfExists('profiles');
    }
};
