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
            // Sprint 21 account packages (engineer=basic tier,
            // contracting/real-estate=pro tier, combined=enterprise tier)
            'engineer' => ['SA' => 199, 'EG' => 1499],
            'contracting' => ['SA' => 499, 'EG' => 2999],
            'real-estate' => ['SA' => 499, 'EG' => 2999],
            'combined' => ['SA' => 999, 'EG' => 5999],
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

        // Sprint 25 — UPC as a complete account of its own SaaS. UPC runs
        // BOTH contracting and real-estate data/modules (units, booking,
        // after-sales maintenance), so its honest account type is
        // "combined" — the contracting-only package would cut off the
        // real-estate modules its existing data uses. Identity fields are
        // filled only when empty so site-panel edits survive a re-seed.
        $identity = array_filter([
            'display_name' => empty($tenant->display_name) ? 'الترا بروجرس للمقاولات — UPC' : null,
            'logo_path' => empty($tenant->logo_path) ? '/assets/img/brand/logo-dark.png' : null,
            'account_type' => empty($tenant->account_type) ? 'combined' : null,
            'company_type' => empty($tenant->company_type) ? 'general-contracting' : null,
            'specializations' => empty($tenant->specializations) ? [
                'مقاولات عامة', 'أعمال MEP', 'كهرباء', 'تكييف HVAC', 'مكافحة حريق',
                'طاقة شمسية', 'تشطيبات', 'صيانة وتشغيل', 'تطوير عقاري',
            ] : null,
            'theme' => empty($tenant->theme) ? 'upc' : null,
            'site_published' => $tenant->site_published === null ? true : null,
            'market' => empty($tenant->market) ? config('saas.default_market', 'SA') : null,
        ], fn ($v) => $v !== null);
        if ($identity) {
            $tenant->update($identity);
        }

        // Legacy enterprise tier → combined account package (same price,
        // unlimited limits, all modules). A plan Ahmed later chooses in
        // the platform panel is left untouched on re-seed.
        $subscription = Subscription::where('tenant_id', $tenant->id)->first();
        if (! $subscription || $subscription->plan?->slug === 'enterprise') {
            Subscription::updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'plan_id' => $plans['combined']->id,
                    'status' => 'active',
                    'current_period_start' => now(),
                    'current_period_end' => now()->addYear(),
                ]
            );
        }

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

        // Sprint 21 — the four sellable account packages.
        $engineer = [
            'dashboard', 'notifications', 'projects', 'tasks', 'documents',
            'daily-reports', 'drawings', 'meetings', 'profiles',
            'reports', 'settings', 'billing',
        ];
        // Sprint 22: after-sales maintenance is a real-estate module, so the
        // contracting package excludes it along with real-estate/booking.
        $contracting = array_values(array_diff($pro, ['real-estate', 'online-booking', 'maintenance']));
        $realEstate = [
            'dashboard', 'notifications', 'cms', 'inquiries',
            'crm', 'quotations', 'projects', 'tasks', 'documents',
            'clients', 'client-requests',
            'finance', 'invoices', 'payments', 'expenses', 'contracts',
            'reports', 'finance-reports', 'users', 'roles', 'settings', 'audit', 'billing',
            'employees', 'attendance', 'leaves',
            'real-estate', 'online-booking', 'maintenance',
            'e-signature', 'e-invoicing', 'accounting', 'ai-assistant', 'messaging',
            'profiles', 'service-packages',
        ];
        $feat = fn (array $pairs) => array_map(fn ($x) => ['ar' => $x[0], 'en' => $x[1]], $pairs);

        return [
            ['slug' => 'basic', 'name' => 'Basic', 'price_monthly' => 199, 'currency' => 'SAR',
                'account_type' => null, 'name_ar' => null, 'description' => null,
                'description_ar' => null, 'features' => null,
                'modules' => $basic, 'limits' => ['users' => 5, 'clients' => 50, 'projects' => 20, 'units' => 50, 'storage_mb' => 1024],
                'is_active' => true, 'trial_days' => 14, 'sort' => 1],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 499, 'currency' => 'SAR',
                'account_type' => null, 'name_ar' => null, 'description' => null,
                'description_ar' => null, 'features' => null,
                'modules' => $pro, 'limits' => ['users' => 25, 'clients' => 500, 'projects' => 200, 'units' => 500, 'storage_mb' => 10240],
                'is_active' => true, 'trial_days' => 14, 'sort' => 2],
            ['slug' => 'enterprise', 'name' => 'Enterprise', 'price_monthly' => 999, 'currency' => 'SAR',
                'account_type' => null, 'name_ar' => null, 'description' => null,
                'description_ar' => null, 'features' => null,
                'modules' => ['*'], 'limits' => ['users' => null, 'clients' => null, 'projects' => null, 'units' => null, 'storage_mb' => null],
                'is_active' => true, 'trial_days' => 14, 'sort' => 3],

            ['slug' => 'engineer', 'name' => 'Engineer Account', 'name_ar' => 'حساب مهندس',
                'account_type' => 'engineer', 'price_monthly' => 199, 'currency' => 'SAR',
                'description' => 'For individual engineers: follow your work, tasks and documents, and publish a strong public profile and CV that wins you projects.',
                'description_ar' => 'للمهندس الفرد: تابع شغلك ومهامك ومستنداتك، وانشر بروفايل وسيرة ذاتية قوية تجيب لك مشاريع.',
                'features' => $feat([
                    ['بروفايل عام احترافي + CV قابل للطباعة والمشاركة', 'Professional public profile + printable, shareable CV'],
                    ['متابعة المشاريع والمهام والتقارير اليومية', 'Track projects, tasks and daily reports'],
                    ['مستندات ورسومات واجتماعات في مكان واحد', 'Documents, drawings and meetings in one place'],
                    ['حساب فردي واحد — مثالي للعمل الحر', 'Single-user account — ideal for freelancing'],
                ]),
                'modules' => $engineer,
                'limits' => ['users' => 1, 'clients' => 20, 'projects' => 20, 'units' => 0, 'storage_mb' => 2048],
                'is_active' => true, 'trial_days' => 14, 'sort' => 11],
            ['slug' => 'contracting', 'name' => 'Contracting Company', 'name_ar' => 'شركة مقاولات',
                'account_type' => 'contracting', 'price_monthly' => 499, 'currency' => 'SAR',
                'description' => 'Full ERP for contracting companies: projects, BOQ, workforce and payroll, equipment, finance, e-invoicing and an offline field app.',
                'description_ar' => 'نظام ERP كامل لشركات المقاولات: مشاريع ومقايسات، عمالة ورواتب، معدات، مالية وفوترة إلكترونية، وتطبيق ميداني يعمل بدون إنترنت.',
                'features' => $feat([
                    ['مشاريع ومقايسات BOQ ومستخلصات ومقاولين باطن', 'Projects, BOQ, progress certificates and subcontractors'],
                    ['عمالة وحضور ورواتب وتطبيق PWA ميداني أوفلاين', 'Workforce, attendance, payroll and offline field PWA'],
                    ['محاسبة قيد مزدوج وفوترة إلكترونية ZATCA / ETA', 'Double-entry accounting and ZATCA / ETA e-invoicing'],
                    ['معدات وتتبع GPS وصيانة وقائية', 'Equipment, GPS tracking and preventive maintenance'],
                    ['مساعد ذكاء اصطناعي بالعربية وواتساب / تيليجرام', 'Arabic AI assistant plus WhatsApp / Telegram'],
                ]),
                'modules' => $contracting,
                'limits' => ['users' => 25, 'clients' => 500, 'projects' => 200, 'units' => 0, 'storage_mb' => 10240],
                'is_active' => true, 'trial_days' => 14, 'sort' => 12],
            ['slug' => 'real-estate', 'name' => 'Real-Estate Company', 'name_ar' => 'شركة عقارات',
                'account_type' => 'real-estate', 'price_monthly' => 499, 'currency' => 'SAR',
                'description' => 'For real-estate companies: developments and units, online booking, CRM and deals, installments, leases and after-sales maintenance.',
                'description_ar' => 'لشركات العقارات: مشروعات ووحدات، حجز أونلاين، CRM وصفقات، أقساط وإيجارات، وصيانة ما بعد البيع.',
                'features' => $feat([
                    ['مشروعات ووحدات وحجز أونلاين مع عربون', 'Developments, units and online booking with deposits'],
                    ['CRM كامل: عملاء محتملون وصفقات ووسطاء وعمولات', 'Full CRM: leads, deals, brokers and commissions'],
                    ['عقود بيع وأقساط وغرامات تأخير وإيجارات', 'Sale contracts, installments, late fees and leases'],
                    ['صيانة ما بعد البيع بمستويات خدمة SLA', 'After-sales maintenance with SLA tracking'],
                    ['محاسبة وفوترة إلكترونية ومساعد عربي ذكي', 'Accounting, e-invoicing and Arabic AI assistant'],
                ]),
                'modules' => $realEstate,
                'limits' => ['users' => 25, 'clients' => 1000, 'projects' => 50, 'units' => 500, 'storage_mb' => 10240],
                'is_active' => true, 'trial_days' => 14, 'sort' => 13],
            ['slug' => 'combined', 'name' => 'Contracting + Real Estate', 'name_ar' => 'مقاولات وعقارات معاً',
                'account_type' => 'combined', 'price_monthly' => 999, 'currency' => 'SAR',
                'description' => 'Everything in one workspace for groups that build and sell: all contracting and real-estate modules with unlimited usage.',
                'description_ar' => 'كل شيء في مساحة عمل واحدة للمجموعات التي تبني وتبيع: كل وحدات المقاولات والعقارات بحدود استخدام مفتوحة.',
                'features' => $feat([
                    ['كل وحدات المقاولات والعقارات معاً', 'All contracting and real-estate modules together'],
                    ['من التطوير والتنفيذ حتى البيع والصيانة', 'From development and construction to sales and maintenance'],
                    ['حدود استخدام مفتوحة للمستخدمين والمشاريع والوحدات', 'Unlimited users, projects and units'],
                    ['كل الإضافات: AI عربي، OCR، توقيع إلكتروني، GPS', 'Every add-on: Arabic AI, OCR, e-signatures, GPS'],
                ]),
                'modules' => ['*'],
                'limits' => ['users' => null, 'clients' => null, 'projects' => null, 'units' => null, 'storage_mb' => null],
                'is_active' => true, 'trial_days' => 14, 'sort' => 14],
        ];
    }
}
