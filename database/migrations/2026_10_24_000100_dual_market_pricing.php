<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dual-market pricing (approved 2026-12-19): Saudi Arabia SAR
 * 199/499/999 and Egypt EGP 1,499/2,999/5,999 monthly before VAT.
 * Regional prices live in plan_prices (one row per plan × market);
 * plans.price_monthly/currency remain the default-market mirror for
 * backward compatibility. Each tenant carries its market.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('market', 2);          // SA | EG (config saas.markets)
            $table->string('currency', 3);        // SAR | EGP
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['plan_id', 'market']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('market', 2)->default('SA');
        });

        // Backfill: existing plan price becomes its currency's market row.
        $currencyToMarket = collect(config('saas.markets', []))
            ->mapWithKeys(fn ($m, $code) => [strtoupper($m['currency'] ?? '') => $code]);
        foreach (DB::table('plans')->get() as $plan) {
            $market = $currencyToMarket[strtoupper($plan->currency ?? 'SAR')]
                ?? config('saas.default_market', 'SA');
            DB::table('plan_prices')->insertOrIgnore([
                'plan_id' => $plan->id,
                'market' => $market,
                'currency' => strtoupper($plan->currency ?? 'SAR'),
                'price_monthly' => $plan->price_monthly,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Existing tenants: infer market from their currency.
        foreach ($currencyToMarket as $currency => $market) {
            DB::table('tenants')->where('currency', $currency)->update(['market' => $market]);
        }
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn('market'));
        Schema::dropIfExists('plan_prices');
    }
};
