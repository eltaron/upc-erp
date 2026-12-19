<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current tenant for every web request:
 * subdomain (when SAAS_BASE_DOMAIN is set) → X-Tenant-Slug header →
 * session → configured default tenant. The default keeps a fresh local
 * install working with zero configuration.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolve($request);

        if ($tenant) {
            app(TenantContext::class)->set($tenant);
            $request->attributes->set('tenant', $tenant);

            // A tenant user signed in under another tenant's address is
            // refused (platform admins may cross tenants).
            $user = $request->user();
            if ($user && ! empty($user->tenant_id) && (int) $user->tenant_id !== $tenant->id
                && empty($user->is_platform_admin)) {
                abort(403, 'This account belongs to a different company.');
            }

            // Suspended tenant: its staff are blocked from the ERP
            // (platform admins keep access so they can reactivate it).
            if ($tenant->isSuspended() && $user && empty($user->is_platform_admin)
                && (int) ($user->tenant_id ?? 0) === $tenant->id
                && $request->is('erp', 'erp/*') && ! $request->is('erp/logout')) {
                abort(403, 'This company account is suspended. Please contact the platform administrator.');
            }
        }

        try {
            return $next($request);
        } finally {
            // Never leak tenant context into the next request/job/test.
            app(TenantContext::class)->set(null);
        }
    }

    private function resolve(Request $request): ?Tenant
    {
        // 1) Subdomain: acme.example.com
        $baseDomain = config('saas.base_domain');
        if ($baseDomain) {
            $host = $request->getHost();
            if (str_ends_with($host, '.'.$baseDomain)) {
                $slug = substr($host, 0, -strlen('.'.$baseDomain));
                if ($slug && ! in_array($slug, ['www', 'app'], true)) {
                    return Tenant::where('slug', $slug)->first()
                        ?? abort(404, 'Unknown company.');
                }
            }
        }

        // 2) Header (local dev / tests / API clients), 3) session, 4) default
        $slug = $request->header(config('saas.tenant_header'))
            ?: $request->session()->get('tenant_slug')
            ?: config('saas.default_tenant');

        return $slug ? Tenant::where('slug', $slug)->first() : null;
    }
}
