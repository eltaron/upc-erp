<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 22 — package entitlements data alignment (no schema change):
 *  - after-sales maintenance is a real-estate module, so it leaves the
 *    contracting account package (seeder carries the same definition);
 *  - engineer tenants are single-user: normalize their role_seats to
 *    the one admin seat.
 * Idempotent and safe on SQLite/MySQL (JSON handled in PHP).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans')) {
            foreach (DB::table('plans')->where('slug', 'contracting')->get() as $plan) {
                $modules = json_decode($plan->modules ?? '[]', true) ?: [];
                $modules = array_values(array_diff($modules, ['maintenance']));
                DB::table('plans')->where('id', $plan->id)
                    ->update(['modules' => json_encode($modules)]);
            }
        }

        if (Schema::hasTable('tenants') && Schema::hasColumn('tenants', 'role_seats')) {
            DB::table('tenants')->where('account_type', 'engineer')->update([
                'role_seats' => json_encode(['admin' => 1, 'manager' => 0, 'engineer' => 0,
                    'accountant' => 0, 'sales' => 0, 'hr' => 0, 'worker' => 0]),
                'company_type' => null,
            ]);
        }
    }

    public function down(): void
    {
        // Data alignment only; nothing to roll back structurally.
    }
};
