<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\PortfolioProject;
use App\Models\Profile;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;

/**
 * Sprint 19 — UPC as a customer of its own SaaS: tenant #1 gets a public
 * company profile (with its portfolio projects) and a priced package for
 * every website service so customers can be charged online.
 * Package prices are editable placeholders — Ahmed sets the real prices.
 */
class ProfilesPackagesSeeder extends Seeder
{
    use ReadsSeedData;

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

        // UPC company profile (tenant #1 as a SaaS customer workspace).
        // Sprint 25: complete from the existing company data (site.json) —
        // ALL portfolio projects (was capped at 12), real contact details,
        // timeline as experience, ISO/quality certificates by name.
        $site = $this->data('site');
        $s = $site['settings'];
        $projects = PortfolioProject::withoutTenantScope()
            ->where('tenant_id', $tid)->orderBy('sort')->get()
            ->map(fn ($p) => [
                'title' => $p->getTranslation('title', 'ar', false) ?: $p->getTranslation('title', 'en', false),
                'role' => $p->status, 'year' => $p->year,
                'summary' => mb_substr(strip_tags((string) ($p->getTranslation('description', 'ar', false) ?? '')), 0, 200),
            ])->all();
        if (! $projects) { // production seed without demo content: source file
            $projects = collect($site['projects'])->map(fn ($p) => [
                'title' => $p['title']['ar'] ?? $p['title']['en'] ?? $p['id'],
                'role' => $p['status'] ?? null, 'year' => $p['year'] ?? null,
                'summary' => mb_substr(strip_tags((string) ($p['desc']['ar'] ?? '')), 0, 200),
            ])->all();
        }
        $certificates = Certificate::withoutTenantScope()->where('tenant_id', $tid)
            ->orderBy('sort')->get()
            ->map(fn ($c) => ['name' => ($c->getTranslation('title', 'ar', false) ?: $c->getTranslation('title', 'en', false))
                .($c->code ? ' ('.$c->code.')' : '')])->all();
        if (! $certificates) {
            $certificates = collect($site['certificates'])->map(fn ($c) => [
                'name' => ($c['title']['ar'] ?? $c['title']['en'] ?? $c['id']).(! empty($c['code']) ? ' ('.$c['code'].')' : ''),
            ])->all();
        }
        Profile::withoutTenantScope()->updateOrCreate(
            ['slug' => 'upc'],
            [
                'tenant_id' => $tid, 'type' => 'company',
                'name' => ($s['name']['ar'] ?? 'شركة الترا بروجرس للمقاولات').' — UPC',
                'headline' => $s['tagline']['ar'] ?? 'مقاولات عامة وأعمال MEP وطاقة شمسية',
                'bio' => $s['about']['ar'] ?? null,
                'photo' => '/assets/img/brand/logo-dark.png',
                'location' => $s['address']['ar'] ?? null,
                'email' => $s['email'] ?? null,
                'phone' => $s['phone'] ?? null,
                'skills' => $s['marquee']['ar'] ?? ['مقاولات عامة', 'أعمال MEP', 'طاقة شمسية'],
                'experience' => collect($site['timeline'] ?? [])->map(fn ($t) => [
                    'title' => $t['title']['ar'] ?? $t['title']['en'] ?? '',
                    'company' => $s['name']['ar'] ?? 'UPC',
                    'from' => (string) ($t['year'] ?? ''), 'to' => '',
                    'summary' => $t['text']['ar'] ?? $t['text']['en'] ?? '',
                ])->all(),
                'projects' => $projects,
                'certifications' => $certificates,
                'socials' => array_filter([
                    'whatsapp' => ! empty($s['whatsapp']) ? 'https://wa.me/'.$s['whatsapp'] : null,
                    'website' => ! empty($s['website']) ? 'https://'.$s['website'] : null,
                ]),
                'meta' => [
                    'name_en' => $s['name']['en'] ?? null,
                    'founded' => $s['founded'] ?? null,
                    'cr_number' => $s['crNumber'] ?? null,
                    'chamber_no' => $s['chamberNo'] ?? null,
                    'license' => $s['license'] ?? null,
                    'email2' => $s['email2'] ?? null,
                ],
                'published' => true, 'theme' => 'upc',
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
