<?php

namespace App\Services;

use App\Models\BalanceSheetTransaction;
use App\Models\Expense;
use App\Models\FundraisingDonation;
use App\Models\MemberProfile;
use App\Models\MonthlyFeeDue;
use App\Models\OtherFeePayment;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\SchemeFeeDue;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BalanceSheetService
{
    public function syncFromSources(): array
    {
        $counts = [
            'payment_transactions'   => 0,
            'payments'               => 0,
            'scheme_fee_dues'        => 0,
            'other_fee_payments'     => 0,
            'monthly_fee_dues'       => 0,
            'fundraising_donations'  => 0,
            'expenses'               => 0,
        ];

        $userUnitMap = MemberProfile::pluck('unit_id', 'user_id')->all();

        DB::transaction(function () use (&$counts, $userUnitMap) {
            // 1. Mobile App PaymentTransactions
            $appTxGatewayIds = [];
            $appTxKeys = [];

            PaymentTransaction::with('user')
                ->where('status', 'SUCCESS')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $userUnitMap, &$appTxGatewayIds, &$appTxKeys) {
                    foreach ($rows as $tx) {
                        if ($tx->gateway_transaction_id) {
                            $appTxGatewayIds[$tx->gateway_transaction_id] = true;
                        }
                        $appTxKeys[$tx->user_id . '|' . $tx->type . '|' . $tx->reference_id] = true;

                        $category = match ((int) $tx->type) {
                            1 => 'Monthly Fees',
                            2 => 'Other Fees',
                            3 => 'Fundraising Contributions',
                            4 => 'Scheme Fees',
                            5 => 'Registration Fees',
                            default => 'App Collections',
                        };

                        $unitId = $userUnitMap[$tx->user_id] ?? null;

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'payment_transaction', 'source_id' => $tx->id],
                            [
                                'unit_id'          => $unitId,
                                'transaction_date' => $tx->paid_date ? $tx->paid_date->toDateString() : $tx->created_at->toDateString(),
                                'type'             => 'INCOME',
                                'category'         => $category,
                                'description'      => $tx->title ?: ($category . ' payment'),
                                'amount'           => $tx->amount,
                                'book_type'        => $this->inferBookType($tx->method),
                                'payment_method'   => $tx->method ?: 'UPI',
                                'reference_number' => $tx->gateway_transaction_id ?: ('PTX-' . $tx->id),
                                'party_name'       => $tx->user?->name,
                                'is_app_payment'   => true,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['payment_transactions']++;
                    }
                });

            // 2. Payments (Membership, Renewal, Event) — skip if already in PaymentTransaction
            Payment::with(['user', 'memberProfile'])
                ->where('status', 'SUCCESS')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $userUnitMap, $appTxGatewayIds) {
                    foreach ($rows as $p) {
                        $ref = $p->transaction_id ?: $p->razorpay_payment_id;
                        if ($ref && isset($appTxGatewayIds[$ref])) {
                            continue;
                        }

                        $category = match (strtoupper((string) $p->payment_type)) {
                            'MEMBERSHIP' => 'Membership Fees',
                            'RENEWAL'    => 'Renewal Fees',
                            'EVENT'      => 'Event Fees',
                            default      => 'Membership & Fee Collections',
                        };

                        $unitId = $p->memberProfile?->unit_id ?? ($userUnitMap[$p->user_id] ?? null);

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'payment', 'source_id' => $p->id],
                            [
                                'unit_id'          => $unitId,
                                'transaction_date' => $p->paid_at ? $p->paid_at->toDateString() : $p->created_at->toDateString(),
                                'type'             => 'INCOME',
                                'category'         => $category,
                                'description'      => $p->notes ?: ($category . ($p->membership_id ? " ({$p->membership_id})" : '')),
                                'amount'           => $p->amount,
                                'book_type'        => $this->inferBookType($p->payment_method),
                                'payment_method'   => $p->payment_method ?: 'ONLINE',
                                'reference_number' => $ref ?: ('PAY-' . $p->id),
                                'party_name'       => $p->user?->name,
                                'is_app_payment'   => true,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['payments']++;
                    }
                });

            // 3. SchemeFeeDue (PAID) — skip if paid via PaymentTransaction
            SchemeFeeDue::with(['scheme', 'memberProfile.user'])
                ->where('status', 'PAID')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $appTxKeys) {
                    foreach ($rows as $due) {
                        $userId = $due->memberProfile?->user_id;
                        if ($userId && isset($appTxKeys[$userId . '|4|si' . $due->id])) {
                            continue;
                        }

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'scheme_fee_due', 'source_id' => $due->id],
                            [
                                'unit_id'          => $due->memberProfile?->unit_id,
                                'transaction_date' => $due->paid_date ? $due->paid_date->toDateString() : ($due->updated_at?->toDateString() ?? now()->toDateString()),
                                'type'             => 'INCOME',
                                'category'         => 'Scheme Fees',
                                'description'      => ($due->scheme?->title ?? 'Scheme') . ($due->month_year ? " ({$due->month_year})" : ''),
                                'amount'           => $due->amount,
                                'book_type'        => 'BANK',
                                'payment_method'   => 'SYSTEM',
                                'reference_number' => 'SCH-' . $due->id,
                                'party_name'       => $due->memberProfile?->user?->name,
                                'is_app_payment'   => false,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['scheme_fee_dues']++;
                    }
                });

            // 4. OtherFeePayment (PAID) — skip if paid via PaymentTransaction
            OtherFeePayment::with(['otherFee', 'memberProfile.user'])
                ->where('status', 'PAID')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $appTxKeys) {
                    foreach ($rows as $op) {
                        $userId = $op->memberProfile?->user_id;
                        if ($userId && isset($appTxKeys[$userId . '|2|of' . $op->other_fee_id])) {
                            continue;
                        }

                        $amount = (float) ($op->otherFee?->amount ?? 0);
                        if ($amount <= 0) {
                            continue;
                        }

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'other_fee_payment', 'source_id' => $op->id],
                            [
                                'unit_id'          => $op->memberProfile?->unit_id ?? $op->otherFee?->unit_id,
                                'transaction_date' => $op->paid_date ? $op->paid_date->toDateString() : ($op->updated_at?->toDateString() ?? now()->toDateString()),
                                'type'             => 'INCOME',
                                'category'         => 'Other Fees',
                                'description'      => $op->otherFee?->title ?? 'Other Fee',
                                'amount'           => $amount,
                                'book_type'        => 'BANK',
                                'payment_method'   => 'SYSTEM',
                                'reference_number' => 'OTH-' . $op->id,
                                'party_name'       => $op->memberProfile?->user?->name,
                                'is_app_payment'   => false,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['other_fee_payments']++;
                    }
                });

            // 5. MonthlyFeeDue (PAID) — skip if paid via PaymentTransaction
            MonthlyFeeDue::with(['memberProfile.user'])
                ->where('status', 'PAID')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $appTxKeys) {
                    foreach ($rows as $md) {
                        $userId = $md->memberProfile?->user_id;
                        $ymKey = $md->due_date ? ('mf_' . $md->due_date->format('Y_m')) : '';
                        if ($userId && (isset($appTxKeys[$userId . '|1|mf' . $md->id]) || ($ymKey && isset($appTxKeys[$userId . '|1|' . $ymKey])))) {
                            continue;
                        }

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'monthly_fee_due', 'source_id' => $md->id],
                            [
                                'unit_id'          => $md->memberProfile?->unit_id,
                                'transaction_date' => $md->paid_date ? $md->paid_date->toDateString() : ($md->updated_at?->toDateString() ?? now()->toDateString()),
                                'type'             => 'INCOME',
                                'category'         => 'Monthly Fees',
                                'description'      => 'Monthly Membership Fee' . ($md->month_year ? " ({$md->month_year})" : ''),
                                'amount'           => $md->amount,
                                'book_type'        => 'BANK',
                                'payment_method'   => 'SYSTEM',
                                'reference_number' => 'MON-' . $md->id,
                                'party_name'       => $md->memberProfile?->user?->name,
                                'is_app_payment'   => false,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['monthly_fee_dues']++;
                    }
                });

            // 6. FundraisingDonation (SUCCESS) — skip if already in PaymentTransaction
            FundraisingDonation::with(['campaign', 'user'])
                ->where('status', 'SUCCESS')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts, $userUnitMap, $appTxGatewayIds) {
                    foreach ($rows as $fd) {
                        if ($fd->gateway_transaction_id && isset($appTxGatewayIds[$fd->gateway_transaction_id])) {
                            continue;
                        }

                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'fundraising_donation', 'source_id' => $fd->id],
                            [
                                'unit_id'          => $userUnitMap[$fd->user_id] ?? $fd->campaign?->unit_id,
                                'transaction_date' => $fd->created_at ? $fd->created_at->toDateString() : now()->toDateString(),
                                'type'             => 'INCOME',
                                'category'         => 'Fundraising Contributions',
                                'description'      => $fd->campaign?->title ?? 'Fundraising Contribution',
                                'amount'           => $fd->amount,
                                'book_type'        => $this->inferBookType($fd->payment_method),
                                'payment_method'   => $fd->payment_method ?: 'UPI',
                                'reference_number' => $fd->gateway_transaction_id ?: ('FND-' . $fd->id),
                                'party_name'       => $fd->user?->name,
                                'is_app_payment'   => true,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['fundraising_donations']++;
                    }
                });

            // 7. Expenses (PAID)
            Expense::where('status', 'PAID')
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$counts) {
                    foreach ($rows as $e) {
                        BalanceSheetTransaction::updateOrCreate(
                            ['source_type' => 'expense', 'source_id' => $e->id],
                            [
                                'unit_id'          => $e->unit_id,
                                'transaction_date' => $e->expense_date ? $e->expense_date->toDateString() : $e->created_at->toDateString(),
                                'type'             => 'EXPENSE',
                                'category'         => $e->category ?: 'General Expenses',
                                'description'      => $e->title . ($e->description ? ' - ' . $e->description : ''),
                                'amount'           => $e->amount,
                                'book_type'        => $this->inferBookType($e->payment_method),
                                'payment_method'   => $e->payment_method ?: 'CASH',
                                'reference_number' => 'EXP-' . $e->id,
                                'party_name'       => $e->paid_to,
                                'is_app_payment'   => false,
                                'is_manual'        => false,
                            ]
                        );
                        $counts['expenses']++;
                    }
                });
        });

        return $counts;
    }

    public function getStatement(?int $unitId = null, ?string $fromDate = null, ?string $toDate = null): array
    {
        $openingCash = 0.0;
        $openingBank = 0.0;

        if ($fromDate) {
            $prior = BalanceSheetTransaction::query()
                ->when($unitId !== null, fn ($q) => $q->where('unit_id', $unitId))
                ->whereDate('transaction_date', '<', $fromDate)
                ->orderBy('transaction_date')
                ->orderBy('id')
                ->get();

            foreach ($prior as $row) {
                [$openingCash, $openingBank] = $this->applyToBooks($row, $openingCash, $openingBank);
            }
        }

        $transactions = BalanceSheetTransaction::with('unit')
            ->when($unitId !== null, fn ($q) => $q->where('unit_id', $unitId))
            ->when($fromDate, fn ($q) => $q->whereDate('transaction_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('transaction_date', '<=', $toDate))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIncome = 0.0;
        $totalExpenses = 0.0;
        $appPaymentsTotal = 0.0;
        $incomeByCategory = [];
        $expenseByCategory = [];

        $cashRunning = $openingCash;
        $bankRunning = $openingBank;
        $cashBook = [];
        $bankBook = [];
        $cashReceipts = 0.0;
        $cashPayments = 0.0;
        $bankDeposits = 0.0;
        $bankWithdrawals = 0.0;

        foreach ($transactions as $row) {
            $amt = (float) $row->amount;

            if ($row->type === 'INCOME') {
                $totalIncome += $amt;
                if ($row->is_app_payment) {
                    $appPaymentsTotal += $amt;
                }
                $incomeByCategory[$row->category] = ($incomeByCategory[$row->category] ?? 0.0) + $amt;
            } elseif ($row->type === 'EXPENSE') {
                $totalExpenses += $amt;
                $expenseByCategory[$row->category] = ($expenseByCategory[$row->category] ?? 0.0) + $amt;
            }

            $prevCash = $cashRunning;
            $prevBank = $bankRunning;
            [$cashRunning, $bankRunning] = $this->applyToBooks($row, $cashRunning, $bankRunning);

            if ($cashRunning !== $prevCash) {
                $delta = $cashRunning - $prevCash;
                if ($delta > 0) $cashReceipts += $delta;
                else $cashPayments += abs($delta);

                $cashBook[] = [
                    'transaction' => $row,
                    'credit'      => $delta > 0 ? $delta : 0.0,
                    'debit'       => $delta < 0 ? abs($delta) : 0.0,
                    'balance'     => $cashRunning,
                ];
            }

            if ($bankRunning !== $prevBank) {
                $delta = $bankRunning - $prevBank;
                if ($delta > 0) $bankDeposits += $delta;
                else $bankWithdrawals += abs($delta);

                $bankBook[] = [
                    'transaction' => $row,
                    'credit'      => $delta > 0 ? $delta : 0.0,
                    'debit'       => $delta < 0 ? abs($delta) : 0.0,
                    'balance'     => $bankRunning,
                ];
            }
        }

        arsort($incomeByCategory);
        arsort($expenseByCategory);

        return [
            'unit_id'             => $unitId,
            'from_date'           => $fromDate,
            'to_date'             => $toDate,
            'total_income'        => round($totalIncome, 2),
            'total_expenses'      => round($totalExpenses, 2),
            'net_pnl'             => round($totalIncome - $totalExpenses, 2),
            'app_payments_total'  => round($appPaymentsTotal, 2),
            'opening_cash'        => round($openingCash, 2),
            'closing_cash'        => round($cashRunning, 2),
            'cash_receipts'       => round($cashReceipts, 2),
            'cash_payments'       => round($cashPayments, 2),
            'opening_bank'        => round($openingBank, 2),
            'closing_bank'        => round($bankRunning, 2),
            'bank_deposits'       => round($bankDeposits, 2),
            'bank_withdrawals'    => round($bankWithdrawals, 2),
            'income_by_category'  => $incomeByCategory,
            'expense_by_category' => $expenseByCategory,
            'transactions'        => $transactions->sortByDesc('transaction_date')->values(),
            'cash_book'           => array_reverse($cashBook),
            'bank_book'           => array_reverse($bankBook),
        ];
    }

    public function getUnitSummaries(?string $search = null, ?int $perPage = null)
    {
        $agg = BalanceSheetTransaction::selectRaw("
                unit_id,
                SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END) as total_expenses,
                COUNT(*) as entries_count
            ")
            ->whereNotNull('unit_id')
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        $query = Unit::with('district')
            ->when($search, function ($q) use ($search) {
                $term = '%' . trim($search) . '%';
                $q->where('name', 'like', $term)
                  ->orWhereHas('district', fn ($dq) => $dq->where('name', 'like', $term));
            })
            ->orderBy('name');

        $mapRow = function ($unit) use ($agg) {
            $row = $agg->get($unit->id);
            $income = (float) ($row->total_income ?? 0);
            $expenses = (float) ($row->total_expenses ?? 0);

            return [
                'unit'           => $unit,
                'total_income'   => round($income, 2),
                'total_expenses' => round($expenses, 2),
                'profit_loss'    => round($income - $expenses, 2),
                'entries_count'  => (int) ($row->entries_count ?? 0),
            ];
        };

        if ($perPage !== null) {
            return $query->paginate($perPage)->withQueryString()->through($mapRow);
        }

        return $query->get()->map($mapRow);
    }

    private function applyToBooks(BalanceSheetTransaction $row, float $cash, float $bank): array
    {
        $amt = (float) $row->amount;

        if ($row->type === 'INCOME') {
            if (strtoupper((string) $row->book_type) === 'CASH') {
                $cash += $amt;
            } else {
                $bank += $amt;
            }
        } elseif ($row->type === 'EXPENSE') {
            if (strtoupper((string) $row->book_type) === 'CASH') {
                $cash -= $amt;
            } else {
                $bank -= $amt;
            }
        } elseif ($row->type === 'TRANSFER') {
            if ($row->transfer_direction === 'CASH_TO_BANK') {
                $cash -= $amt;
                $bank += $amt;
            } elseif ($row->transfer_direction === 'BANK_TO_CASH') {
                $bank -= $amt;
                $cash += $amt;
            }
        }

        return [$cash, $bank];
    }

    private function inferBookType(?string $method): string
    {
        $m = strtoupper(trim((string) $method));
        return str_contains($m, 'CASH') ? 'CASH' : 'BANK';
    }
}
