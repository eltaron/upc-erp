<?php

namespace App\Models;

use App\Saas\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value site & company settings.
 *
 * Two layers (Sprint 5):
 *  - global `settings` table = platform defaults (key is PK)
 *  - `tenant_settings` = per-tenant overrides (tenant_id + key unique)
 * Reads merge tenant overrides over global defaults for the resolved
 * tenant; writes go to the tenant layer when a tenant is resolved,
 * otherwise to the global layer (platform/console). Use writeGlobal()
 * for explicit platform settings.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    private const CACHE = 'upc.settings';

    /** All settings as [key => value] for the current tenant (merged, cached). */
    public static function allCached(): array
    {
        $tenantId = static::resolvedTenantId();

        return Cache::rememberForever(self::cacheKey($tenantId), function () use ($tenantId) {
            $all = static::query()->pluck('value', 'key')->all();
            if ($tenantId !== null && Schema::hasTable('tenant_settings')) {
                $overrides = TenantSetting::where('tenant_id', $tenantId)->pluck('value', 'key')->all();
                $all = array_merge($all, $overrides);
            }

            return $all;
        });
    }

    /** Global (platform) settings only, ignoring tenant overrides. */
    public static function allGlobal(): array
    {
        return Cache::rememberForever(self::cacheKey(null), fn () => static::query()->pluck('value', 'key')->all());
    }

    /** Dot-notation read: Setting::read('contact.phone') */
    public static function read(string $path, mixed $default = null): mixed
    {
        return Arr::get(static::allCached(), $path, $default);
    }

    /** Write to the current tenant's layer (or global when no tenant resolved). */
    public static function write(string $key, mixed $value): void
    {
        $tenantId = static::resolvedTenantId();
        if ($tenantId !== null && Schema::hasTable('tenant_settings')) {
            TenantSetting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value],
            );
            Cache::forget(self::cacheKey($tenantId));

            return;
        }
        static::writeGlobal($key, $value);
    }

    /** Write a platform/global setting, visible as fallback to every tenant. */
    public static function writeGlobal(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::cacheKey(null));
        // Tenant caches merge global values, so they must refresh too.
        if (Schema::hasTable('tenants')) {
            foreach (Tenant::pluck('id') as $id) {
                Cache::forget(self::cacheKey((int) $id));
            }
        }
    }

    /**
     * Tenant whose settings layer applies: the resolved tenant, else the
     * default tenant (site/console reads see tenant #1's settings, which is
     * the legacy single-company behaviour). Null before SaaS seeding.
     */
    private static function resolvedTenantId(): ?int
    {
        $tenantId = app(TenantContext::class)->id();
        if ($tenantId !== null) {
            return $tenantId;
        }
        if (! Schema::hasTable('tenants')) {
            return null;
        }

        return Tenant::where('slug', config('saas.default_tenant', 'upc'))->value('id');
    }

    private static function cacheKey(?int $tenantId): string
    {
        return self::CACHE.'.'.($tenantId ?? 'global');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::cacheKey(null)));
        static::deleted(fn () => Cache::forget(self::cacheKey(null)));
    }
}
