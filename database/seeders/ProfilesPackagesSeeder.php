<?php

namespace Database\Seeders;

use App\Models\PortfolioProject;
use App\Models\Profile;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Sprint 19 — UPC as a customer of its own SaaS: tenant #1 gets a public
 * company profile (with its portfolio projects) and a priced package for
 * every website service so customers can be charged online.
 * Package prices are editable placeholders — Ahmed sets the real prices.
 */
class ProfilesPackagesSeeder extends Seeder
{
    /** Placeholder starting prices (SAR, excl. VAT) by service slug keyword. */
    private const PRICE_HINTS = [
        'solar' => 15000, 'mep' => 25000, 'electrical' => 12000, 'hvac' => 18000,
        'plumbing' => 9000, 'finishing' => 20000, 'construction' => 50000,
        'contracting' => 50000, 'design' => 8000, 'maintenance' => 3000,
    ];

    public function run(): void
    {
        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        if (! $tenant) {
            return;
        }
        $tid = $tenant->id;

        // UPC company profile (tenant #1 as a SaaS customer workspace)
        $projects = PortfolioProject::withoutTenantScope()
            ->where('tenant_id', $tid)->orderBy('sort')->limit(12)->get()
            ->map(fn ($p) => [
                'title' => $p->getTranslation('title', 'ar', false) ?: $p->getTranslation('title', 'en', false),
                'role' => $p->status, 'year' => null,
                'summary' => mb_substr(strip_tags((string) ($p->getTranslation('description', 'ar', false) ?? '')), 0, 200),
            ])->all();
        Profile::withoutTenantScope()->updateOrCreate(
            ['slug' => 'upc'],
            [
                'tenant_id' => $tid, 'type' => 'company',
                'name' => 'UPC — Ultra Progress Contracting',
                'headline' => 'مقاولات عامة وأعمال MEP وطاقة شمسية',
                'bio' => 'شركة الترا بروجرس للمقاولات — عميل على منصة SaaS الخاصة بنا، '
                    .'تدير مشاريعها وعملاءها وقواها العاملة من مساحة عمل واحدة.',
                'location' => 'Saudi Arabia / Egypt',
                'skills' => ['General Contracting', 'MEP', 'Solar Energy', 'Real Estate Development'],
                'projects' => $projects,
                'published' => true,
            ]
        );

        // One priced package per website service
        foreach (Service::withoutTenantScope()->where('tenant_id', $tid)->orderBy('sort')->get() as $i => $service) {
            $price = 10000;
            foreach (self::PRICE_HINTS as $keyword => $hint) {
                if (str_contains($service->slug, $keyword)) {
                    $price = $hint;
                    break;
                }
            }
            ServicePackage::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => $tid, 'slug' => $service->slug.'-package'],
                [
                    'service_id' => $service->id,
                    'name' => ($service->getTranslation('title', 'en', false) ?: $service->slug).' Package',
                    'name_ar' => 'باقة '.($service->getTranslation('title', 'ar', false) ?: $service->slug),
                    'description' => $service->getTranslation('text', 'ar', false),
                    'price' => $price, 'currency' => $tenant->currency ?: 'SAR',
                    'billing_period' => 'per_project',
                    'features' => $service->getTranslation('items', 'ar', false) ?: [],
                    'published' => true, 'sort' => $i,
                ]
            );
        }
    }
}
