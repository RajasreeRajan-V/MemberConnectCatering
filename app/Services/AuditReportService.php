<?php

namespace App\Services;

use App\Models\BalanceSheetTransaction;
use App\Models\Expense;

class AuditReportService
{
    public function __construct(private readonly BalanceSheetService $balanceSheetService)
    {
    }

    public function generate(?int $unitId = null, ?string $fromDate = null, ?string $toDate = null): array
    {
        if (!BalanceSheetTransaction::exists()) {
            $this->balanceSheetService->syncFromSources();
        }

        $statement = $this->balanceSheetService->getStatement($unitId, $fromDate, $toDate);
        $txns = $statement['transactions'];

        // 1. Cash Book Reconciliation
        $expectedCash = round($statement['opening_cash'] + $statement['cash_receipts'] - $statement['cash_payments'], 2);
        $cashMatches  = abs($expectedCash - $statement['closing_cash']) < 0.01;
        $cashNegative = $statement['closing_cash'] < 0;

        // 2. Bank Book Reconciliation
        $expectedBank = round($statement['opening_bank'] + $statement['bank_deposits'] - $statement['bank_withdrawals'], 2);
        $bankMatches  = abs($expectedBank - $statement['closing_bank']) < 0.01;
        $bankNegative = $statement['closing_bank'] < 0;

        // 3. Net Worth & P&L Cross-Check
        $openingTotal = round($statement['opening_cash'] + $statement['opening_bank'], 2);
        $closingTotal = round($statement['closing_cash'] + $statement['closing_bank'], 2);
        $netChange    = round($closingTotal - $openingTotal, 2);
        $pnlMatches   = abs($netChange - $statement['net_pnl']) < 0.01;

        // 4. Income & Expense Schedule Integrity
        $schedIncomeSum  = round(array_sum($statement['income_by_category']), 2);
        $schedExpenseSum = round(array_sum($statement['expense_by_category']), 2);
        $schedMatches    = abs($schedIncomeSum - $statement['total_income']) < 0.01
            && abs($schedExpenseSum - $statement['total_expenses']) < 0.01;

        // 5. Manual Voucher Reference Check
        $missingRefCount = $txns->filter(fn ($t) => $t->is_manual && trim((string) $t->reference_number) === '')->count();

        // 6. Pending Expense Liabilities
        $pendingExpQuery = Expense::where('status', 'PENDING')
            ->when($unitId !== null, fn ($q) => $q->where('unit_id', $unitId))
            ->when($fromDate, fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expense_date', '<=', $toDate));
        $pendingExpCount  = (clone $pendingExpQuery)->count();
        $pendingExpAmount = round((float) (clone $pendingExpQuery)->sum('amount'), 2);

        // 7. Operating Position
        $isSurplus = $statement['net_pnl'] >= 0;

        $checks = [
            [
                'no'      => 1,
                'name'    => 'Cash Book Reconciliation',
                'formula' => 'Opening Cash + Receipts − Payments = Closing Cash',
                'detail'  => sprintf(
                    '₹%s + ₹%s − ₹%s = ₹%s',
                    number_format($statement['opening_cash'], 2),
                    number_format($statement['cash_receipts'], 2),
                    number_format($statement['cash_payments'], 2),
                    number_format($statement['closing_cash'], 2)
                ),
                'status'  => (!$cashMatches || $cashNegative) ? 'FAIL' : 'PASS',
                'note'    => $cashNegative ? 'Negative cash balance detected!' : ($cashMatches ? 'Reconciled' : 'Balance mismatch'),
            ],
            [
                'no'      => 2,
                'name'    => 'Bank Book Reconciliation',
                'formula' => 'Opening Bank + Deposits − Withdrawals = Closing Bank',
                'detail'  => sprintf(
                    '₹%s + ₹%s − ₹%s = ₹%s',
                    number_format($statement['opening_bank'], 2),
                    number_format($statement['bank_deposits'], 2),
                    number_format($statement['bank_withdrawals'], 2),
                    number_format($statement['closing_bank'], 2)
                ),
                'status'  => (!$bankMatches || $bankNegative) ? 'FAIL' : 'PASS',
                'note'    => $bankNegative ? 'Negative bank balance detected!' : ($bankMatches ? 'Reconciled' : 'Balance mismatch'),
            ],
            [
                'no'      => 3,
                'name'    => 'Net Worth & P&L Cross-Check',
                'formula' => 'Closing Balance − Opening Balance = Net P&L',
                'detail'  => sprintf(
                    '₹%s − ₹%s = ₹%s (P&L: ₹%s)',
                    number_format($closingTotal, 2),
                    number_format($openingTotal, 2),
                    number_format($netChange, 2),
                    number_format($statement['net_pnl'], 2)
                ),
                'status'  => $pnlMatches ? 'PASS' : 'FAIL',
                'note'    => $pnlMatches ? 'Transfers excluded properly; books balance' : 'Discrepancy detected',
            ],
            [
                'no'      => 4,
                'name'    => 'Income & Expense Schedule Integrity',
                'formula' => 'Sum(Schedule A) = Total Income; Sum(Schedule B) = Total Expense',
                'detail'  => sprintf(
                    'Income: ₹%s | Expense: ₹%s',
                    number_format($schedIncomeSum, 2),
                    number_format($schedExpenseSum, 2)
                ),
                'status'  => $schedMatches ? 'PASS' : 'FAIL',
                'note'    => $schedMatches ? 'All schedules match ledger totals' : 'Schedule mismatch',
            ],
            [
                'no'      => 5,
                'name'    => 'Manual Voucher Reference Check',
                'formula' => 'All manual entries must carry a voucher/receipt reference',
                'detail'  => $missingRefCount . ' manual entry(ies) missing reference',
                'status'  => $missingRefCount > 0 ? 'WARNING' : 'PASS',
                'note'    => $missingRefCount > 0 ? 'Add voucher/receipt numbers to manual entries' : 'All manual vouchers referenced',
            ],
            [
                'no'      => 6,
                'name'    => 'Pending Expense Liabilities',
                'formula' => 'Unpaid PENDING expenses awaiting settlement',
                'detail'  => $pendingExpCount . ' pending expense(s) totaling ₹' . number_format($pendingExpAmount, 2),
                'status'  => $pendingExpCount > 0 ? 'WARNING' : 'PASS',
                'note'    => $pendingExpCount > 0 ? 'Pending liabilities not yet posted as PAID' : 'No pending expense liabilities',
            ],
            [
                'no'      => 7,
                'name'    => 'Operating Position (Surplus vs Net Loss)',
                'formula' => 'Total Income − Total Expenses >= 0',
                'detail'  => ($isSurplus ? 'Surplus: ' : 'Net Loss: -') . '₹' . number_format(abs($statement['net_pnl']), 2),
                'status'  => $isSurplus ? 'PASS' : 'WARNING',
                'note'    => $isSurplus ? 'Operating in surplus' : 'Operating in Net Loss',
            ],
        ];

        // Audit Trail by Source
        $mobileApp = $txns->filter(fn ($t) => $t->is_app_payment);
        $manual    = $txns->filter(fn ($t) => $t->is_manual);
        $system    = $txns->filter(fn ($t) => !$t->is_app_payment && !$t->is_manual);

        $sourceTrail = [
            [
                'source' => 'Mobile App Payments',
                'count'  => $mobileApp->count(),
                'amount' => round((float) $mobileApp->sum('amount'), 2),
            ],
            [
                'source' => 'System / Admin Synced',
                'count'  => $system->count(),
                'amount' => round((float) $system->sum('amount'), 2),
            ],
            [
                'source' => 'Manual Direct Entries',
                'count'  => $manual->count(),
                'amount' => round((float) $manual->sum('amount'), 2),
            ],
        ];

        $unitSummaries = $unitId === null ? $this->balanceSheetService->getUnitSummaries() : collect();

        $passCount = collect($checks)->where('status', 'PASS')->count();
        $warnCount = collect($checks)->where('status', 'WARNING')->count();
        $failCount = collect($checks)->where('status', 'FAIL')->count();

        return [
            'statement'          => $statement,
            'checks'             => $checks,
            'pass_count'         => $passCount,
            'warning_count'      => $warnCount,
            'fail_count'         => $failCount,
            'opening_total'      => $openingTotal,
            'closing_total'      => $closingTotal,
            'pending_exp_count'  => $pendingExpCount,
            'pending_exp_amount' => $pendingExpAmount,
            'source_trail'       => $sourceTrail,
            'unit_summaries'     => $unitSummaries,
        ];
    }
}
