<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceSheetTransaction;
use App\Models\Unit;
use App\Services\BalanceSheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class BalanceSheetController extends Controller
{
    public function __construct(private readonly BalanceSheetService $service)
    {
    }

    public function index(Request $request)
    {
        if (!BalanceSheetTransaction::exists()) {
            $this->service->syncFromSources();
        }

        $overall = $this->service->getStatement(null, null, null);
        $unitSummaries = $this->service->getUnitSummaries($request->search, 10);
        $search = $request->search;

        return view('admin.balance-sheet.index', compact('overall', 'unitSummaries', 'search'));
    }

    public function sync()
    {
        $counts = $this->service->syncFromSources();
        $totalSynced = array_sum($counts);

        return back()->with('success', "Synced {$totalSynced} source records (App Transactions: {$counts['payment_transactions']}, Payments: {$counts['payments']}, Schemes: {$counts['scheme_fee_dues']}, Other Fees: {$counts['other_fee_payments']}, Monthly: {$counts['monthly_fee_dues']}, Fundraising: {$counts['fundraising_donations']}, Paid Expenses: {$counts['expenses']}).");
    }

    public function overall(Request $request)
    {
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;
        $statement = $this->service->getStatement(null, $fromDate, $toDate);
        $scopeUnit = null;
        $units = Unit::orderBy('name')->get(['id', 'name']);

        return view('admin.balance-sheet.detail', array_merge(
            compact('statement', 'scopeUnit', 'units'),
            $this->paginateStatementTables($request, $statement)
        ));
    }

    public function unit(Request $request, Unit $unit)
    {
        $unit->load('district');
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;
        $statement = $this->service->getStatement($unit->id, $fromDate, $toDate);
        $scopeUnit = $unit;
        $units = Unit::orderBy('name')->get(['id', 'name']);

        return view('admin.balance-sheet.detail', array_merge(
            compact('statement', 'scopeUnit', 'units'),
            $this->paginateStatementTables($request, $statement)
        ));
    }

    private function paginateStatementTables(Request $request, array $statement): array
    {
        $perPage = 15;
        $activeTab = in_array($request->query('tab'), ['txn', 'cash', 'bank'], true)
            ? $request->query('tab')
            : 'txn';

        $makePaginator = function ($items, string $pageName, string $tabName) use ($request, $perPage) {
            $collection = collect($items)->values();
            $page = max(1, (int) $request->query($pageName, 1));
            $slice = $collection->slice(($page - 1) * $perPage, $perPage)->values();

            $paginator = new LengthAwarePaginator(
                $slice,
                $collection->count(),
                $perPage,
                $page,
                [
                    'path'     => $request->url(),
                    'pageName' => $pageName,
                ]
            );

            return $paginator->appends(array_merge($request->query(), ['tab' => $tabName]));
        };

        return [
            'activeTab'         => $activeTab,
            'transactionsPage'  => $makePaginator($statement['transactions'], 'txn_page', 'txn'),
            'cashBookPage'      => $makePaginator($statement['cash_book'], 'cash_page', 'cash'),
            'bankBookPage'      => $makePaginator($statement['bank_book'], 'bank_page', 'bank'),
        ];
    }

    public function storeManual(Request $request)
    {
        $request->validate([
            'unit_id'            => 'nullable|exists:units,id',
            'transaction_date'   => 'required|date',
            'type'               => 'required|in:INCOME,EXPENSE,TRANSFER',
            'category'           => 'required|string|max:100',
            'description'        => 'nullable|string|max:1000',
            'amount'             => 'required|numeric|min:0.01|max:99999999',
            'book_type'          => 'nullable|in:CASH,BANK',
            'transfer_direction' => 'nullable|in:CASH_TO_BANK,BANK_TO_CASH',
            'payment_method'     => 'nullable|string|max:50',
            'reference_number'   => 'nullable|string|max:120',
            'party_name'         => 'nullable|string|max:150',
        ]);

        $type = $request->type;
        $bookType = $type === 'TRANSFER'
            ? ($request->transfer_direction === 'BANK_TO_CASH' ? 'CASH' : 'BANK')
            : $request->input('book_type', 'CASH');

        BalanceSheetTransaction::create([
            'unit_id'            => $request->filled('unit_id') ? (int) $request->unit_id : null,
            'transaction_date'   => $request->transaction_date,
            'type'               => $type,
            'category'           => $type === 'TRANSFER' ? 'Internal Transfer' : trim($request->category),
            'description'        => $request->description,
            'amount'             => round((float) $request->amount, 2),
            'book_type'          => $bookType,
            'transfer_direction' => $type === 'TRANSFER' ? $request->input('transfer_direction', 'CASH_TO_BANK') : null,
            'payment_method'     => $request->input('payment_method', $bookType),
            'reference_number'   => $request->reference_number,
            'party_name'         => $request->party_name,
            'is_app_payment'     => false,
            'is_manual'          => true,
            'created_by'         => Auth::guard('super_admin')->id() ?? Auth::id(),
        ]);

        return back()->with('success', 'Manual ledger transaction recorded.');
    }

    public function updateManual(Request $request)
    {
        $request->validate([
            'id'                 => 'required|integer|exists:balance_sheet_transactions,id',
            'unit_id'            => 'nullable|exists:units,id',
            'transaction_date'   => 'required|date',
            'type'               => 'required|in:INCOME,EXPENSE,TRANSFER',
            'category'           => 'required|string|max:100',
            'description'        => 'nullable|string|max:1000',
            'amount'             => 'required|numeric|min:0.01|max:99999999',
            'book_type'          => 'nullable|in:CASH,BANK',
            'transfer_direction' => 'nullable|in:CASH_TO_BANK,BANK_TO_CASH',
            'payment_method'     => 'nullable|string|max:50',
            'reference_number'   => 'nullable|string|max:120',
            'party_name'         => 'nullable|string|max:150',
        ]);

        $entry = BalanceSheetTransaction::findOrFail($request->id);
        if (!$entry->is_manual) {
            return back()->with('error', 'Auto-synced system/app transactions are read-only and cannot be edited.');
        }

        $type = $request->type;
        $bookType = $type === 'TRANSFER'
            ? ($request->transfer_direction === 'BANK_TO_CASH' ? 'CASH' : 'BANK')
            : $request->input('book_type', 'CASH');

        $entry->update([
            'unit_id'            => $request->filled('unit_id') ? (int) $request->unit_id : $entry->unit_id,
            'transaction_date'   => $request->transaction_date,
            'type'               => $type,
            'category'           => $type === 'TRANSFER' ? 'Internal Transfer' : trim($request->category),
            'description'        => $request->description,
            'amount'             => round((float) $request->amount, 2),
            'book_type'          => $bookType,
            'transfer_direction' => $type === 'TRANSFER' ? $request->input('transfer_direction', 'CASH_TO_BANK') : null,
            'payment_method'     => $request->input('payment_method', $bookType),
            'reference_number'   => $request->reference_number,
            'party_name'         => $request->party_name,
        ]);

        return back()->with('success', 'Manual transaction updated.');
    }

    public function deleteManual(Request $request)
    {
        $request->validate(['id' => 'required|integer|exists:balance_sheet_transactions,id']);

        $entry = BalanceSheetTransaction::findOrFail($request->id);
        if (!$entry->is_manual) {
            return back()->with('error', 'Auto-synced system/app transactions are read-only and cannot be deleted.');
        }

        $entry->delete();

        return back()->with('success', 'Manual transaction deleted.');
    }

    public function exportCsv(Request $request)
    {
        $unitId   = $request->filled('unit_id') ? (int) $request->unit_id : null;
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;

        $unit      = $unitId ? Unit::find($unitId) : null;
        $statement = $this->service->getStatement($unitId, $fromDate, $toDate);
        $slug      = $unit ? str_replace(' ', '_', strtolower($unit->name)) : 'overall';
        $filename  = "balance_sheet_{$slug}_" . now()->format('Y_m_d') . '.csv';

        return response()->stream(function () use ($statement) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['TXN #', 'Date', 'Type', 'Book', 'Unit', 'Category', 'Party', 'Method', 'Reference', 'Description', 'Amount', 'Source']);
            foreach ($statement['transactions'] as $t) {
                fputcsv($out, [
                    'BS-' . $t->id,
                    $t->transaction_date?->format('Y-m-d'),
                    $t->type,
                    $t->book_type,
                    $t->unit?->name ?? 'Association',
                    $t->category,
                    $t->party_name ?? '—',
                    $t->payment_method ?? '—',
                    $t->reference_number ?? '—',
                    $t->description ?? '',
                    number_format((float) $t->amount, 2, '.', ''),
                    $t->is_manual ? 'Manual' : ($t->is_app_payment ? 'Mobile App' : 'System'),
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportPdf(Request $request)
    {
        $unitId   = $request->filled('unit_id') ? (int) $request->unit_id : null;
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;

        $scopeUnit = $unitId ? Unit::with('district')->find($unitId) : null;
        $statement = $this->service->getStatement($unitId, $fromDate, $toDate);
        $slug      = $scopeUnit ? str_replace(' ', '_', strtolower($scopeUnit->name)) : 'overall';

        $pdf = Pdf::loadView('admin.balance-sheet.pdf', compact('statement', 'scopeUnit'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("balance_sheet_{$slug}_" . now()->format('Y_m_d') . '.pdf');
    }
}
