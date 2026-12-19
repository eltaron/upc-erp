<?php

namespace App\Saas;

use App\Models\Tenant;

/**
 * Holds the tenant resolved for the current request / console run.
 * Bound as a singleton; ResolveTenant middleware sets it per request.
 * When no tenant is set (console, seeders, platform jobs) tenant scopes
 * are inactive so platform-level work can see everything.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function has(): bool
    {
        return $this->tenant !== null;
    }

    /** Run a callback as a given tenant, restoring the previous context after. */
    public function runAs(?Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;
        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }

    /** Run a callback with no tenant scope (platform-level access). */
    public function withoutTenant(callable $callback): mixed
    {
        return $this->runAs(null, $callback);
    }
}
