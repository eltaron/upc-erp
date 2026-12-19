<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\TenantTables;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS bootstrap: starter plans, tenant #1 (the existing company and its
 * data), an active subscription for it, and backfill of every legacy row
 * (tenant_id NULL) to tenant #1. Idempotent — safe to re-run.
 */
class SaasSeeder extends Seeder
{
    public function run(): void
    {
        $plans = collect($this->plans())->mapWithKeys(fn (array $p) => [
            $p['slug'] => Plan::updateOrCreate(['slug' => $p['slug']], $p),
        ]);

        // Dual-market pricing (approved): SA SAR + EG EGP, before VAT.
        $regional = [
            'basic' => ['SA' => 199, 'EG' => 1499],
            'pro' => ['SA' => 499, 'EG' => 2999],
            'enterprise' => ['SA' => 999, 'EG' => 5999],
        ];
        foreach ($regional as $slug => $markets) {
            foreach ($markets as $market => $amount) {
                PlanPrice::updateOrCreate(
                    ['plan_id' => $plans[$slug]->id, 'market' => $market],
                    ['currency' => config("saas.markets.{$market}.currency"), 'price_monthly' => $amount]
                );
            }
        }

        $tenant = Tenant::updateOrCreate(
            ['slug' => config('saas.default_tenant', 'upc')],
            ['name' => env('SAAS_DEFAULT_TENANT_NAME', 'UPC'), 'status' => 'active']
        );

        if (empty($tenant->market)) {
            $tenant->update(['market' => config('saas.default_market', 'SA')]);
        }

        Subscription::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'plan_id' => $plans['enterprise']->id,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
            ]
        );

        // Existing company data becomes tenant #1's data.
        foreach (TenantTables::all() as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenant->id]);
            }
        }

        // The seeded administrator is also the platform admin.
        $admin = User::withoutTenantScope()
            ->where('email', env('UPC_ADMIN_EMAIL', 'admin@ultra-progress.com'))
            ->first()
            ?? User::withoutTenantScope()->whereHas('role', fn ($q) => $q->where('slug', 'admin'))->first();
        $admin?->forceFill(['is_platform_admin' => true])->save();
    }

    private function plans(): array
    {
        $basic = [
            'dashboard', 'notifications', 'cms', 'inquiries',
            'crm', 'quotations', 'projects', 'tasks', 'documents',
            'clients', 'client-requests',
            'finance', 'invoices', 'payments', 'expenses', 'contracts',
            'suppliers', 'purchase-orders', 'inventory',
            'reports', 'finance-reports', 'users', 'roles', 'settings', 'audit', 'billing',
        ];
        $pro = array_merge($basic, [
            'daily-reports', 'rfi', 'submittals', 'drawings', 'qaqc',
            'safety', 'meetings', 'fleet',
            'employees', 'attendance', 'leaves', 'payroll', 'timesheets', 'contracting', 'real-estate', 'workforce', 'pwa', 'online-booking', 'maintenance', 'equipment-tracking', 'ocr', 'e-signature', 'e-invoicing', 'accounting', 'ai-assistant', 'messaging', 'profiles', 'service-packages',
        ]);

        return [
            ['slug' => 'basic', 'name' => 'Basic', 'price_monthly' => 199, 'currency' => 'SAR',
                'modules' => $basic, 'limits' => ['users' => 5, 'clients' => 50, 'projects' => 20, 'units' => 50, 'storage_mb' => 1024],
                'is_active' => true, 'trial_days' => 14, 'sort' => 1],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 499, 'currency' => 'SAR',
                'modules' => $pro, 'limits' => ['users' => 25, 'clients' => 500, 'projects' => 200, 'units' => 500, 'storage_mb' => 10240],
                'is_active' => true, 'trial_days' => 14, 'sort' => 2],
            ['slug' => 'enterprise', 'name' => 'Enterprise', 'price_monthly' => 999, 'currency' => 'SAR',
                'modules' => ['*'], 'limits' => ['users' => null, 'clients' => null, 'projects' => null, 'units' => null, 'storage_mb' => null],
                'is_active' => true, 'trial_days' => 14, 'sort' => 3],
        ];
    }
}
