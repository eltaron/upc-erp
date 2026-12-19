<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\SignupRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sprint 21 — UPC-SaaS public product site: landing page, the four
 * account packages, and the signup-request flow (approval by the
 * platform team provisions the tenant; see Platform\SignupRequestController).
 */
class SaasController extends Controller
{
    /** Slugs that can never be claimed by a signup (routes / platform). */
    private const RESERVED_SLUGS = [
        'upc', 'admin', 'platform', 'erp', 'portal', 'api', 'saas', 'signup',
        'packages', 'profile', 'profiles', 'about', 'services', 'projects',
        'contact', 'clients', 'credentials', 'mep', 'units', 'eng-nour',
        'www', 'app', 'mail', 'support', 'billing', 'login', 'register', 'site',
    ];

    public function landing(): View
    {
        return view('saas.landing', ['plans' => Plan::accountPackages()->get()]);
    }

    public function packages(): View
    {
        return view('saas.packages.index', ['plans' => Plan::accountPackages()->get()]);
    }

    public function package(string $slug): View
    {
        $plan = Plan::accountPackages()->where('slug', $slug)->firstOrFail();

        return view('saas.packages.show', [
            'plan' => $plan,
            'others' => Plan::accountPackages()->where('id', '!=', $plan->id)->get(),
        ]);
    }

    public function signupForm(Request $request): View
    {
        $plans = Plan::accountPackages()->get();
        $selected = $plans->firstWhere('slug', $request->query('plan'))
            ?? $plans->firstWhere('account_type', $request->query('type'));

        return view('saas.signup', [
            'plans' => $plans,
            'selected' => $selected,
            'markets' => config('saas.markets', []),
            'companyTypes' => SignupRequest::COMPANY_TYPES,
            'specializations' => SignupRequest::SPECIALIZATIONS,
            'roleLabels' => SignupRequest::ROLE_LABELS,
        ]);
    }

    public function signupStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'string',
                Rule::exists('plans', 'slug')->where(fn ($q) => $q
                    ->whereNotNull('account_type')->where('is_active', true))],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SLUGS)],
            'contact_name' => ['required', 'string', 'max:160'],
            'contact_email' => ['required', 'email', 'max:160'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'market' => ['required', Rule::in(array_keys(config('saas.markets', [])))],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'company_type' => ['nullable', Rule::in(array_keys(SignupRequest::COMPANY_TYPES))],
            'specializations' => ['nullable', 'array', 'max:20'],
            'specializations.*' => ['string', 'max:80'],
            'specializations_other' => ['nullable', 'string', 'max:200'],
            'role_seats' => ['nullable', 'array'],
            'role_seats.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = Plan::where('slug', $data['plan'])->firstOrFail();
        $isEngineer = $plan->account_type === 'engineer';
        $slug = strtolower($data['slug']);
        $email = strtolower($data['contact_email']);

        // Guards: slug must be free as tenant + public profile, and no
        // other pending request may hold the same slug or email.
        $errors = [];
        if (Tenant::where('slug', $slug)->exists()
            || Profile::withoutTenantScope()->where('slug', $slug)->exists()
            || SignupRequest::pending()->where('slug', $slug)->exists()) {
            $errors['slug'] = tr('هذا الرابط مستخدم أو محجوز بطلب قيد المراجعة، اختر رابطاً آخر.',
                'This slug is taken or held by a pending request; please choose another.');
        }
        if (SignupRequest::pending()->where('contact_email', $email)->exists()) {
            $errors['contact_email'] = tr('يوجد طلب قيد المراجعة بهذا البريد الإلكتروني بالفعل.',
                'A pending request already exists for this email.');
        }
        if (! $isEngineer && empty($data['company_type'])) {
            $errors['company_type'] = tr('اختر نوع الشركة.', 'Please choose your company type.');
        }

        $seats = collect(SignupRequest::ROLE_TYPES)
            ->mapWithKeys(fn ($role) => [$role => max(0, (int) ($data['role_seats'][$role] ?? 0))])
            ->filter(fn ($n) => $n > 0)
            ->all();
        if ($isEngineer) {
            $seats = ['admin' => 1];
        } elseif (($seats['admin'] ?? 0) < 1) {
            $errors['role_seats'] = tr('حدد عدد مستخدمي كل دور، بمدير نظام واحد على الأقل.',
                'Set the users per role, with at least one administrator.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $specializations = array_values(array_filter(array_map('trim', $data['specializations'] ?? [])));
        if (! empty($data['specializations_other'])) {
            $specializations[] = trim($data['specializations_other']);
        }

        $signup = SignupRequest::create([
            'plan_id' => $plan->id,
            'account_type' => $plan->account_type,
            'name' => $data['name'],
            'slug' => $slug,
            'contact_name' => $data['contact_name'],
            'contact_email' => $email,
            'contact_phone' => $data['contact_phone'],
            'market' => strtoupper($data['market']),
            'password' => Hash::make($data['password']), // hash only, never plain
            'company_type' => $isEngineer ? null : $data['company_type'],
            'specializations' => $specializations ?: null,
            'role_seats' => $seats,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        $this->notifyPlatformAdmins($signup);

        return redirect()->route('saas.signup.success')
            ->with('signup_name', $signup->name)
            ->with('signup_slug', $signup->slug);
    }

    public function signupSuccess(): View
    {
        return view('saas.signup-success');
    }

    /** Alert every platform admin in-app (falls back to the log). */
    private function notifyPlatformAdmins(SignupRequest $signup): void
    {
        try {
            $admins = User::withoutTenantScope()->where('is_platform_admin', true)->get();
            foreach ($admins as $admin) {
                AppNotification::create([
                    'tenant_id' => $admin->tenant_id,
                    'user_id' => $admin->id,
                    'icon' => 'fa-solid fa-user-plus',
                    'title' => [
                        'ar' => 'طلب اشتراك جديد في UPC-SaaS: '.$signup->name.' ('.$signup->account_type.')',
                        'en' => 'New UPC-SaaS signup request: '.$signup->name.' ('.$signup->account_type.')',
                    ],
                    'link' => '/platform/signup-requests/'.$signup->id,
                ]);
            }
            if ($admins->isEmpty()) {
                Log::info('UPC-SaaS signup request pending (no platform admin to notify)', [
                    'signup_request_id' => $signup->id, 'slug' => $signup->slug,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('UPC-SaaS signup notification failed', [
                'signup_request_id' => $signup->id, 'error' => $e->getMessage(),
            ]);
        }
    }
}
