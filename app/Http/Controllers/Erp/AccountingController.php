<?php

namespace App\Http\Controllers\Erp;

use App\Accounting\AccountingService;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Sprint 16 — double-entry accounting API + reports. */
class AccountingController extends Controller
{
    public function __construct(private AccountingService $accounting) {}

    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('accounting') && ! $tenant->entitledTo('finance')) {
            abort(403, tr('المحاسبة غير مشمولة في خطة الاشتراك', 'Accounting is not included in your plan'));
        }
    }

    public function accounts(): JsonResponse
    {
        $this->guard();
        $this->accounting->ensureChart();

        return response()->json(['data' => Account::query()->orderBy('code')->get()
            ->map(fn ($a) => ['id' => $a->id, 'code' => $a->code, 'name' => $a->name,
                'nameAr' => $a->name_ar, 'type' => $a->type, 'balance' => $a->balance()])->values()]);
    }

    public function storeAccount(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'code' => 'required|string|max:20', 'name' => 'required|string|max:160',
            'nameAr' => 'nullable|string|max:160',
            'type' => 'required|string|in:'.implode(',', Account::TYPES),
            'parentId' => 'nullable|integer',
        ]);
        abort_if(Account::query()->where('code', $data['code'])->exists(), 422,
            tr('كود الحساب مستخدم', 'Account code already used'));
        $account = Account::create([
            'code' => $data['code'], 'name' => $data['name'], 'name_ar' => $data['nameAr'] ?? null,
            'type' => $data['type'], 'parent_id' => $data['parentId'] ?? null, 'is_active' => true,
        ]);

        return response()->json(['id' => $account->id, 'code' => $account->code], 201);
    }

    public function entries(Request $request): JsonResponse
    {
        $this->guard();
        $rows = JournalEntry::query()->with('lines')
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->orderByDesc('date')->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($e) => $this->entryPayload($e))->values()]);
    }

    public function storeEntry(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'description' => 'required|string|max:255', 'date' => 'nullable|date',
            'lines' => 'required|array|min:2',
            'lines.*.account' => 'required',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.memo' => 'nullable|string|max:255',
        ]);
        $entry = $this->accounting->post($data['description'], $data['lines'], [
            'date' => $data['date'] ?? now()->toDateString(), 'created_by' => $request->user()->id,
        ]);

        return response()->json($this->entryPayload($entry), 201);
    }

    public function reverseEntry(int $id): JsonResponse
    {
        $this->guard();
        $entry = JournalEntry::query()->with('lines')->findOrFail($id);
        $reversal = $this->accounting->reverse($entry);

        return response()->json($this->entryPayload($reversal->load('lines')));
    }

    /** Auto-post all unposted invoices/payments/expenses/payroll. */
    public function sync(): JsonResponse
    {
        $this->guard();

        return response()->json(['posted' => $this->accounting->syncAll()]);
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $this->guard();

        return response()->json($this->accounting->trialBalance($request->query('from'), $request->query('to')));
    }

    public function profitAndLoss(Request $request): JsonResponse
    {
        $this->guard();

        return response()->json($this->accounting->profitAndLoss($request->query('from'), $request->query('to')));
    }

    public function balanceSheet(Request $request): JsonResponse
    {
        $this->guard();

        return response()->json($this->accounting->balanceSheet($request->query('to')));
    }

    public function ledger(Request $request, int $accountId): JsonResponse
    {
        $this->guard();
        $account = Account::query()->findOrFail($accountId);

        return response()->json($this->accounting->ledger($account, $request->query('from'), $request->query('to')));
    }

    private function entryPayload(JournalEntry $e): array
    {
        return [
            'id' => $e->id, 'date' => $e->date?->toDateString(), 'description' => $e->description,
            'sourceType' => $e->source_type, 'sourceId' => $e->source_id, 'status' => $e->status,
            'totalDebit' => (float) $e->total_debit, 'totalCredit' => (float) $e->total_credit,
            'balanced' => $e->isBalanced(),
            'lines' => $e->lines->map(fn ($l) => [
                'accountCode' => $l->account?->code, 'accountName' => $l->account?->name,
                'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'memo' => $l->memo,
            ])->values(),
        ];
    }
}
