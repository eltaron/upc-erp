<?php

namespace App\Http\Controllers\Erp;

use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Saas\DocumentNumbering;
use App\Saas\QuotaService;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tenant-facing subscription billing: own invoices, plan, usage vs limits. */
class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        return view('erp.billing', [
            'tenant' => $tenant,
            'subscription' => $tenant->subscription?->load('plan'),
            'invoices' => BillingInvoice::where('tenant_id', $tenant->id)
                ->with(['plan', 'payments'])->latest()->paginate(15),
            'usage' => QuotaService::summary($tenant),
            'company' => (array) SettingsBridge::get('company'),
            'numbering' => DocumentNumbering::allFor($tenant),
            'canManage' => $request->user()->canAccess('settings'),
        ]);
    }

    public function usage(): JsonResponse
    {
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        $plan = $tenant->plan();
        $price = $plan?->priceForTenant($tenant);

        return response()->json([
            'market' => $tenant->marketCode(),
            'plan' => $plan ? $plan->only(['id', 'name', 'slug']) + [
                'price_monthly' => $price['amount'], 'currency' => $price['currency'],
                'price_market' => $price['market'], 'price_fallback' => $price['fallback'],
            ] : null,
            'subscription' => $tenant->subscription?->only(['id', 'status', 'trial_ends_at', 'current_period_start', 'current_period_end']),
            'usage' => QuotaService::summary($tenant),
        ]);
    }

    public function invoices(): JsonResponse
    {
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        return response()->json(BillingInvoice::where('tenant_id', $tenant->id)
            ->with('plan:id,name,slug')->latest()->get()
            ->map(fn (BillingInvoice $i) => $i->only([
                'id', 'number', 'period_start', 'period_end', 'amount', 'tax_rate', 'tax_amount',
                'total', 'amount_paid', 'currency', 'status', 'due_date', 'paid_at',
            ]) + ['balance' => $i->balance(), 'plan' => $i->plan?->name]));
    }

    /** Tenant admin updates own branding / currency / VAT / locale. */
    public function updateBranding(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAccess('settings'), 403);
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        $data = $request->validate([
            'display_name' => ['nullable', 'string', 'max:255'],
            'logo_path' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'currency' => ['required', 'string', 'size:3'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'timezone' => ['required', 'string', 'max:64'],
            'locale' => ['required', Rule::in(array_keys(config('upc.locales')))],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        $tenant->update($data);

        return back()->with('success', tr('تم تحديث هوية الشركة وإعداداتها.', 'Company branding and settings updated.'));
    }

    public function numbering(): JsonResponse
    {
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        return response()->json(collect(DocumentNumbering::allFor($tenant))
            ->map(fn ($s) => $s->only(['document_type', 'prefix', 'next_number', 'padding'])));
    }

    public function updateNumbering(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canAccess('settings'), 403);
        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404);

        $data = $request->validate([
            'sequences' => ['required', 'array'],
            'sequences.*.prefix' => ['nullable', 'string', 'max:20'],
            'sequences.*.next_number' => ['required', 'integer', 'min:1'],
            'sequences.*.padding' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
        foreach ($data['sequences'] as $type => $values) {
            if (! isset(DocumentNumbering::TYPES[$type])) {
                continue;
            }
            DocumentNumbering::sequenceFor($tenant, $type)->update([
                'prefix' => $values['prefix'] ?? '',
                'next_number' => $values['next_number'],
                'padding' => $values['padding'],
            ]);
        }

        if ($request->wantsJson()) {
            return $this->numbering();
        }

        return back()->with('success', tr('تم تحديث تسلسلات الترقيم.', 'Numbering sequences updated.'));
    }
}
