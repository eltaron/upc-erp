<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Saas\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tenant isolation for the single-database SaaS model.
 *
 * - Queries are scoped to the current tenant when one is resolved.
 *   Rows with tenant_id = NULL are shared/platform rows (e.g. platform
 *   admin users) and stay visible; all seeded business data is backfilled
 *   to tenant #1 by SaasSeeder, so NULL never means "another tenant".
 * - New records are stamped with the current tenant automatically,
 *   unless tenant_id was set explicitly (provisioning, imports).
 * - No tenant resolved (console/seeders/platform) = no scoping.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null) {
                $table = $query->getModel()->getTable();
                $query->where(function (Builder $q) use ($table, $tenantId) {
                    $q->where($table.'.tenant_id', $tenantId)
                        ->orWhereNull($table.'.tenant_id');
                });
            }
        });

        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $model->tenant_id = app(TenantContext::class)->id();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Query without the tenant scope (platform-level access). */
    public static function withoutTenantScope(): Builder
    {
        return static::query()->withoutGlobalScope('tenant');
    }
}
