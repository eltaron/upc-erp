<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 21 — UPC-SaaS public product site:
 *  - plans become sellable account packages (account_type + bilingual
 *    description/features) alongside the legacy basic/pro/enterprise tiers
 *  - tenants remember their account/company profile from signup
 *  - signup_requests: public registration requests awaiting platform
 *    approval (password stored only as a hash)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // engineer | contracting | real-estate | combined (null = legacy tier)
            $table->string('account_type', 30)->nullable()->index();
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->json('features')->nullable(); // [{ar, en}, …]
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('account_type', 30)->nullable();
            $table->string('company_type', 60)->nullable();
            $table->json('specializations')->nullable(); // [string, …]
            $table->json('role_seats')->nullable();      // {admin: n, engineer: n, …}
        });

        Schema::create('signup_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('account_type', 30);            // mirrors the chosen plan
            $table->string('name');                        // company or engineer name
            $table->string('slug', 63);                    // desired tenant/profile slug
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 40)->nullable();
            $table->string('market', 2)->default('SA');    // SA | EG
            $table->string('password');                    // HASH only, never plain
            $table->string('company_type', 60)->nullable();
            $table->json('specializations')->nullable();
            $table->json('role_seats')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->text('rejection_reason')->nullable();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'slug'], 'signup_req_status_slug_idx');
            $table->index(['status', 'contact_email'], 'signup_req_status_email_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signup_requests');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(
            ['account_type', 'company_type', 'specializations', 'role_seats']
        ));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(
            ['account_type', 'name_ar', 'description', 'description_ar', 'features']
        ));
    }
};
