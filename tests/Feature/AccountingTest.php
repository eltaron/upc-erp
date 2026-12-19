<?php

namespace Tests\Feature;

use App\Accounting\AccountingService;
use App\Models\Account;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\PayrollRun;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Sprint 16: double-entry accounting. */
class AccountingTest extends TestCase
{
    private function service(): AccountingService
    {
        $this->actingAs($this->staff('admin'));
        $this->api('GET', '/erp/api/accounting/accounts')->assertOk(); // resolves tenant + chart

        return app(AccountingService::class);
    }

    public function test_chart_seeded_and_unbalanced_entry_rejected(): void
    {
        $service = $this->service();
        $this->assertGreaterThanOrEqual(18, Account::count());
        $this->assertNotNull(Account::where('code', '1200')->first());

        try {
            $service->post('Bad entry', [
                ['account' => '1000', 'debit' => 100],
                ['account' => '4000', 'credit' => 90],
            ]);
            $this->fail('Unbalanced entry must be rejected');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        $this->assertSame(0, JournalEntry::where('description', 'Bad entry')->count());
    }

    public function test_manual_entry_trial_balance_and_ledger(): void
    {
        $service = $this->service();
        $entry = $service->post('Owner capital', [
            ['account' => '1100', 'debit' => 500000],
            ['account' => '3000', 'credit' => 500000],
        ]);
        $this->assertTrue($entry->isBalanced());

        $tb = $service->trialBalance();
        $this->assertEqualsWithDelta($tb['totalDebit'], $tb['totalCredit'], 0.01);
        $this->assertSame(500000.0, $tb['totalDebit']);

        $bank = Account::where('code', '1100')->firstOrFail();
        $ledger = $service->ledger($bank);
        $this->assertSame(500000.0, $ledger['closingBalance']);
        $this->assertCount(1, $ledger['rows']);
    }

    public function test_auto_posting_invoice_payment_expense_payroll_idempotent(): void
    {
        $service = $this->service();
        $invoice = Invoice::where('total', '>', 0)->whereNotIn('status', ['draft', 'cancelled'])->firstOrFail();
        $entry = $service->postInvoice($invoice);
        $this->assertNotNull($entry);
        $this->assertTrue($entry->isBalanced());
        $this->assertSame($entry->id, $service->postInvoice($invoice)->id); // idempotent

        $payment = Payment::where('amount', '>', 0)->firstOrFail();
        $this->assertTrue($service->postPayment($payment)->isBalanced());

        $expense = Expense::create([
            'date' => now()->toDateString(), 'category' => 'rent', 'description' => 'Office rent',
            'amount' => 3000, 'status' => 'approved',
        ]);
        $expenseEntry = $service->postExpense($expense);
        $this->assertTrue($expenseEntry->isBalanced());
        $this->assertSame('5200', $expenseEntry->lines->firstWhere('debit', '>', 0)->account->code);

        $run = PayrollRun::create(['month' => '2099-01', 'gross' => 10000, 'deductions' => 1000,
            'net' => 9000, 'status' => 'approved']);
        $payrollEntry = $service->postPayroll($run);
        $this->assertTrue($payrollEntry->isBalanced());
        $this->assertSame(10000.0, (float) $payrollEntry->total_debit);
    }

    public function test_sync_posts_all_and_reports_balance(): void
    {
        $this->actingAs($this->staff('admin'));
        $first = $this->api('POST', '/erp/api/accounting/sync')->assertOk()->json('posted');
        $this->assertGreaterThan(0, array_sum($first));
        $second = $this->api('POST', '/erp/api/accounting/sync')->assertOk()->json('posted');
        $this->assertSame(0, array_sum($second)); // idempotent

        $tb = $this->api('GET', '/erp/api/accounting/reports/trial-balance')->assertOk();
        $this->assertEqualsWithDelta($tb->json('totalDebit'), $tb->json('totalCredit'), 0.01);

        $bs = $this->api('GET', '/erp/api/accounting/reports/balance-sheet')->assertOk();
        $this->assertTrue($bs->json('balanced'),
            'Assets must equal liabilities + equity: '.json_encode($bs->json()));

        $pl = $this->api('GET', '/erp/api/accounting/reports/profit-and-loss')->assertOk();
        $this->assertEqualsWithDelta(
            $pl->json('totalRevenue') - $pl->json('totalExpenses'), $pl->json('netProfit'), 0.01);
    }

    public function test_reversal_mirrors_entry(): void
    {
        $service = $this->service();
        $entry = $service->post('Mistake', [
            ['account' => '5900', 'debit' => 700],
            ['account' => '1000', 'credit' => 700],
        ]);
        $reversal = $service->reverse($entry);
        $this->assertSame($reversal->id, $entry->fresh()->reversed_by_entry_id);
        $this->assertTrue($reversal->isBalanced());
        // Net effect on the expense account is zero in reports (posted only:
        // original reversed + reversal posted cancel out via mirror lines).
        $tb = $service->trialBalance();
        $row = collect($tb['rows'])->firstWhere('code', '5900');
        $this->assertTrue($row === null || abs($row['balance']) < 0.01);
    }
}
