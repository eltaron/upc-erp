<?php

namespace App\Accounting;

use App\Models\Account;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Saas\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sprint 16 — double-entry accounting core.
 * Every entry must balance (Σdebit = Σcredit) or it is rejected.
 * Auto-posting from invoices/payments/expenses/payroll is idempotent per
 * source document (unique tenant+source), so re-running sync never
 * double-posts. Reports read posted entries only.
 */
class AccountingService
{
    /** Default chart: code => [name, name_ar, type] */
    public const CHART = [
        '1000' => ['Cash', 'النقدية', 'asset'],
        '1100' => ['Bank', 'البنك', 'asset'],
        '1200' => ['Accounts Receivable', 'ذمم العملاء', 'asset'],
        '1300' => ['Inventory', 'المخزون', 'asset'],
        '1500' => ['Equipment & Fixed Assets', 'المعدات والأصول الثابتة', 'asset'],
        '2000' => ['Accounts Payable', 'ذمم الموردين', 'liability'],
        '2100' => ['VAT Payable', 'ضريبة القيمة المضافة المستحقة', 'liability'],
        '2200' => ['Salaries Payable', 'رواتب مستحقة', 'liability'],
        '3000' => ['Capital', 'رأس المال', 'equity'],
        '3100' => ['Retained Earnings', 'أرباح محتجزة', 'equity'],
        '4000' => ['Contracting & Sales Revenue', 'إيرادات المقاولات والمبيعات', 'revenue'],
        '4100' => ['Other Income', 'إيرادات أخرى', 'revenue'],
        '5000' => ['Cost of Works', 'تكلفة الأعمال', 'expense'],
        '5100' => ['Salaries & Wages', 'رواتب وأجور', 'expense'],
        '5200' => ['Rent', 'إيجارات', 'expense'],
        '5300' => ['Utilities & Services', 'مرافق وخدمات', 'expense'],
        '5400' => ['Subcontractor Costs', 'تكاليف مقاولي الباطن', 'expense'],
        '5900' => ['Other Expenses', 'مصروفات أخرى', 'expense'],
    ];

    public function tenantId(): ?int
    {
        return app(TenantContext::class)->id();
    }

    /** Create the default chart for the current tenant (idempotent). */
    public function ensureChart(): void
    {
        foreach (self::CHART as $code => [$name, $nameAr, $type]) {
            Account::updateOrCreate(
                ['tenant_id' => $this->tenantId(), 'code' => $code],
                ['name' => $name, 'name_ar' => $nameAr, 'type' => $type, 'is_system' => true, 'is_active' => true]
            );
        }
    }

    public function account(string $code): Account
    {
        $this->ensureChart();

        return Account::query()->where('code', $code)->firstOrFail();
    }

    /**
     * Post a balanced journal entry.
     * $lines: [['account' => code|id, 'debit' => x, 'credit' => y, 'memo' => ?, 'project_id' => ?, 'client_id' => ?], ...]
     */
    public function post(string $description, array $lines, array $meta = []): JournalEntry
    {
        $this->ensureChart();
        $resolved = [];
        $debit = 0.0;
        $credit = 0.0;
        foreach ($lines as $line) {
            // Integer = account id; string = account code ('5900' is a code, not an id)
            $account = is_int($line['account'])
                ? Account::query()->findOrFail($line['account'])
                : Account::query()->where('code', (string) $line['account'])->firstOrFail();
            $d = round((float) ($line['debit'] ?? 0), 2);
            $c = round((float) ($line['credit'] ?? 0), 2);
            if ($d < 0 || $c < 0 || ($d > 0 && $c > 0) || ($d == 0.0 && $c == 0.0)) {
                throw ValidationException::withMessages([
                    'lines' => tr('كل سطر قيد يجب أن يكون مدينًا أو دائنًا فقط وبقيمة موجبة', 'Each journal line must be debit XOR credit with a positive amount'),
                ]);
            }
            $debit += $d;
            $credit += $c;
            $resolved[] = ['account_id' => $account->id, 'debit' => $d, 'credit' => $c,
                'memo' => $line['memo'] ?? null, 'project_id' => $line['project_id'] ?? null,
                'client_id' => $line['client_id'] ?? null];
        }
        if (count($resolved) < 2 || abs($debit - $credit) >= 0.005 || $debit <= 0) {
            throw ValidationException::withMessages([
                'lines' => tr("القيد غير متوازن: مدين $debit ≠ دائن $credit", "Journal entry does not balance: debit $debit ≠ credit $credit"),
            ]);
        }

        return DB::transaction(function () use ($description, $resolved, $debit, $credit, $meta) {
            $entry = JournalEntry::create([
                'tenant_id' => $this->tenantId(),
                'date' => $meta['date'] ?? now()->toDateString(),
                'description' => $description,
                'source_type' => $meta['source_type'] ?? 'manual',
                'source_id' => $meta['source_id'] ?? null,
                'status' => $meta['status'] ?? 'posted',
                'total_debit' => $debit, 'total_credit' => $credit,
                'created_by' => $meta['created_by'] ?? auth()->id(),
            ]);
            foreach ($resolved as $line) {
                JournalLine::create(array_merge($line, [
                    'tenant_id' => $this->tenantId(), 'journal_entry_id' => $entry->id,
                ]));
            }

            return $entry->fresh('lines');
        });
    }

    /** Reverse a posted entry with a mirror entry; original is marked reversed. */
    public function reverse(JournalEntry $entry): JournalEntry
    {
        abort_unless($entry->status === 'posted' && ! $entry->reversed_by_entry_id, 422,
            tr('لا يمكن عكس إلا قيد مرحّل غير معكوس', 'Only a posted, not-yet-reversed entry can be reversed'));
        $lines = $entry->lines->map(fn ($l) => [
            'account' => $l->account_id, 'debit' => (float) $l->credit, 'credit' => (float) $l->debit,
            'memo' => $l->memo, 'project_id' => $l->project_id, 'client_id' => $l->client_id,
        ])->all();
        $reversal = $this->post('Reversal: '.$entry->description, $lines, [
            'source_type' => 'reversal', 'source_id' => $entry->id, 'date' => now()->toDateString(),
        ]);
        // Original stays posted; the mirror entry cancels it in every report.
        $entry->forceFill(['reversed_by_entry_id' => $reversal->id])->save();

        return $reversal;
    }

    private function alreadyPosted(string $sourceType, int $sourceId): ?JournalEntry
    {
        return JournalEntry::query()->where('source_type', $sourceType)
            ->where('source_id', $sourceId)->first();
    }

    /** Invoice: Dr AR (total) / Cr Revenue (net) + Cr VAT payable. */
    public function postInvoice(Invoice $invoice): ?JournalEntry
    {
        if (in_array($invoice->status, ['draft', 'cancelled'], true) || (float) $invoice->total <= 0) {
            return null;
        }
        if ($existing = $this->alreadyPosted('invoice', $invoice->id)) {
            return $existing;
        }
        $lines = [
            ['account' => '1200', 'debit' => (float) $invoice->total, 'client_id' => $invoice->client_id, 'project_id' => $invoice->project_id],
            ['account' => '4000', 'credit' => (float) $invoice->amount, 'project_id' => $invoice->project_id],
        ];
        if ((float) $invoice->vat > 0) {
            $lines[] = ['account' => '2100', 'credit' => (float) $invoice->vat];
        } elseif (abs((float) $invoice->total - (float) $invoice->amount) >= 0.005) {
            $lines[1]['credit'] = (float) $invoice->total; // header-only odd totals stay balanced
        }

        return $this->post('Invoice '.$invoice->number, $lines, [
            'source_type' => 'invoice', 'source_id' => $invoice->id,
            'date' => $invoice->issue_date?->toDateString() ?? now()->toDateString(),
        ]);
    }

    /** Payment received: Dr Cash/Bank / Cr AR. */
    public function postPayment(Payment $payment): ?JournalEntry
    {
        if ((float) $payment->amount <= 0) {
            return null;
        }
        if ($existing = $this->alreadyPosted('payment', $payment->id)) {
            return $existing;
        }
        $cashAccount = in_array($payment->method, ['cash'], true) ? '1000' : '1100';

        return $this->post('Payment '.$payment->number, [
            ['account' => $cashAccount, 'debit' => (float) $payment->amount, 'client_id' => $payment->client_id],
            ['account' => '1200', 'credit' => (float) $payment->amount, 'client_id' => $payment->client_id],
        ], ['source_type' => 'payment', 'source_id' => $payment->id,
            'date' => $payment->date?->toDateString() ?? now()->toDateString()]);
    }

    /** Approved expense: Dr expense account / Cr AP (or Cash when paid). */
    public function postExpense(Expense $expense): ?JournalEntry
    {
        if ($expense->status !== 'approved' || (float) $expense->amount <= 0) {
            return null;
        }
        if ($existing = $this->alreadyPosted('expense', $expense->id)) {
            return $existing;
        }
        $expenseAccount = match (true) {
            str_contains((string) $expense->category, 'salary') || str_contains((string) $expense->category, 'رواتب') => '5100',
            str_contains((string) $expense->category, 'rent') || str_contains((string) $expense->category, 'إيجار') => '5200',
            str_contains((string) $expense->category, 'subcontract') => '5400',
            default => '5900',
        };
        $paid = (float) ($expense->paid_amount ?? 0) >= (float) $expense->amount;

        return $this->post('Expense: '.$expense->description, [
            ['account' => $expenseAccount, 'debit' => (float) $expense->amount, 'project_id' => $expense->project_id],
            ['account' => $paid ? '1100' : '2000', 'credit' => (float) $expense->amount, 'project_id' => $expense->project_id],
        ], ['source_type' => 'expense', 'source_id' => $expense->id,
            'date' => $expense->date?->toDateString() ?? now()->toDateString()]);
    }

    /** Payroll run: Dr Salaries (gross) / Cr Salaries payable (net) + Cr AP (deductions). */
    public function postPayroll(PayrollRun $run): ?JournalEntry
    {
        if (! in_array($run->status, ['approved', 'paid'], true) || (float) $run->gross <= 0) {
            return null;
        }
        if ($existing = $this->alreadyPosted('payroll', $run->id)) {
            return $existing;
        }
        $lines = [
            ['account' => '5100', 'debit' => (float) $run->gross],
            ['account' => $run->status === 'paid' ? '1100' : '2200', 'credit' => (float) $run->net],
        ];
        if ((float) $run->deductions > 0) {
            $lines[] = ['account' => '2000', 'credit' => (float) $run->deductions];
        } elseif (abs((float) $run->gross - (float) $run->net) >= 0.005) {
            $lines[1]['credit'] = (float) $run->gross;
        }

        return $this->post('Payroll '.$run->month, $lines, [
            'source_type' => 'payroll', 'source_id' => $run->id,
            'date' => $run->month.'-01',
        ]);
    }

    /** Post every unposted source document. Returns counts per source. */
    public function syncAll(): array
    {
        $counts = ['invoices' => 0, 'payments' => 0, 'expenses' => 0, 'payroll' => 0];
        Invoice::query()->whereNotIn('status', ['draft', 'cancelled'])->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $row) {
                $before = $this->alreadyPosted('invoice', $row->id);
                if (! $before && $this->postInvoice($row)) {
                    $counts['invoices']++;
                }
            }
        });
        Payment::query()->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $row) {
                if (! $this->alreadyPosted('payment', $row->id) && $this->postPayment($row)) {
                    $counts['payments']++;
                }
            }
        });
        Expense::query()->where('status', 'approved')->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $row) {
                if (! $this->alreadyPosted('expense', $row->id) && $this->postExpense($row)) {
                    $counts['expenses']++;
                }
            }
        });
        PayrollRun::query()->whereIn('status', ['approved', 'paid'])->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $row) {
                if (! $this->alreadyPosted('payroll', $row->id) && $this->postPayroll($row)) {
                    $counts['payroll']++;
                }
            }
        });

        return $counts;
    }

    public function trialBalance(?string $from = null, ?string $to = null): array
    {
        $this->ensureChart();
        $rows = Account::query()->orderBy('code')->get()->map(function ($a) use ($from, $to) {
            $balance = $a->balance($from, $to);

            return ['code' => $a->code, 'name' => $a->name, 'nameAr' => $a->name_ar, 'type' => $a->type,
                'debit' => $a->isDebitNormal() ? max($balance, 0) : max(-$balance, 0),
                'credit' => $a->isDebitNormal() ? max(-$balance, 0) : max($balance, 0),
                'balance' => $balance];
        })->filter(fn ($r) => $r['debit'] != 0.0 || $r['credit'] != 0.0)->values();

        return ['rows' => $rows->all(),
            'totalDebit' => round($rows->sum('debit'), 2),
            'totalCredit' => round($rows->sum('credit'), 2)];
    }

    public function profitAndLoss(?string $from = null, ?string $to = null): array
    {
        $this->ensureChart();
        $section = fn (string $type) => Account::query()->where('type', $type)->orderBy('code')->get()
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'amount' => $a->balance($from, $to)])
            ->filter(fn ($r) => $r['amount'] != 0.0)->values();
        $revenue = $section('revenue');
        $expenses = $section('expense');

        return ['revenue' => $revenue->all(), 'expenses' => $expenses->all(),
            'totalRevenue' => round($revenue->sum('amount'), 2),
            'totalExpenses' => round($expenses->sum('amount'), 2),
            'netProfit' => round($revenue->sum('amount') - $expenses->sum('amount'), 2)];
    }

    public function balanceSheet(?string $to = null): array
    {
        $this->ensureChart();
        $section = fn (string $type) => Account::query()->where('type', $type)->orderBy('code')->get()
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'amount' => $a->balance(null, $to)])
            ->filter(fn ($r) => $r['amount'] != 0.0)->values();
        $assets = $section('asset');
        $liabilities = $section('liability');
        $equity = $section('equity');
        $pl = $this->profitAndLoss(null, $to);
        $totalAssets = round($assets->sum('amount'), 2);
        $totalLiabilities = round($liabilities->sum('amount'), 2);
        $totalEquity = round($equity->sum('amount') + $pl['netProfit'], 2);

        return ['assets' => $assets->all(), 'liabilities' => $liabilities->all(), 'equity' => $equity->all(),
            'retainedProfit' => $pl['netProfit'],
            'totalAssets' => $totalAssets, 'totalLiabilities' => $totalLiabilities,
            'totalEquity' => $totalEquity,
            'balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01];
    }

    public function ledger(Account $account, ?string $from = null, ?string $to = null): array
    {
        $lines = $account->lines()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->when($from, fn ($q) => $q->whereDate('journal_entries.date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('journal_entries.date', '<=', $to))
            ->orderBy('journal_entries.date')->orderBy('journal_lines.id')
            ->select('journal_lines.*', 'journal_entries.date as entry_date', 'journal_entries.description as entry_description')
            ->get();
        $running = 0.0;
        $rows = $lines->map(function ($l) use ($account, &$running) {
            $running += $account->isDebitNormal()
                ? (float) $l->debit - (float) $l->credit
                : (float) $l->credit - (float) $l->debit;

            return ['date' => (string) $l->entry_date, 'description' => $l->entry_description,
                'debit' => (float) $l->debit, 'credit' => (float) $l->credit,
                'balance' => round($running, 2)];
        })->all();

        return ['account' => ['code' => $account->code, 'name' => $account->name, 'type' => $account->type],
            'rows' => $rows, 'closingBalance' => round($running, 2)];
    }
}
