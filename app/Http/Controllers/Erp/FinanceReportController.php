<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\ProgressCertificate;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\VariationOrder;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Finance / contracting reports + goods receipt.
 * All queries run through tenant-scoped models, so reports only ever
 * contain the current tenant's numbers.
 */
class FinanceReportController extends Controller
{
    private function guard(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && ($user->canAccess('finance') || $user->canAccess('reports')), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('finance')) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /** Receivables aging by due date, per client. ?as_of=Y-m-d */
    public function aging(Request $request): JsonResponse
    {
        $this->guard($request);
        $asOf = $request->date('as_of') ?? now();
        $buckets = ['current', 'd1_30', 'd31_60', 'd61_90', 'd90_plus'];
        $rows = Invoice::query()->with('client:id,name')
            ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
            ->get()
            ->filter(fn ($i) => $i->balance() > 0);

        $perClient = [];
        $totals = array_fill_keys($buckets, 0.0);
        foreach ($rows as $inv) {
            $days = $inv->due_date ? (int) $inv->due_date->diffInDays($asOf, false) : 0;
            $bucket = match (true) {
                $days <= 0 => 'current',
                $days <= 30 => 'd1_30',
                $days <= 60 => 'd31_60',
                $days <= 90 => 'd61_90',
                default => 'd90_plus',
            };
            $key = $inv->client_id;
            $perClient[$key] ??= ['clientId' => $key, 'client' => $inv->client?->name,
                'currency' => $inv->currency] + array_fill_keys($buckets, 0.0) + ['total' => 0.0];
            $perClient[$key][$bucket] += $inv->balance();
            $perClient[$key]['total'] += $inv->balance();
            $totals[$bucket] += $inv->balance();
        }
        $round = fn ($a) => array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $a);

        return response()->json([
            'asOf' => $asOf->toDateString(),
            'clients' => collect($perClient)->map($round)->sortByDesc('total')->values(),
            'totals' => $round($totals + ['total' => array_sum($totals)]),
        ]);
    }

    /** Payables: open purchase-order commitments per supplier + approved expenses. */
    public function payables(Request $request): JsonResponse
    {
        $this->guard($request);
        $pos = PurchaseOrder::query()->whereNotIn('status', ['cancelled', 'draft'])->get();
        $suppliers = Supplier::query()->pluck('name', 'id');
        $perSupplier = $pos->groupBy('supplier_id')->map(fn ($g, $id) => [
            'supplierId' => (int) $id,
            'supplier' => $suppliers[$id] ?? null,
            'openOrders' => $g->whereNotIn('status', ['received'])->count(),
            'commitments' => round($g->whereNotIn('status', ['received'])->sum(fn ($p) => (float) ($p->total ?: $p->amount)), 2),
            'receivedAwaitingPayment' => round($g->where('status', 'received')->sum(fn ($p) => (float) ($p->total ?: $p->amount)), 2),
        ])->sortByDesc('commitments')->values();

        return response()->json([
            'suppliers' => $perSupplier,
            'approvedExpenses' => round((float) Expense::query()->where('status', 'approved')->sum('amount'), 2),
            'totals' => [
                'commitments' => round($perSupplier->sum('commitments'), 2),
                'receivedAwaitingPayment' => round($perSupplier->sum('receivedAwaitingPayment'), 2),
            ],
        ]);
    }

    /** Project cost control: one project (?project_id=) or all projects. */
    public function projectCostControl(Request $request): JsonResponse
    {
        $this->guard($request);
        $projects = Project::query()
            ->when($request->filled('project_id'), fn ($q) => $q->whereKey($request->integer('project_id')))
            ->get();

        $rows = $projects->map(function (Project $p) {
            $contracts = Contract::query()->where('project_id', $p->id)->get();
            $contractValue = $contracts->isNotEmpty()
                ? round($contracts->sum(fn ($c) => (float) $c->value), 2)
                : (float) $p->contract_value;
            $variations = round((float) VariationOrder::query()
                ->where('project_id', $p->id)->where('status', 'approved')->sum('amount'), 2);
            $certified = round((float) ProgressCertificate::query()
                ->where('project_id', $p->id)->whereIn('status', ['certified', 'paid'])->sum('gross_amount'), 2);
            $invoices = Invoice::query()->where('project_id', $p->id)->whereNotIn('status', ['cancelled', 'draft'])->get();
            $invoiced = round($invoices->sum(fn ($i) => (float) $i->total), 2);
            $paid = round($invoices->sum(fn ($i) => (float) $i->paid), 2);
            $expenses = round((float) Expense::query()->where('project_id', $p->id)
                ->where('status', 'approved')->sum('amount'), 2);
            $commitments = round((float) PurchaseOrder::query()->where('project_id', $p->id)
                ->whereNotIn('status', ['cancelled', 'draft'])
                ->get()->sum(fn ($po) => (float) ($po->total ?: $po->amount)), 2);
            $revised = round($contractValue + $variations, 2);

            return [
                'projectId' => $p->id,
                'code' => $p->code,
                'title' => $p->getTranslations('title'),
                'contractValue' => $contractValue,
                'approvedVariations' => $variations,
                'revisedValue' => $revised,
                'certified' => $certified,
                'invoiced' => $invoiced,
                'paid' => $paid,
                'outstanding' => round($invoiced - $paid, 2),
                'expenses' => $expenses,
                'poCommitments' => $commitments,
                'costToDate' => round($expenses + $commitments, 2),
                'marginVsRevised' => round($revised - $expenses - $commitments, 2),
            ];
        });

        return response()->json(['projects' => $rows->values()]);
    }

    /** VAT summary for a period: output VAT (invoices) − input VAT (PO line tax). */
    public function vatSummary(Request $request): JsonResponse
    {
        $this->guard($request);
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        $invoices = Invoice::query()->whereNotIn('status', ['cancelled', 'draft'])
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])->get();
        $inputVat = (float) PurchaseOrderItem::query()
            ->whereHas('purchaseOrder', fn ($q) => $q->whereNotIn('status', ['cancelled', 'draft'])
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->sum('tax_amount');
        $outputVat = round($invoices->sum(fn ($i) => (float) $i->vat), 2);

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'invoiceCount' => $invoices->count(),
            'taxableSales' => round($invoices->sum(fn ($i) => (float) $i->amount), 2),
            'outputVat' => $outputVat,
            'inputVat' => round($inputVat, 2),
            'netVatPayable' => round($outputVat - $inputVat, 2),
        ]);
    }

    /**
     * Goods receipt against a PO: creates stock movements linked to PO lines
     * (received_qty + PO status update via StockMovement events).
     * Body: {items: [{itemId, qty, warehouseId?}], date?, note?}
     */
    public function receivePurchaseOrder(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccess('purchase-orders'), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('purchase-orders')) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.itemId' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.warehouseId' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $po = PurchaseOrder::query()->findOrFail($id);
        $movements = DB::transaction(function () use ($data, $po, $request) {
            $created = [];
            foreach ($data['items'] as $row) {
                $line = $po->items()->whereKey($row['itemId'])->firstOrFail();
                abort_unless($line->inventory_item_id, 422,
                    tr('بند أمر الشراء غير مرتبط بصنف مخزون', 'PO line is not linked to an inventory item'));
                $created[] = StockMovement::create([
                    'inventory_item_id' => $line->inventory_item_id,
                    'purchase_order_item_id' => $line->id,
                    'warehouse_id' => $row['warehouseId'] ?? null,
                    'project_id' => $po->project_id,
                    'user_id' => $request->user()->id,
                    'type' => 'receipt',
                    'qty' => (float) $row['qty'],
                    'date' => $data['date'] ?? now()->toDateString(),
                    'note' => $data['note'] ?? ('GRN '.$po->number),
                ]);
            }

            return $created;
        });

        $po->refresh();

        return response()->json([
            'purchaseOrder' => ['id' => $po->id, 'number' => $po->number, 'status' => $po->status],
            'items' => $po->items()->get()->map(fn ($i) => [
                'id' => $i->id, 'description' => $i->description,
                'qty' => (float) $i->qty, 'receivedQty' => (float) $i->received_qty,
                'outstandingQty' => $i->outstandingQty(),
            ])->values(),
            'movements' => collect($movements)->pluck('id')->values(),
        ], 201);
    }
}
