<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\Tenant;
use App\Saas\SiteTheme;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Sprint 23 — tenant control panel (/erp/site-panel).
 *
 * Tenant-admin only (role with 'settings', same convention as billing/
 * branding/seats) and own tenant only: the resolved tenant must be the
 * user's tenant, so cross-tenant edits are impossible even with a
 * forged X-Tenant-Slug header. Services/packages additionally require
 * the 'service-packages' package entitlement and are always queried
 * with an explicit tenant_id (shared NULL rows are never editable).
 */
class SitePanelController extends Controller
{
    private function tenant(Request $request): Tenant
    {
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);
        abort_unless(
            $request->user()->tenant_id === $tenant->id
            && $request->user()->canAccess('settings'),
            403,
            tr('لوحة الموقع لمدير الحساب فقط.', 'The site panel is for the account admin only.')
        );

        return $tenant;
    }

    private function guardServices(Tenant $tenant): void
    {
        abort_unless($tenant->entitledTo('service-packages'), 403,
            tr('إدارة الخدمات والباقات غير مشمولة في باقتك الحالية.', 'Services & packages are not included in your current package.'));
    }

    /** The tenant's editable profile, created on first panel visit if missing. */
    private function profile(Tenant $tenant, Request $request): Profile
    {
        return Profile::withoutTenantScope()->firstOrCreate(
            ['slug' => $tenant->slug],
            [
                'tenant_id' => $tenant->id, 'user_id' => $request->user()->id,
                'type' => $tenant->isEngineerAccount() ? 'engineer' : 'company',
                'name' => $tenant->branding()['name'],
                'theme' => $tenant->siteTheme(), 'published' => true,
            ]
        );
    }

    public function index(Request $request): View
    {
        $tenant = $this->tenant($request);
        $profile = $this->profile($tenant, $request);
        $canServices = $tenant->entitledTo('service-packages');

        return view('erp.site-panel', [
            'tenant' => $tenant,
            'profile' => $profile,
            'themes' => SiteTheme::THEMES,
            'theme' => $tenant->siteTheme(),
            'canServices' => $canServices,
            'services' => $canServices ? Service::withoutTenantScope()
                ->where('tenant_id', $tenant->id)->orderBy('sort')->get() : collect(),
            'packages' => $canServices ? ServicePackage::withoutTenantScope()
                ->where('tenant_id', $tenant->id)->orderBy('sort')->get() : collect(),
            'plan' => $tenant->plan(),
        ]);
    }

    /** Appearance + identity + contact/socials; reflects on public pages at once. */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $profile = $this->profile($tenant, $request);

        $data = $request->validate([
            'theme' => ['required', Rule::in(SiteTheme::slugs())],
            'display_name' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'logo_path' => ['nullable', 'string', 'max:500',
                'regex:#^(https?://|/)[^\s\"\'<>]*$#i'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'site_published' => ['nullable', 'boolean'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'string', 'max:500',
                'regex:#^(https?://|/)[^\s\"\'<>]*$#i'],
            'socials' => ['nullable', 'array'],
            'socials.*' => ['nullable', 'url', 'max:500'],
        ]);

        $logoPath = $data['logo_path'] ?? $tenant->logo_path;
        if ($request->hasFile('logo')) {
            $stored = $request->file('logo')
                ->store("uploads/tenant-{$tenant->id}/logo", 'public');
            $logoPath = '/storage/'.$stored;
        }

        $tenant->update([
            'theme' => $data['theme'],
            'display_name' => $data['display_name'] ?? $tenant->display_name,
            'primary_color' => $data['primary_color'] ?? null,
            'logo_path' => $logoPath,
            'site_published' => $request->boolean('site_published', true),
        ]);
        $profile->update([
            'theme' => $data['theme'],
            'name' => ($data['display_name'] ?? null) ?: $profile->name,
            'headline' => $data['headline'] ?? null,
            'bio' => $data['bio'] ?? null,
            'location' => $data['location'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'photo' => $data['photo'] ?? $profile->photo,
            'socials' => array_filter((array) ($data['socials'] ?? [])),
            'published' => true,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'theme' => $tenant->siteTheme(),
                'site_url' => $tenant->siteUrl(),
                'profile_url' => $profile->publicUrl(),
                'site_published' => $tenant->isSitePublished(),
            ]);
        }

        return back()->with('success', tr('تم حفظ مظهر الموقع — التغييرات ظاهرة الآن على صفحتك العامة.',
            'Site appearance saved — changes are live on your public page.'));
    }

    /* ------------------------- services ------------------------- */

    private function serviceData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'text' => ['nullable', 'string', 'max:3000'],
            'published' => ['nullable', 'boolean'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'billing_period' => ['nullable', Rule::in(ServicePackage::PERIODS)],
        ]);
    }

    /** Create/update the priced package linked to a service (price from panel). */
    private function syncServicePrice(Tenant $tenant, Service $service, array $data): void
    {
        if (! array_key_exists('price', $data) || $data['price'] === null) {
            return;
        }
        ServicePackage::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'service_id' => $service->id],
            [
                'slug' => $service->slug.'-package',
                'name' => ($service->getTranslation('title', 'en', false) ?: $data['title']).' Package',
                'name_ar' => 'باقة '.$data['title'],
                'description' => $data['text'] ?? null,
                'price' => $data['price'],
                'currency' => strtoupper($data['currency'] ?? $tenant->currency ?? 'SAR'),
                'billing_period' => $data['billing_period'] ?? 'per_project',
                'published' => $data['published'] ?? true,
            ]
        );
    }

    public function storeService(Request $request): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        $data = $this->serviceData($request);

        $slug = Str::slug($data['title_en'] ?? $data['title']) ?: 'service-'.Str::random(6);
        $base = $slug;
        $i = 2;
        while (Service::withoutTenantScope()->where('tenant_id', $tenant->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        $service = Service::withoutTenantScope()->create([
            'tenant_id' => $tenant->id, 'slug' => $slug,
            'title' => ['ar' => $data['title'], 'en' => $data['title_en'] ?? $data['title']],
            'text' => ['ar' => $data['text'] ?? null, 'en' => $data['text'] ?? null],
            'published' => $data['published'] ?? true,
            'sort' => (int) Service::withoutTenantScope()->where('tenant_id', $tenant->id)->max('sort') + 1,
        ]);
        $this->syncServicePrice($tenant, $service, $data);

        return $this->respond($request, tr('تمت إضافة الخدمة.', 'Service added.'),
            ['id' => $service->id, 'slug' => $service->slug], 201);
    }

    public function updateService(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        $service = Service::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->findOrFail($id);
        $data = $this->serviceData($request);

        $service->update([
            'title' => ['ar' => $data['title'], 'en' => $data['title_en'] ?? $data['title']],
            'text' => ['ar' => $data['text'] ?? null, 'en' => $data['text'] ?? null],
            'published' => $data['published'] ?? $service->published,
        ]);
        $this->syncServicePrice($tenant, $service, $data);
        // Unpublishing a service also hides its linked priced package.
        ServicePackage::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->where('service_id', $service->id)
            ->update(['published' => (bool) $service->published]);

        return $this->respond($request, tr('تم تحديث الخدمة.', 'Service updated.'),
            ['id' => $service->id, 'published' => (bool) $service->published]);
    }

    public function destroyService(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        Service::withoutTenantScope()->where('tenant_id', $tenant->id)->findOrFail($id)->delete();

        return $this->respond($request, tr('تم حذف الخدمة.', 'Service deleted.'), ['deleted' => true]);
    }

    /* ------------------------- packages ------------------------- */

    private function packageData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'billing_period' => ['nullable', Rule::in(ServicePackage::PERIODS)],
            'published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
    }

    public function storePackage(Request $request): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        $data = $this->packageData($request);

        $package = ServicePackage::withoutTenantScope()->create([
            'tenant_id' => $tenant->id,
            'slug' => (Str::slug($data['name']) ?: 'package').'-'.Str::lower(Str::random(5)),
            'name' => $data['name'], 'name_ar' => $data['name_ar'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'currency' => strtoupper($data['currency'] ?? $tenant->currency ?? 'SAR'),
            'billing_period' => $data['billing_period'] ?? 'one_time',
            'published' => $data['published'] ?? true,
            'is_featured' => $data['is_featured'] ?? false,
        ]);

        return $this->respond($request, tr('تمت إضافة الباقة.', 'Package added.'),
            ['id' => $package->id, 'slug' => $package->slug], 201);
    }

    public function updatePackage(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        $package = ServicePackage::withoutTenantScope()
            ->where('tenant_id', $tenant->id)->findOrFail($id);
        $data = $this->packageData($request);

        $package->update([
            'name' => $data['name'], 'name_ar' => $data['name_ar'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'currency' => strtoupper($data['currency'] ?? $package->currency),
            'billing_period' => $data['billing_period'] ?? $package->billing_period,
            'published' => $data['published'] ?? $package->published,
            'is_featured' => $data['is_featured'] ?? $package->is_featured,
        ]);

        return $this->respond($request, tr('تم تحديث الباقة.', 'Package updated.'),
            ['id' => $package->id, 'published' => (bool) $package->published,
                'price' => (float) $package->price]);
    }

    public function destroyPackage(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenant($request);
        $this->guardServices($tenant);
        ServicePackage::withoutTenantScope()->where('tenant_id', $tenant->id)->findOrFail($id)->delete();

        return $this->respond($request, tr('تم حذف الباقة.', 'Package deleted.'), ['deleted' => true]);
    }

    private function respond(Request $request, string $message, array $payload, int $status = 200): RedirectResponse|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json($payload, $status)
            : back()->with('success', $message);
    }
}
