<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 5: subscription billing, per-tenant settings/branding,
 * document numbering sequences, and per-tenant document-number uniques.
 * Quotas live in plans.limits (already present) and are enforced in code.
 */
return new class extends Migration
{
    /** Tables whose global `number` unique becomes (tenant_id, number). */
    private array $numberUniques = ['quotations', 'invoices', 'purchase_orders'];

    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('display_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 9)->nullable();
            $table->string('currency', 3)->default('SAR');
            $table->decimal('vat_rate', 5, 2)->default(15);
            $table->string('timezone')->default('Asia/Riyadh');
            $table->string('locale', 5)->default('ar');
        });

        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'key']);
        });

        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 40);
            $table->string('prefix', 20)->default('');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('padding')->default(4);
            $table->timestamps();
            $table->unique(['tenant_id', 'document_type']);
        });

        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('issued'); // draft|issued|paid|past_due|void
            $table->date('due_date')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'due_date']);
        });

        Schema::create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('SAR');
            $table->string('method', 20)->default('manual'); // manual|bank|cash|gateway
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'paid_at']);
        });

        Schema::create('billing_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->default('manual');
            $table->string('event_id')->nullable();
            $table->string('type', 80)->nullable();
            $table->json('payload')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        foreach ($this->numberUniques as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropUnique(['number']));
            Schema::table($name, fn (Blueprint $t) => $t->unique(['tenant_id', 'number']));
        }
        // Progress certificates had no unique at all; sale contracts already composite.
        Schema::table('progress_certificates', fn (Blueprint $t) => $t->unique(['tenant_id', 'number']));
    }

    public function down(): void
    {
        Schema::table('progress_certificates', fn (Blueprint $t) => $t->dropUnique(['tenant_id', 'number']));
        foreach ($this->numberUniques as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropUnique(['tenant_id', 'number']));
            Schema::table($name, fn (Blueprint $t) => $t->unique(['number']));
        }
        Schema::dropIfExists('billing_events');
        Schema::dropIfExists('billing_payments');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('numbering_sequences');
        Schema::dropIfExists('tenant_settings');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn([
            'display_name', 'logo_path', 'primary_color', 'currency', 'vat_rate', 'timezone', 'locale',
        ]));
    }
};
