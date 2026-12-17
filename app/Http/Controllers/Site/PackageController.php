<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CrmLead;
use App\Models\Invoice;
use App\Models\PackageOrder;
use App\Models\ServicePackage;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sprint 19 — service packages on the tenant site: priced catalog for
 * every service, online order/quote, billed through a real ERP invoice
 * (manual payment reference until a gateway is chosen).
 */
class PackageController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $packages = ServicePackage::query()->where('published', true)
            ->with('service:id,slug')->orderBy('sort')->orderBy('price')->get();
        if ($request->wantsJson()) {
            return response()->json(['data' => $packages->map(fn ($p) => $this->payload($p))->values()]);
        }

        return view('site.packages.index', ['packages' => $packages,
            'tenant' => app(TenantContext::class)->get()]);
    }

    public function order(Request $request, ServicePackage $package): JsonResponse|RedirectResponse
    {
        abort_unless($package->published, 404);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'email' => 'nullable|email|max:160',
            'company' => 'nullable|string|max:160',
            'notes' => 'nullable|string|max:1000',
        ]);
        $tenant = app(TenantContext::class)->get();
        $vatRate = (float) ($tenant?->vat_rate ?? config('upc.vat_rate', 15));

        $order = DB::transaction(function () use ($package, $data, $vatRate) {
            $client = null;
            if (! empty($data['email'])) {
                $client = Client::firstOrCreate(
                    ['email' => $data['email']],
                    ['name' => $data['company'] ?: $data['name'], 'phone' => $data['phone'],
                        'contact_person' => $data['name'], 'status' => 'active']
                );
            }
            $amount = round((float) $package->price, 2);
            $vat = round($amount * $vatRate / 100, 2);
            $invoice = null;
            if ($client) {
                $invoice = Invoice::create([
                    'number' => 'PKG-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                    'client_id' => $client->id,
                    'description' => ['ar' => 'باقة: '.($package->name_ar ?: $package->name),
                        'en' => 'Package: '.$package->name],
                    'amount' => $amount, 'vat' => $vat, 'total' => $amount + $vat, 'paid' => 0,
                    'currency' => $package->currency,
                    'issue_date' => now()->toDateString(),
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => 'unpaid',
                ]);
            }
            CrmLead::create([
                'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
                'source' => 'service-package', 'status' => 'new',
                'notes' => 'Package order: '.$package->name,
            ]);

            return PackageOrder::create([
                'service_package_id' => $package->id, 'client_id' => $client?->id,
                'invoice_id' => $invoice?->id,
                'buyer_name' => $data['name'], 'buyer_phone' => $data['phone'],
                'buyer_email' => $data['email'] ?? null, 'buyer_company' => $data['company'] ?? null,
                'amount' => $amount, 'vat' => $vat, 'total' => $amount + $vat,
                'currency' => $package->currency, 'status' => 'pending',
                'payment_reference' => 'PKG-'.strtoupper(Str::random(10)),
                'notes' => $data['notes'] ?? null,
            ]);
        });

        $payload = [
            'orderId' => $order->id, 'package' => $package->name,
            'total' => (float) $order->total, 'currency' => $order->currency,
            'paymentReference' => $order->payment_reference,
            'invoiceNumber' => $order->invoice?->number,
            'instructions' => tr(
                'حوّل المبلغ مع ذكر المرجع '.$order->payment_reference.' وسيتم تفعيل الباقة بعد تأكيد الاستلام',
                'Transfer the amount quoting reference '.$order->payment_reference.'; the package activates after receipt is confirmed'
            ),
        ];

        return $request->wantsJson()
            ? response()->json($payload, 201)
            : redirect()->route('site.packages.index')->with('order', $payload);
    }

    private function payload(ServicePackage $p): array
    {
        return ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'nameAr' => $p->name_ar,
            'description' => $p->description, 'price' => (float) $p->price, 'currency' => $p->currency,
            'billingPeriod' => $p->billing_period, 'features' => $p->features ?? [],
            'featured' => (bool) $p->is_featured, 'serviceSlug' => $p->service?->slug];
    }
}
