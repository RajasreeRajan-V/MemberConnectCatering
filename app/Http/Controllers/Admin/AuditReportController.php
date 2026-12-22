<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\AuditReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AuditReportController extends Controller
{
    public function __construct(private readonly AuditReportService $service)
    {
    }

    public function index(Request $request)
    {
        $unitId   = $request->filled('unit_id') ? (int) $request->unit_id : null;
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;

        $scopeUnit = $unitId ? Unit::with('district')->findOrFail($unitId) : null;
        $audit     = $this->service->generate($unitId, $fromDate, $toDate);
        $units     = Unit::orderBy('name')->get(['id', 'name']);

        return view('admin.audit-report.index', compact('audit', 'scopeUnit', 'units'));
    }

    public function unit(Request $request, Unit $unit)
    {
        $unit->load('district');
        $fromDate  = $request->filled('from_date') ? $request->from_date : null;
        $toDate    = $request->filled('to_date') ? $request->to_date : null;
        $scopeUnit = $unit;
        $audit     = $this->service->generate($unit->id, $fromDate, $toDate);
        $units     = Unit::orderBy('name')->get(['id', 'name']);

        return view('admin.audit-report.index', compact('audit', 'scopeUnit', 'units'));
    }

    public function exportCsv(Request $request)
    {
        $unitId   = $request->filled('unit_id') ? (int) $request->unit_id : null;
        $fromDate = $request->filled('from_date') ? $request->from_date : null;
        $toDate   = $request->filled('to_date') ? $request->to_date : null;

        $scopeUnit = $unitId ? Unit::find($unitId) : null;
        $audit     = $this->service->generate($unitId, $fromDate, $toDate);
        $slug      = $scopeUnit ? str_replace(' ', '_', strtolower($scopeUnit->name)) : 'overall';
        $filename  = "audit_report_{$slug}_" . now()->format('Y_m_d') . '.csv';

        return response()->stream(function () use ($audit) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Check #', 'Audit Check', 'Status', 'Detail', 'Note']);
            foreach ($audit['checks'] as $chk) {
                fputcsv($out, [$chk['no'], $chk['name'], $chk['status'], $chk['detail'], $chk['note']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Schedule A (Income Category)', 'Amount']);
            foreach ($audit['statement']['income_by_category'] as $cat => $amt) {
                fputcsv($out, [$cat, number_format($amt, 2, '.', '')]);
            }
            fputcsv($out, ['Total Income', number_format($audit['statement']['total_income'], 2, '.', '')]);
            fputcsv($out, []);
            fputcsv($out, ['Schedule B (Expense Category)', 'Amount']);
            foreach ($audit['statement']['expense_by_category'] as $cat => $amt) {
                fputcsv($out, [$cat, number_format($amt, 2, '.', '')]);
            }
            fputcsv($out, ['Total Expenses', number_format($audit['statement']['total_expenses'], 2, '.', '')]);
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
        $audit     = $this->service->generate($unitId, $fromDate, $toDate);
        $slug      = $scopeUnit ? str_replace(' ', '_', strtolower($scopeUnit->name)) : 'overall';

        $pdf = Pdf::loadView('admin.audit-report.pdf', compact('audit', 'scopeUnit'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("audit_report_{$slug}_" . now()->format('Y_m_d') . '.pdf');
    }
}
