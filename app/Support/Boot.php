<?php

namespace App\Support;

use App\Erp\Registry;
use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Models\Certificate;
use App\Models\Equipment;
use App\Models\PortfolioProject;
use Illuminate\Support\Facades\Schema;

/**
 * Builds window.UPC_BOOT — the bridge between Laravel and the browser UI.
 * The browser store (UPC.store) reads `data` first, then lazily fetches
 * other collections from `api` (ERP / portal only).
 */
class Boot
{
    public static function site(array $params = []): array
    {
        $rows = fn (string $res, $query = null) => ($query ?? Registry::get($res)['model']::query()->orderBy('sort'))
            ->get()->map(fn ($m) => ResourceMapper::for($res)->toUi($m))->values();

        $data = [];
        foreach (Registry::SETTINGS as $key) {
            if ($key !== 'company') {
                $data[$key] = SettingsBridge::get($key);
            }
        }
        $data += [
            'categories' => $rows('categories'),
            'projects' => $rows('projects', PortfolioProject::published()->with('images')),
            'services' => $rows('services', Registry::get('services')['model']::query()->where('published', true)->orderBy('sort')),
            'partners' => $rows('partners'),
            'certificates' => $rows('certificates', Certificate::query()->orderBy('sort')),
            'records' => $rows('records'),
            'equipment' => $rows('equipment', Equipment::onWebsite()),
        ];

        return array_merge(self::base('site', null, $data, url('site-api'), false), ['params' => $params]);
    }

    /**
     * Standalone personal pages: no API. The company's published portfolio is
     * shipped read-only so a profile (e.g. the GM's) can list every UPC project.
     */
    public static function profile(bool $withProjects = false): array
    {
        $data = [];
        if ($withProjects) {
            $map = fn (string $res, $query) => $query->get()->map(fn ($m) => ResourceMapper::for($res)->toUi($m))->values();
            $data = [
                'projects' => $map('projects', PortfolioProject::published()->with('images')),
                'categories' => $map('categories', Registry::get('categories')['model']::query()->orderBy('sort')),
            ];
        }

        return self::base('profile', null, $data, '', false);
    }

    public static function erp(): array
    {
        $u = auth('web')->user();
        $user = $u ? ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role?->slug, 'isPlatformAdmin' => $u->isPlatformAdmin(), 'platformUrl' => $u->isPlatformAdmin() ? route('platform.dashboard') : null] : null;

        $tenant = app(\App\Saas\TenantContext::class)->get();
        $plan = $tenant?->plan();

        return self::base('erp', $user, [], url('erp/api'), true) + [
            'logout' => route('erp.logout'),
            'sortable' => self::sortable(),
            // Sprint 22: package entitlements for the ERP menu — the JS
            // shell hides modules outside the tenant's package.
            // modules = null means unrestricted (no plan / '*').
            'plan' => $plan ? [
                'slug' => $plan->slug,
                'name' => $plan->displayName(),
                'accountType' => $plan->account_type,
                'modules' => in_array('*', $plan->modules ?? [], true) ? null : array_values($plan->modules ?? []),
            ] : null,
        ];
    }

    public static function portal(): array
    {
        $c = auth('client')->user();
        $user = $c ? ['id' => $c->id, 'clientId' => $c->id, 'name' => $c->displayName(), 'email' => $c->email] : null;

        return self::base('portal', $user, [], url('portal/api'), true) + ['logout' => route('portal.logout')];
    }

    private static function base(string $scope, ?array $user, array $data, string $api, bool $lazy): array
    {
        return [
            'scope' => $scope,
            'locale' => app()->getLocale(),
            'base' => url('/').'/',
            'api' => $api,
            'csrf' => csrf_token(),
            'user' => $user,
            'data' => $data,
            'lazy' => $lazy,
            'params' => [],
            'tenant' => app(\App\Saas\TenantContext::class)->get()?->branding(),
        ];
    }

    /** UI collections whose table has a `sort` column (drag & drop order is persisted) */
    private static function sortable(): array
    {
        return cache()->rememberForever('upc.sortable', fn () => collect(Registry::all())
            ->filter(fn ($d) => Schema::hasColumn((new $d['model'])->getTable(), 'sort'))
            ->keys()->values()->all());
    }
}
