<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Saas\ProvisionTenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $tenants = Tenant::query()
            ->with('subscription.plan')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('slug', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $userCounts = User::withoutTenantScope()->selectRaw('tenant_id, COUNT(*) as c')
            ->groupBy('tenant_id')->pluck('c', 'tenant_id');

        return view('platform.tenants.index', compact('tenants', 'userCounts'));
    }

    public function create(): View
    {
        return view('platform.tenants.create', [
            'plans' => Plan::with('prices')->where('is_active', true)->orderBy('sort')->get(),
            'markets' => config('saas.markets', []),
        ]);
    }

    public function store(Request $request, ProvisionTenantService $service): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:tenants,slug'],
            'plan_id' => ['required', 'exists:plans,id'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_password' => ['nullable', 'string', 'min:8', 'max:255'],
            'market' => ['nullable', Rule::in(array_keys(config('saas.markets', [])))],
        ]);

        $result = $service->provision(
            $data['name'], $data['slug'], Plan::findOrFail($data['plan_id']),
            $data['admin_email'], $data['admin_name'] ?? null, $data['admin_password'] ?? null,
            $data['market'] ?? null,
        );

        return redirect()->route('platform.tenants.show', $result['tenant'])
            ->with('success', tr('تم إنشاء الشركة بنجاح.', 'Tenant created successfully.'))
            ->with('generated_password', $result['generated_password'] ? $result['password'] : null)
            ->with('admin_email', $result['admin']->email);
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['subscription.plan', 'subscriptions.plan']);

        return view('platform.tenants.show', [
            'tenant' => $tenant,
            'userCount' => User::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'clientCount' => Client::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'users' => User::withoutTenantScope()->with('role')->where('tenant_id', $tenant->id)->orderBy('name')->get(),
            'plans' => Plan::where('is_active', true)->orderBy('sort')->get(),
            'usage' => \App\Saas\QuotaService::summary($tenant),
            'numbering' => \App\Saas\DocumentNumbering::allFor($tenant),
            'billingInvoices' => \App\Models\BillingInvoice::where('tenant_id', $tenant->id)->latest()->take(10)->get(),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        return view('platform.tenants.edit', ['tenant' => $tenant, 'markets' => config('saas.markets', [])]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'market' => ['nullable', Rule::in(array_keys(config('saas.markets', [])))],
        ]);
        if (! empty($data['market']) && $data['market'] !== $tenant->marketCode()) {
            // Market switch applies to future invoices; issued ones keep
            // their currency/amounts. Align currency/VAT/timezone too.
            $config = config('saas.markets.'.$data['market']);
            $data += ['currency' => $config['currency'], 'vat_rate' => $config['vat_rate'],
                'timezone' => $config['timezone']];
        }
        $tenant->update(array_filter($data, fn ($v) => $v !== null));

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', tr('تم تحديث الشركة.', 'Tenant updated.'));
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);

        return back()->with('success', tr('تم إيقاف الشركة؛ مستخدموها ممنوعون من الـ ERP الآن.', 'Tenant suspended; its users are now blocked from the ERP.'));
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);

        return back()->with('success', tr('تم تفعيل الشركة.', 'Tenant activated.'));
    }

    public function extendTrial(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']]);
        $subscription = $tenant->subscription;
        abort_unless($subscription, 404, 'Tenant has no subscription.');

        $base = $subscription->trial_ends_at && $subscription->trial_ends_at->isFuture()
            ? $subscription->trial_ends_at : now();
        $ends = $base->copy()->addDays($data['days']);
        $subscription->update([
            'status' => 'trial',
            'trial_ends_at' => $ends,
            'current_period_end' => $ends,
        ]);

        return back()->with('success', tr('تم تمديد الفترة التجريبية.', 'Trial extended.'));
    }
}
