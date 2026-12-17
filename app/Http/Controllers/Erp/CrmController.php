<?php

namespace App\Http\Controllers\Erp;

use App\Erp\ResourceMapper;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Client;
use App\Models\CrmLead;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** CRM depth: conversions, activity due lists, client 360. */
class CrmController extends Controller
{
    private function guard(Request $request, string $module): void
    {
        abort_unless($request->user()->canAccess($module), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo($module)) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /** Convert a lead into a pipeline deal (idempotent). */
    public function convertLead(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'crm-leads');
        $lead = CrmLead::findOrFail($id);
        if ($lead->converted_deal_id && ($existing = Deal::find($lead->converted_deal_id))) {
            return response()->json(['deal' => ResourceMapper::for('deals')->toUi($existing), 'alreadyConverted' => true]);
        }
        $data = $request->validate([
            'title' => 'nullable|string|max:200',
            'value' => 'nullable|numeric|min:0',
            'stage' => ['nullable', Rule::in(array_keys(Deal::STAGES))],
            'closeDate' => 'nullable|date',
            'company' => 'nullable|string|max:200',
        ]);

        $deal = DB::transaction(function () use ($lead, $data, $request) {
            $deal = Deal::create([
                'tenant_id' => $lead->tenant_id,
                'title' => $data['title'] ?? $lead->name,
                'company' => $data['company'] ?? $lead->name,
                'crm_lead_id' => $lead->id,
                'value' => $data['value'] ?? 0,
                'stage' => $data['stage'] ?? 'qualified',
                'probability' => Deal::STAGES[$data['stage'] ?? 'qualified'],
                'owner_id' => $lead->owner_id ?? $request->user()->id,
                'close_date' => $data['closeDate'] ?? null,
                'source' => $lead->source,
                'notes' => $lead->notes,
            ]);
            $lead->forceFill(['converted_deal_id' => $deal->id, 'converted_at' => now(),
                'status' => $lead->status === 'unqualified' ? $lead->status : 'qualified'])->save();
            Activity::create([
                'tenant_id' => $lead->tenant_id, 'type' => 'task',
                'subject' => tr('تم تحويل العميل المحتمل إلى صفقة', 'Lead converted to deal'),
                'deal_id' => $deal->id, 'crm_lead_id' => $lead->id,
                'owner_id' => $deal->owner_id, 'date' => now()->toDateString(), 'done' => true, 'completed_at' => now(),
            ]);

            return $deal;
        });

        return response()->json(['deal' => ResourceMapper::for('deals')->toUi($deal)], 201);
    }

    /** Deal stage history. */
    public function dealHistory(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'crm-pipeline');
        $deal = Deal::findOrFail($id);

        return response()->json([
            'dealId' => $deal->id, 'stage' => $deal->stage,
            'history' => $deal->stageHistory()->with('user:id,name')->get()->map(fn ($h) => [
                'id' => $h->id, 'from' => $h->from_stage, 'to' => $h->to_stage,
                'by' => $h->user?->name, 'note' => $h->note, 'at' => $h->created_at?->toDateTimeString(),
            ])->values(),
        ]);
    }

    /** Create a quotation from a deal (copies optional nested items). */
    public function dealQuotation(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'quotations');
        $deal = Deal::with('crmCompany')->findOrFail($id);
        $data = $request->validate([
            'subject' => 'nullable|string|max:300',
            'validUntil' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.description' => 'required|string|max:500',
            'items.*.qty' => 'nullable|numeric|min:0',
            'items.*.unit' => 'nullable|string|max:30',
            'items.*.unitPrice' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.taxRate' => 'nullable|numeric|min:0|max:100',
        ]);

        $quotation = DB::transaction(function () use ($deal, $data) {
            $q = new Quotation;
            $q->fill([
                'tenant_id' => $deal->tenant_id,
                'deal_id' => $deal->id,
                'client_id' => $deal->crmCompany?->client_id,
                'client_name' => $deal->company ?: $deal->crmCompany?->name,
                'subject' => $data['subject'] ?? $deal->title,
                'amount' => (float) $deal->value,
                'date' => now()->toDateString(),
                'valid_until' => $data['validUntil'] ?? now()->addDays(30)->toDateString(),
                'status' => 'draft',
            ]);
            \App\Erp\Autofill::apply($q);
            $q->save();
            if (! empty($data['items'])) {
                foreach (array_values($data['items']) as $i => $item) {
                    $q->items()->create([
                        'tenant_id' => $deal->tenant_id,
                        'description' => $item['description'],
                        'qty' => $item['qty'] ?? 1, 'unit' => $item['unit'] ?? null,
                        'unit_price' => $item['unitPrice'] ?? 0,
                        'discount' => $item['discount'] ?? 0,
                        'tax_rate' => $item['taxRate'] ?? null, 'sort' => $i,
                    ]);
                }
                $q->recomputeFromItems();
            }
            if (in_array($deal->stage, ['lead', 'qualified'], true)) {
                $deal->update(['stage' => 'proposal']);
            }

            return $q->fresh('items');
        });

        return response()->json(ResourceMapper::for('quotations')->toUi($quotation), 201);
    }

    /** Convert an accepted quotation to an invoice, copying line items. */
    public function convertQuotation(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'quotations');
        $this->guard($request, 'invoices');
        $q = Quotation::with('items')->findOrFail($id);
        if ($q->converted_invoice_id && ($existing = Invoice::find($q->converted_invoice_id))) {
            return response()->json(['invoice' => ResourceMapper::for('invoices')->toUi($existing->load('items')), 'alreadyConverted' => true]);
        }
        $data = $request->validate([
            'clientId' => 'nullable|integer',
            'jobId' => 'nullable|integer',
            'dueDate' => 'nullable|date',
        ]);
        $clientId = $data['clientId'] ?? $q->client_id;
        abort_unless($clientId && Client::whereKey($clientId)->exists(), 422,
            tr('اختر عميلًا (حساب بوابة) لتحويل العرض إلى فاتورة', 'Choose a portal client to convert the quotation into an invoice'));

        $invoice = DB::transaction(function () use ($q, $data, $clientId) {
            $inv = new Invoice;
            $inv->fill([
                'tenant_id' => $q->tenant_id,
                'client_id' => $clientId,
                'project_id' => $data['jobId'] ?? null,
                'description' => ['ar' => $q->subject, 'en' => $q->subject],
                'amount' => $q->items->isNotEmpty() ? 0 : (float) $q->amount,
                'vat' => 0, 'total' => $q->items->isNotEmpty() ? 0 : (float) $q->amount,
                'paid' => 0,
                'issue_date' => now()->toDateString(),
                'due_date' => $data['dueDate'] ?? now()->addDays(30)->toDateString(),
                'status' => 'unpaid',
                'currency' => $q->currency,
            ]);
            \App\Erp\Autofill::apply($inv);
            $inv->save();
            foreach ($q->items as $item) {
                $inv->items()->create([
                    'tenant_id' => $q->tenant_id, 'description' => $item->description,
                    'qty' => $item->qty, 'unit' => $item->unit, 'unit_price' => $item->unit_price,
                    'discount' => $item->discount, 'tax_rate' => $item->tax_rate, 'sort' => $item->sort,
                ]);
            }
            if ($q->items->isNotEmpty()) {
                $inv->recomputeFromItems();
            } else {
                $inv->recalculate((float) (app(TenantContext::class)->get()?->vat_rate ?? config('upc.vat_rate', 15)))->save();
            }
            $q->forceFill(['converted_invoice_id' => $inv->id, 'status' => 'accepted'])->save();
            if ($q->deal_id && ($deal = Deal::find($q->deal_id)) && $deal->stage !== 'won') {
                $deal->update(['stage' => 'won']);
            }

            return $inv->fresh('items');
        });

        return response()->json(['invoice' => ResourceMapper::for('invoices')->toUi($invoice)], 201);
    }

    /** Overdue / today / upcoming open activities. */
    public function activitiesDue(Request $request): JsonResponse
    {
        $this->guard($request, 'crm-activities');
        $filter = $request->validate(['filter' => 'nullable|in:overdue,today,upcoming,open'])['filter'] ?? 'open';
        $today = now()->startOfDay();
        $q = Activity::query()->where('done', false)->whereNotNull('date')
            ->with(['deal:id,title', 'lead:id,name', 'owner:id,name']);
        match ($filter) {
            'overdue' => $q->whereDate('date', '<', $today),
            'today' => $q->whereDate('date', $today),
            'upcoming' => $q->whereDate('date', '>', $today)->whereDate('date', '<=', $today->copy()->addDays(14)),
            default => null,
        };
        $rows = $q->orderBy('date')->limit(200)->get();

        return response()->json([
            'filter' => $filter,
            'counts' => [
                'overdue' => Activity::where('done', false)->whereDate('date', '<', $today)->count(),
                'today' => Activity::where('done', false)->whereDate('date', $today)->count(),
                'upcoming' => Activity::where('done', false)->whereDate('date', '>', $today)->whereDate('date', '<=', $today->copy()->addDays(14))->count(),
            ],
            'data' => $rows->map(fn ($a) => ResourceMapper::for('activities')->toUi($a) + [
                'dealTitle' => $a->deal?->title, 'leadName' => $a->lead?->name, 'ownerName' => $a->owner?->name,
                'overdue' => $a->date->lt($today),
            ])->values(),
        ]);
    }

    public function completeActivity(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'crm-activities');
        $a = Activity::findOrFail($id);
        $a->forceFill(['done' => true, 'completed_at' => now()])->save();

        return response()->json(ResourceMapper::for('activities')->toUi($a));
    }

    /** Everything about one client in one payload. */
    public function client360(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'clients');
        $client = Client::findOrFail($id);
        $map = fn (string $res, $rows) => $rows->map(fn ($m) => ResourceMapper::for($res)->toUi($m))->values();

        $invoices = $client->invoices()->latest('issue_date')->limit(50)->get();
        $sales = $client->saleContracts()->with('unit')->latest()->limit(50)->get();
        $deals = Deal::where(fn ($q) => $q->whereHas('crmCompany', fn ($c) => $c->where('client_id', $client->id))
            ->orWhere('company', $client->name))->latest()->limit(50)->get();

        return response()->json([
            'client' => ResourceMapper::for('clients')->toUi($client),
            'summary' => [
                'invoiced' => round((float) $invoices->sum('total'), 2),
                'paid' => round((float) $invoices->sum('paid'), 2),
                'outstanding' => round((float) $invoices->sum(fn ($i) => $i->balance()), 2),
                'projects' => $client->projects()->count(),
                'activeProjects' => $client->projects()->where('status', 'active')->count(),
                'openDeals' => $deals->whereNotIn('stage', ['won', 'lost'])->count(),
                'units' => $sales->count(),
                'installmentsRemaining' => round((float) $sales->sum(fn ($s) => $s->statement()['remaining']), 2),
            ],
            'contacts' => \App\Models\CrmContact::whereHas('company', fn ($c) => $c->where('client_id', $client->id))
                ->limit(50)->get()->map(fn ($m) => ResourceMapper::for('crmContacts')->toUi($m))->values(),
            'deals' => $map('deals', $deals),
            'quotations' => $map('quotations', Quotation::where('client_id', $client->id)->latest()->limit(50)->get()),
            'invoices' => $map('invoices', $invoices),
            'payments' => $map('payments', $client->payments()->latest('date')->limit(50)->get()),
            'projects' => $map('jobs', $client->projects()->latest()->limit(50)->get()),
            'units' => $sales->map(fn ($s) => [
                'saleId' => $s->id, 'number' => $s->number, 'unitCode' => $s->unit?->code,
                'status' => $s->status, 'totalPrice' => (float) $s->total_price,
                'paid' => $s->statement()['paidTotal'], 'remaining' => $s->statement()['remaining'],
                'overdue' => $s->statement()['overdueTotal'],
            ])->values(),
            'leases' => $map('leases', $client->leases()->latest()->limit(50)->get()),
            'requests' => $map('clientRequests', $client->requests()->latest()->limit(50)->get()),
            'activities' => $map('activities', Activity::where('client_id', $client->id)->latest('date')->limit(50)->get()),
        ]);
    }
}
