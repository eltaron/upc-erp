<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\PackageOrder;
use App\Models\Profile;
use App\Models\ServicePackage;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Sprint 19 — staff management of profiles, service packages and orders. */
class ProfilePackageController extends Controller
{
    /** Sprint 22 strict: profiles and service-packages are separate entitlements. */
    private function guard(string $module = 'profiles'): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo($module)) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    public function profiles(): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => Profile::query()->orderByDesc('id')->get()
            ->map(fn ($p) => ['id' => $p->id, 'type' => $p->type, 'slug' => $p->slug, 'name' => $p->name,
                'headline' => $p->headline, 'published' => (bool) $p->published, 'url' => $p->publicUrl()])->values()]);
    }

    public function storeProfile(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'type' => 'nullable|string|in:engineer,company',
            'name' => 'required|string|max:160',
            'slug' => 'nullable|string|max:80',
            'headline' => 'nullable|string|max:200', 'bio' => 'nullable|string|max:5000',
            'photo' => 'nullable|string|max:500', 'location' => 'nullable|string|max:160',
            'email' => 'nullable|email|max:160', 'phone' => 'nullable|string|max:40',
            'employeeId' => 'nullable|integer',
            'skills' => 'nullable|array', 'experience' => 'nullable|array',
            'projects' => 'nullable|array', 'education' => 'nullable|array',
            'certifications' => 'nullable|array', 'socials' => 'nullable|array',
            'published' => 'nullable|boolean',
        ]);
        $slug = Str::slug($data['slug'] ?? $data['name']) ?: 'profile-'.Str::random(6);
        abort_if(Profile::withoutTenantScope()->where('slug', $slug)->exists(), 422,
            tr('رابط البروفايل مستخدم', 'Profile slug already used'));
        $profile = Profile::create([
            'type' => $data['type'] ?? 'engineer', 'slug' => $slug, 'name' => $data['name'],
            'headline' => $data['headline'] ?? null, 'bio' => $data['bio'] ?? null,
            'photo' => $data['photo'] ?? null, 'location' => $data['location'] ?? null,
            'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
            'employee_id' => $data['employeeId'] ?? null, 'user_id' => $request->user()->id,
            'skills' => $data['skills'] ?? [], 'experience' => $data['experience'] ?? [],
            'projects' => $data['projects'] ?? [], 'education' => $data['education'] ?? [],
            'certifications' => $data['certifications'] ?? [], 'socials' => $data['socials'] ?? [],
            'published' => $data['published'] ?? true,
        ]);

        return response()->json(['id' => $profile->id, 'slug' => $profile->slug, 'url' => $profile->publicUrl()], 201);
    }

    public function packages(): JsonResponse
    {
        $this->guard('service-packages');

        return response()->json(['data' => ServicePackage::query()->orderBy('sort')->get()
            ->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'nameAr' => $p->name_ar,
                'price' => (float) $p->price, 'currency' => $p->currency,
                'billingPeriod' => $p->billing_period, 'published' => (bool) $p->published])->values()]);
    }

    public function storePackage(Request $request): JsonResponse
    {
        $this->guard('service-packages');
        $data = $request->validate([
            'name' => 'required|string|max:160', 'nameAr' => 'nullable|string|max:160',
            'slug' => 'nullable|string|max:80', 'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0', 'currency' => 'nullable|string|size:3',
            'billingPeriod' => 'nullable|string|in:'.implode(',', ServicePackage::PERIODS),
            'features' => 'nullable|array', 'serviceId' => 'nullable|integer',
            'published' => 'nullable|boolean', 'featured' => 'nullable|boolean',
        ]);
        $package = ServicePackage::create([
            'name' => $data['name'], 'name_ar' => $data['nameAr'] ?? null,
            'slug' => Str::slug($data['slug'] ?? $data['name']),
            'description' => $data['description'] ?? null, 'price' => $data['price'],
            'currency' => strtoupper($data['currency'] ?? 'SAR'),
            'billing_period' => $data['billingPeriod'] ?? 'one_time',
            'features' => $data['features'] ?? [], 'service_id' => $data['serviceId'] ?? null,
            'published' => $data['published'] ?? true, 'is_featured' => $data['featured'] ?? false,
        ]);

        return response()->json(['id' => $package->id, 'slug' => $package->slug], 201);
    }

    public function orders(): JsonResponse
    {
        $this->guard('service-packages');

        return response()->json(['data' => PackageOrder::query()->with('package:id,name')
            ->orderByDesc('id')->limit(200)->get()
            ->map(fn ($o) => ['id' => $o->id, 'package' => $o->package?->name,
                'buyerName' => $o->buyer_name, 'buyerPhone' => $o->buyer_phone,
                'total' => (float) $o->total, 'currency' => $o->currency, 'status' => $o->status,
                'paymentReference' => $o->payment_reference, 'invoiceId' => $o->invoice_id])->values()]);
    }

    /** Confirm order payment: marks order + its invoice paid. */
    public function confirmOrderPaid(int $id): JsonResponse
    {
        $this->guard('service-packages');
        $order = PackageOrder::query()->with('invoice')->findOrFail($id);
        abort_if($order->status === 'paid', 422, tr('الطلب مدفوع بالفعل', 'Order already paid'));
        $order->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $order->invoice?->forceFill(['paid' => $order->invoice->total, 'status' => 'paid'])->save();

        return response()->json(['id' => $order->id, 'status' => 'paid']);
    }
}
