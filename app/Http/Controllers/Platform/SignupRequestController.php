<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\SignupRequest;
use App\Models\Tenant;
use App\Saas\ProvisionTenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sprint 21 — review public UPC-SaaS signup requests. Approving
 * provisions the tenant (plan/market/pre-hashed password from the
 * request) and publishes its public profile; rejecting records a reason.
 */
class SignupRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = SignupRequest::query()->with('plan')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('account_type'), fn ($q) => $q->where('account_type', $request->account_type))
            ->when($request->filled('market'), fn ($q) => $q->where('market', strtoupper($request->market)))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('slug', 'like', '%'.$request->q.'%')
                ->orWhere('contact_email', 'like', '%'.$request->q.'%')))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.signup-requests.index', [
            'requests' => $requests,
            'pendingCount' => SignupRequest::pending()->count(),
            // Sprint 24: queue counts per status + per account type.
            'statusCounts' => SignupRequest::query()->selectRaw('status, COUNT(*) as c')
                ->groupBy('status')->pluck('c', 'status'),
            'accountTypeCounts' => SignupRequest::query()->selectRaw('account_type, COUNT(*) as c')
                ->groupBy('account_type')->pluck('c', 'account_type'),
        ]);
    }

    public function show(SignupRequest $signupRequest): View
    {
        $signupRequest->load(['plan.prices', 'tenant', 'reviewer']);

        return view('platform.signup-requests.show', ['request' => $signupRequest]);
    }

    public function approve(Request $request, SignupRequest $signupRequest, ProvisionTenantService $service): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $signupRequest, $service) {
            // Row lock + status re-check inside the transaction: a second
            // approve (double click / two admins) can never provision twice.
            $locked = SignupRequest::whereKey($signupRequest->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPending()) {
                return ['error' => tr('هذا الطلب تمت مراجعته بالفعل.', 'This request has already been reviewed.')];
            }
            if (Tenant::where('slug', $locked->slug)->exists()) {
                return ['error' => tr('رابط الشركة أصبح مستخدماً، لا يمكن الاعتماد.',
                    'The slug is now taken; this request cannot be approved.')];
            }
            $profileTaken = Profile::withoutTenantScope()->where('slug', $locked->slug)->exists();
            if ($profileTaken) {
                return ['error' => tr('رابط البروفايل العام مستخدم بالفعل، لا يمكن الاعتماد.',
                    'The public profile slug is already taken; this request cannot be approved.')];
            }

            $plan = Plan::findOrFail($locked->plan_id);
            $provisioned = $service->provision(
                $locked->name,
                $locked->slug,
                $plan,
                $locked->contact_email,
                $locked->contact_name,
                null,
                $locked->market,
                adminPasswordHash: $locked->password,
                tenantAttributes: [
                    'account_type' => $locked->account_type,
                    'company_type' => $locked->company_type,
                    'specializations' => $locked->specializations,
                    'role_seats' => $locked->role_seats,
                ],
            );
            $tenant = $provisioned['tenant'];
            $admin = $provisioned['admin'];

            // Provisioning already created the themed public profile;
            // enrich it with the signup details (never duplicate it).
            Profile::withoutTenantScope()->updateOrCreate(
                ['slug' => $tenant->slug],
                [
                    'tenant_id' => $tenant->id,
                    'user_id' => $admin->id,
                    'type' => $locked->account_type === 'engineer' ? 'engineer' : 'company',
                    'name' => $locked->name,
                    'headline' => Plan::ACCOUNT_TYPE_LABELS[$locked->account_type]['ar'] ?? $locked->account_type,
                    'bio' => $locked->notes,
                    'email' => $locked->contact_email,
                    'phone' => $locked->contact_phone,
                    'skills' => $locked->specializations,
                    'theme' => $tenant->theme,
                    'published' => true,
                ]);

            $locked->update([
                'status' => 'approved',
                'tenant_id' => $tenant->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            ActivityLog::create([
                'tenant_id' => $tenant->id,
                'user_id' => $request->user()->id,
                'action' => 'signup-approve',
                'subject_type' => 'signup_requests',
                'subject_id' => $locked->id,
                'label' => $locked->slug,
                'ip' => $request->ip(),
            ]);

            AppNotification::create([
                'tenant_id' => $tenant->id,
                'user_id' => $admin->id,
                'icon' => 'fa-solid fa-rocket',
                'title' => [
                    'ar' => 'مرحباً بك في UPC-SaaS — تم تفعيل حسابك، ابدأ من لوحة التحكم.',
                    'en' => 'Welcome to UPC-SaaS — your account is active; start from your dashboard.',
                ],
                'link' => 'dashboard',
            ]);

            return ['tenant' => $tenant];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return redirect()->route('platform.signup-requests.show', $signupRequest)
            ->with('success', tr('تم اعتماد الطلب وإنشاء حساب الشركة وبروفايلها العام.',
                'Request approved; tenant account and public profile created.'));
    }

    public function reject(Request $request, SignupRequest $signupRequest): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $error = DB::transaction(function () use ($request, $signupRequest, $data) {
            $locked = SignupRequest::whereKey($signupRequest->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPending()) {
                return tr('هذا الطلب تمت مراجعته بالفعل.', 'This request has already been reviewed.');
            }
            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            ActivityLog::create([
                'tenant_id' => $request->user()->tenant_id,
                'user_id' => $request->user()->id,
                'action' => 'signup-reject',
                'subject_type' => 'signup_requests',
                'subject_id' => $locked->id,
                'label' => $locked->slug,
                'ip' => $request->ip(),
            ]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('platform.signup-requests.show', $signupRequest)
            ->with('success', tr('تم رفض الطلب.', 'Request rejected.'));
    }
}
