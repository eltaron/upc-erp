<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate:fresh --seed
     *  - Production (default): roles + env admin, SaaS plans/tenant, settings
     *    layer ONLY. Demo/CRM/site seed data is NOT loaded.
     *  - Local/staging, or SEED_DEMO_DATA=true explicitly: full demo dataset
     *    (the client's starting data) including CRM and operations demo rows.
     */
    public function run(): void
    {
        $demo = ! app()->isProduction() || filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN);

        $this->call(AccessSeeder::class);
        if ($demo) {
            $this->call([SiteContentSeeder::class, CrmSeeder::class, ErpDemoSeeder::class]);
        }

        // SaaS: plans + tenant #1 + backfill legacy rows to it (idempotent)
        $this->call(SaasSeeder::class);

        // Billing demo + tenant #1 settings layer (idempotent)
        $this->call(BillingSeeder::class);

        // Contracting/finance demo depth for tenant #1 (idempotent, additive)
        if ($demo) {
            $this->call(ContractingFinanceSeeder::class);
        }

        // Real-estate demo data for tenant #1 (idempotent, additive)
        if ($demo) {
            $this->call(RealEstateSeeder::class);
        }

        // Sprint 6 polish demo: supplier payment, rent ledger, HR expiries,
        // portal notification (idempotent, additive)
        if ($demo) {
            $this->call(PolishSeeder::class);
        }

        // Sprint 19: UPC company profile + priced package per service
        $this->call(ProfilesPackagesSeeder::class);

        // Sprint 8 workforce demo: engineers/workers/technicians, crews,
        // shifts, attendance, custody, skills (idempotent, additive)
        if ($demo) {
            $this->call(WorkforceSeeder::class);
        }

        // Sprint 25: Eng. Nour complete engineer account (demo password,
        // local/staging only — same gating as the other demo accounts)
        if ($demo) {
            $this->call(EngNourSeeder::class);
        }
    }
}
