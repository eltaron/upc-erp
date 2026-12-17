<?php

namespace App\Http\Controllers\Erp;

use App\Erp\ResourceMapper;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\InstallmentLateFee;
use App\Models\InstallmentSchedule;
use App\Models\Lease;
use App\Models\PurchaseOrder;
use App\Models\RentPayment;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ledgers: supplier payments, rent collection, installment late fees. */
class LedgerController extends Controller
{
    private function guard(Request $request, string $module): void
    {
        abort_unless($request->user()->canAccess($module), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo($module)) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /* ---------------- Supplier payments / payables ---------------- */

    public function storeSupplierPayment(Request $request): JsonResponse
    {
        $this->guard($request, 'payments');
        $data = $request->validate([
            'supplierId' => 'required|integer',
            'purchaseOrderId' => 'nullable|integer',
            'expenseId' => 'nullable|integer',
            'amount' => 'required|numeric|gt:0',
            'date' => 'nullable|date',
            'method' => 'nullable|in:transfer,cheque,cash,card',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $supplier = Supplier::findOrFail($data['supplierId']);
        $po = ! empty($data['purchaseOrderId']) ? PurchaseOrder::findOrFail($data['purchaseOrderId']) : null;
        $expense = ! empty($data['expenseId']) ? Expense::findOrFail($data['expenseId']) : null;
        abort_if($po && (int) $po->supplier_id !== $supplier->id, 422,
            tr('أمر الشراء لا يخص هذا المورد', 'Purchase order does not belong to this supplier'));
        abort_if($expense && $expense->supplier_id && (int) $expense->supplier_id !== $supplier->id, 422,
            tr('المصروف لا يخص هذا المورد', 'Expense does not belong to this supplier'));
        if ($po) {
            $balance = $po->balance();
            abort_if((float) $data['amount'] > $balance + 0.005, 422,
                tr('الدفعة أكبر من المتبقي على أمر الشراء', 'Payment exceeds the purchase order balance'));
        }
        if ($expense) {
            $balance = round((float) $expense->amount - (float) $expense->paid_amount, 2);
            abort_if((float) $data['amount'] > $balance + 0.005, 422,
                tr('الدفعة أكبر من المتبقي على المصروف', 'Payment exceeds the expense balance'));
        }

        $payment = SupplierPayment::create([
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $po?->id,
            'expense_id' => $expense?->id,
            'amount' => $data['amount'],
            'currency' => $po?->currency ?: 'SAR',
            'method' => $data['method'] ?? 'transfer',
            'date' => $data['date'] ?? now()->toDateString(),
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);
        if ($expense && ! $expense->supplier_id) {
            $expense->forceFill(['supplier_id' => $supplier->id])->saveQuietly();
        }

        return response()->json([
            'payment' => ResourceMapper::for('supplierPayments')->toUi($payment->load('supplier')),
            'supplierOpenBalance' => $supplier->openBalance(),
        ], 201);
    }

    /** Real payables: per-supplier open balance from POs + approved expenses − payments. */
    public function payablesLedger(Request $request): JsonResponse
    {
        $this->guard($request, 'finance');
        $rows = Supplier::query()->orderBy('name')->get()->map(function ($s) {
            $poTotal = (float) $s->purchaseOrders()->whereNotIn('status', ['cancelled', 'draft'])->get()->sum(fn ($po) => $po->effectiveTotal());
            $poPaid = (float) $s->purchaseOrders()->sum('paid_amount');
            $expTotal = (float) Expense::where('supplier_id', $s->id)->where('status', 'approved')->sum('amount');
            $paid = (float) $s->payments()->sum('amount');

            return [
                'supplierId' => $s->id, 'supplier' => $s->name,
                'purchaseOrdersTotal' => round($poTotal, 2),
                'expensesTotal' => round($expTotal, 2),
                'paid' => round($paid, 2),
                'openBalance' => round($poTotal + $expTotal - $paid, 2),
            ];
        })->filter(fn ($r) => $r['purchaseOrdersTotal'] > 0 || $r['expensesTotal'] > 0 || $r['paid'] > 0)->values();

        return response()->json([
            'totalOpen' => round($rows->sum('openBalance'), 2),
            'suppliers' => $rows,
        ]);
    }

    /* ---------------- Rent ledger ---------------- */

    public function rentLedger(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-leases');
        $q = RentPayment::query()->with(['lease.unit:id,code', 'client:id,name'])->orderBy('due_date');
        if ($request->filled('leaseId')) {
            $q->where('lease_id', (int) $request->input('leaseId'));
        }
        if ($request->input('filter') === 'overdue') {
            $q->whereColumn('amount_paid', '<', 'amount_due')->whereDate('due_date', '<', now()->startOfDay());
        }
        $rows = $q->limit(500)->get();

        return response()->json([
            'summary' => [
                'due' => round((float) $rows->sum('amount_due'), 2),
                'collected' => round((float) $rows->sum('amount_paid'), 2),
                'outstanding' => round((float) $rows->sum(fn ($r) => $r->remaining()), 2),
                'overdue' => round((float) $rows->filter(fn ($r) => $r->isOverdue())->sum(fn ($r) => $r->remaining()), 2),
            ],
            'data' => $rows->map(fn ($r) => ResourceMapper::for('rentPayments')->toUi($r) + [
                'unitCode' => $r->lease?->unit?->code, 'clientName' => $r->client?->name,
            ])->values(),
        ]);
    }

    public function generateRentSchedule(Request $request, int $leaseId): JsonResponse
    {
        $this->guard($request, 'real-estate-leases');
        $lease = Lease::findOrFail($leaseId);
        $created = $lease->generateRentSchedule();

        return response()->json(['created' => $created, 'rows' => $lease->rentPayments()->count()]);
    }

    public function recordRentPayment(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-leases');
        $row = RentPayment::findOrFail($id);
        $data = $request->validate([
            'amount' => 'required|numeric|gt:0',
            'method' => 'nullable|in:transfer,cheque,cash,card',
            'reference' => 'nullable|string|max:100',
            'paidDate' => 'nullable|date',
        ]);
        abort_if((float) $data['amount'] > $row->remaining() + 0.005, 422,
            tr('المبلغ أكبر من المتبقي لهذا الإيجار', 'Amount exceeds the remaining rent for this period'));
        $row->forceFill([
            'amount_paid' => round((float) $row->amount_paid + (float) $data['amount'], 2),
            'method' => $data['method'] ?? $row->method,
            'reference' => $data['reference'] ?? $row->reference,
            'paid_date' => $data['paidDate'] ?? now()->toDateString(),
        ])->save();

        return response()->json(ResourceMapper::for('rentPayments')->toUi($row->fresh()));
    }

    /* ---------------- Installment late fees ---------------- */

    /** Tenant late-fee config: percent of overdue amount OR flat amount, grace days. */
    public function lateFeeSettings(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-installments');

        return response()->json(self::lateFeeConfig());
    }

    public function updateLateFeeSettings(Request $request): JsonResponse
    {
        $this->guard($request, 'settings');
        $data = $request->validate([
            'percent' => 'nullable|numeric|min:0|max:100',
            'flat' => 'nullable|numeric|min:0',
            'graceDays' => 'nullable|integer|min:0|max:90',
            'enabled' => 'nullable|boolean',
        ]);
        $finance = (array) (Setting::read('finance') ?? []);
        $finance['lateFee'] = array_merge(self::lateFeeConfig(), $data);
        Setting::write('finance', $finance);

        return response()->json(self::lateFeeConfig());
    }

    public static function lateFeeConfig(): array
    {
        $cfg = (array) (Setting::read('finance.lateFee') ?? []);

        return [
            'enabled' => (bool) ($cfg['enabled'] ?? true),
            'percent' => (float) ($cfg['percent'] ?? 0),
            'flat' => (float) ($cfg['flat'] ?? 0),
            'graceDays' => (int) ($cfg['graceDays'] ?? 0),
        ];
    }

    /** Assess late fees for currently-overdue installments (idempotent per month). */
    public function assessLateFees(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-installments');
        $cfg = self::lateFeeConfig();
        if (! $cfg['enabled'] || ($cfg['percent'] <= 0 && $cfg['flat'] <= 0)) {
            return response()->json(['assessed' => 0, 'total' => 0,
                'message' => tr('رسوم التأخير غير مفعّلة أو قيمتها صفر في الإعدادات', 'Late fees are disabled or zero in settings')]);
        }
        $period = now()->format('Y-m');
        $cutoff = now()->startOfDay()->subDays($cfg['graceDays']);
        $overdue = InstallmentSchedule::query()
            ->whereColumn('paid_amount', '<', 'amount')
            ->whereDate('due_date', '<', $cutoff)
            ->with('saleContract:id,currency')->get();

        $assessed = 0;
        $total = 0.0;
        foreach ($overdue as $row) {
            $amount = $cfg['flat'] > 0 ? $cfg['flat'] : round($row->remaining() * $cfg['percent'] / 100, 2);
            if ($amount <= 0) {
                continue;
            }
            $fee = InstallmentLateFee::firstOrCreate(
                ['tenant_id' => $row->tenant_id, 'installment_schedule_id' => $row->id, 'period_key' => $period],
                ['sale_contract_id' => $row->sale_contract_id, 'amount' => $amount,
                 'currency' => $row->saleContract?->currency ?: 'SAR',
                 'status' => 'pending', 'assessed_at' => now()]
            );
            if ($fee->wasRecentlyCreated) {
                $assessed++;
                $total += $amount;
            }
        }

        return response()->json(['assessed' => $assessed, 'total' => round($total, 2), 'period' => $period, 'config' => $cfg]);
    }

    public function waiveLateFee(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-installments');
        $fee = InstallmentLateFee::findOrFail($id);
        abort_if($fee->status === 'paid', 422, tr('لا يمكن إعفاء رسم مدفوع', 'A paid fee cannot be waived'));
        $fee->forceFill(['status' => 'waived', 'waived_by' => $request->user()->id, 'waived_at' => now()])->save();

        return response()->json(ResourceMapper::for('installmentLateFees')->toUi($fee));
    }

    public function payLateFee(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-installments');
        $fee = InstallmentLateFee::findOrFail($id);
        abort_if($fee->status !== 'pending', 422, tr('الرسم ليس قيد الانتظار', 'Fee is not pending'));
        $fee->forceFill(['status' => 'paid', 'paid_date' => now()->toDateString()])->save();

        return response()->json(ResourceMapper::for('installmentLateFees')->toUi($fee));
    }
}
