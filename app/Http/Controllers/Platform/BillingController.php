<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\Tenant;
use App\Saas\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform-side billing: all tenants' invoices, record payments, void. */
class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $invoices = BillingInvoice::query()->with(['tenant', 'plan'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', '%'.$request->q.'%')
                ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', '%'.$request->q.'%')
                    ->orWhere('slug', 'like', '%'.$request->q.'%'))))
            ->latest()->paginate(20)->withQueryString();

        return view('platform.billing.index', [
            'invoices' => $invoices,
            'totals' => [
                'open' => BillingInvoice::whereIn('status', ['issued', 'past_due'])->sum('total')
                    - BillingInvoice::whereIn('status', ['issued', 'past_due'])->sum('amount_paid'),
                'past_due' => BillingInvoice::where('status', 'past_due')->count(),
                'paid' => BillingInvoice::where('status', 'paid')->sum('amount_paid'),
            ],
        ]);
    }

    public function show(BillingInvoice $invoice): View
    {
        return view('platform.billing.show', [
            'invoice' => $invoice->load(['tenant', 'plan', 'subscription', 'payments.recorder']),
        ]);
    }

    public function recordPayment(Request $request, BillingInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(['manual', 'bank', 'cash', 'gateway'])],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            BillingService::recordPayment($invoice, (float) $data['amount'], $data['method'], $data['reference'] ?? null, $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', tr('تم تسجيل الدفعة.', 'Payment recorded.'));
    }

    public function markPaid(Request $request, BillingInvoice $invoice): RedirectResponse
    {
        if ($invoice->balance() > 0) {
            try {
                BillingService::recordPayment($invoice, $invoice->balance(), 'manual', 'marked-paid', $request->user());
            } catch (\InvalidArgumentException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return back()->with('success', tr('تم تعليم الفاتورة كمدفوعة.', 'Invoice marked as paid.'));
    }

    public function void(BillingInvoice $invoice): RedirectResponse
    {
        try {
            BillingService::voidInvoice($invoice);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', tr('تم إلغاء الفاتورة.', 'Invoice voided.'));
    }

    /** Generate (or fetch) the current-period invoice for a tenant. */
    public function generate(Tenant $tenant): RedirectResponse
    {
        $subscription = $tenant->subscription;
        abort_unless($subscription, 404, 'Tenant has no subscription.');
        $invoice = BillingService::invoiceForSubscription($subscription, 'manual');

        return redirect()->route('platform.billing.show', $invoice)
            ->with('success', tr('فاتورة الفترة الحالية جاهزة.', 'Current-period invoice ready.'));
    }
}
