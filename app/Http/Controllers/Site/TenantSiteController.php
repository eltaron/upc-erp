<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\View\View;

/**
 * Sprint 23 — public website for every tenant account: /site/{slug}.
 * Rendered server-side from tenant + profile + services/packages data
 * with the tenant's chosen theme. Suspended or unpublished → 404.
 * All queries are explicitly tenant-scoped (withoutTenantScope +
 * tenant_id) so shared/NULL rows of another tenant never leak in.
 */
class TenantSiteController extends Controller
{
    public function show(string $slug): View
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_unless($tenant->isSitePublished(), 404);

        $profile = $tenant->publicProfile();

        $services = Service::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->where('published', true)
            ->orderBy('sort')->get();

        $packages = $tenant->entitledTo('service-packages')
            ? ServicePackage::withoutTenantScope()
                ->where('tenant_id', $tenant->id)->where('published', true)
                ->orderBy('sort')->get()
            : collect();

        $projects = $tenant->entitledTo('projects')
            ? PortfolioProject::withoutTenantScope()
                ->where('tenant_id', $tenant->id)->where('published', true)
                ->orderBy('sort')->limit(12)->get()
            : collect();

        $units = ($tenant->entitledTo('real-estate') || $tenant->entitledTo('online-booking'))
            ? Unit::withoutTenantScope()
                ->where('tenant_id', $tenant->id)->where('status', 'available')
                ->latest()->limit(12)->get()
            : collect();

        return view('site.tenant', [
            'tenant' => $tenant,
            'profile' => $profile,
            'theme' => $tenant->siteTheme(),
            'services' => $services,
            'packages' => $packages,
            'projects' => $projects,
            'units' => $units,
        ]);
    }
}
