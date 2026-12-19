<?php

namespace App\Saas;

use App\Models\Client;
use App\Models\Media;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Plan quota enforcement. Limits live in plans.limits
 * ({users, clients, projects, units, storage_mb}); null or -1 = unlimited.
 * Usage is always counted for the tenant explicitly (platform-safe).
 */
class QuotaService
{
    public const KEYS = ['users', 'clients', 'projects', 'units', 'storage_mb'];

    /** resource name (generic API) => quota key */
    public const RESOURCE_KEYS = [
        'users' => 'users',
        'clients' => 'clients',
        'jobs' => 'projects',
        'units' => 'units',
    ];

    public static function usage(Tenant $tenant): array
    {
        return [
            'users' => User::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'clients' => Client::withoutTenantScope()->where('tenant_id', $tenant->id)
                ->where('portal_access', true)->count(),
            'projects' => Project::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'units' => Unit::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'storage_mb' => self::storageMb($tenant),
        ];
    }

    /** Media library bytes for the tenant, in MB (cheap: stored size column). */
    public static function storageMb(Tenant $tenant): float
    {
        $bytes = (float) Media::withoutTenantScope()->where('tenant_id', $tenant->id)->sum('size');

        return round($bytes / 1048576, 2);
    }

    public static function limitFor(Tenant $tenant, string $key): ?int
    {
        $plan = $tenant->plan();
        if (! $plan) {
            return null; // no subscription = unrestricted (legacy install)
        }
        $limit = $plan->limit($key);

        return ($limit === null || $limit < 0) ? null : $limit;
    }

    /** Usage vs limits rows for UI/API display. */
    public static function summary(Tenant $tenant): array
    {
        $usage = self::usage($tenant);
        $out = [];
        foreach (self::KEYS as $key) {
            $limit = self::limitFor($tenant, $key);
            $out[$key] = [
                'usage' => $usage[$key],
                'limit' => $limit,
                'unlimited' => $limit === null,
                'percent' => $limit ? min(100, round($usage[$key] / $limit * 100, 1)) : null,
            ];
        }

        return $out;
    }

    public static function exceeded(Tenant $tenant, string $key, int $adding = 1): bool
    {
        $limit = self::limitFor($tenant, $key);
        if ($limit === null) {
            return false;
        }

        return self::usage($tenant)[$key] + $adding > $limit;
    }

    /** Throw a clear 403 quota error (AR/EN) when the tenant is at its limit. */
    public static function guard(Tenant $tenant, string $key): void
    {
        if (! self::exceeded($tenant, $key)) {
            return;
        }
        $limit = self::limitFor($tenant, $key);
        $usage = self::usage($tenant)[$key];
        $label = [
            'users' => tr('المستخدمين', 'users'),
            'clients' => tr('عملاء البوابة', 'portal clients'),
            'projects' => tr('المشاريع', 'projects'),
            'units' => tr('الوحدات', 'units'),
            'storage_mb' => tr('التخزين', 'storage'),
        ][$key] ?? $key;

        throw new HttpResponseException(response()->json([
            'message' => tr(
                "تم الوصول لحد الخطة في $label ($usage/$limit). رقِّ الخطة لإضافة المزيد.",
                "Plan limit reached for $label ($usage/$limit). Upgrade your plan to add more."
            ),
            'quota' => ['key' => $key, 'limit' => $limit, 'usage' => $usage],
        ], 403));
    }
}
