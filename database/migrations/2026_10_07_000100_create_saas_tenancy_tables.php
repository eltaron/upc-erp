<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS foundation (single database, shared schema):
 *  - tenants / plans / subscriptions
 *  - nullable indexed tenant_id on every business table (backfilled to
 *    tenant #1 by SaasSeeder; NULL = shared/platform row)
 *  - users.is_platform_admin (platform team vs tenant staff)
 *  - identity/slug uniques become per-tenant composites so a second
 *    company can reuse emails/slugs. `settings` is excluded for now:
 *    its `key` is the primary key, so per-tenant settings need a
 *    dedicated rework (documented in the sprint report).
 */
return new class extends Migration
{
    private array $tenantTables;

    public function __construct()
    {
        $this->tenantTables = \App\Saas\TenantTables::all();
    }

    /** [table, column] global uniques that become (tenant_id, column). */
    private array $compositeUniques = [
        ['roles', 'slug'],
        ['users', 'email'],
        ['clients', 'email'],
        ['categories', 'slug'],
        ['services', 'slug'],
        ['certificates', 'slug'],
        ['portfolio_projects', 'slug'],
        ['payroll_runs', 'month'],
    ];

    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('active'); // active | suspended
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->json('modules')->nullable();  // ERP module keys, '*' = all
            $table->json('limits')->nullable();   // {users: n, projects: n, storage_mb: n}
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('trial'); // trial | active | past_due | cancelled
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        foreach ($this->tenantTables as $name) {
            if (Schema::hasTable($name) && ! Schema::hasColumn($name, 'tenant_id')) {
                Schema::table($name, function (Blueprint $table) {
                    // No FK constraint: adding FKs via ALTER is not portable
                    // to SQLite; integrity is enforced by the model trait.
                    $table->unsignedBigInteger('tenant_id')->nullable()->index();
                });
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false);
        });

        foreach ($this->compositeUniques as [$name, $column]) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique([$column]);
            });
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->unique(['tenant_id', $column]);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->compositeUniques as [$name, $column]) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique(['tenant_id', $column]);
            });
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->unique($column);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_platform_admin');
        });

        foreach ($this->tenantTables as $name) {
            if (Schema::hasTable($name) && Schema::hasColumn($name, 'tenant_id')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->dropIndex(['tenant_id']);
                    $table->dropColumn('tenant_id');
                });
            }
        }

        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('tenants');
    }
};
