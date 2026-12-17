<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public website content managed from ERP ▸ CMS.
 * Translatable columns are JSON {"ar": "...", "en": "..."} (spatie/laravel-translatable).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Key/value store: general, contact, social, seo, hero, stats, values, timeline, why_us, solar, company…
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Portfolio shown on the website (ERP operational projects live in `projects`)
        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->json('title');
            $table->json('location')->nullable();
            $table->json('client')->nullable();
            $table->json('scope')->nullable();
            $table->json('description')->nullable();
            $table->string('status')->nullable();            // ongoing | completed
            $table->string('year', 10)->nullable();
            $table->string('cover')->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('published')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->json('title');
            $table->json('text')->nullable();
            $table->json('items')->nullable();               // {"ar":[...],"en":[...]}
            $table->string('image')->nullable();
            $table->boolean('published')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->string('code')->nullable();
            $table->json('issuer')->nullable();
            $table->string('image')->nullable();
            $table->date('expires_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Brochure track record tables: completed | progress | leadership
        Schema::create('track_records', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->json('project');
            $table->string('client')->nullable();
            $table->json('location')->nullable();
            $table->json('scope')->nullable();
            $table->string('year', 10)->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('name')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->json('alt')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Website contact form submissions (converted to CRM leads from the ERP)
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('service')->nullable();
            $table->string('type')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->default('new');      // new | read | converted | archived
            $table->string('source')->default('website');
            $table->unsignedBigInteger('crm_lead_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['inquiries', 'media', 'track_records', 'certificates', 'partners', 'services', 'portfolio_images', 'portfolio_projects', 'categories', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
