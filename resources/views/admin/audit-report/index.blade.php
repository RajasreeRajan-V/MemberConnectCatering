@extends('layouts.admin')
@section('title', $scopeUnit ? ($scopeUnit->name . ' - Audit Report') : 'Audit Report')
@section('page_title', $scopeUnit ? ('Audit Report: ' . $scopeUnit->name) : 'Financial Audit Report')

@section('content')

@php
  $st = $audit['statement'];
  $isLoss = $st['net_pnl'] < 0;
  $exportParams = array_filter([
      'unit_id'   => $scopeUnit?->id,
      'from_date' => $st['from_date'],
      'to_date'   => $st['to_date'],
  ]);
@endphp

{{-- FILTER & EXPORT HEADER --}}
<div class="card" style="margin-bottom:18px;">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-clipboard-check"></i>
      {{ $scopeUnit ? ($scopeUnit->name . ' (' . ($scopeUnit->district?->name ?? '') . ')') : 'Overall Consolidated Audit' }}
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="{{ route('admin.audit-report.export-csv', $exportParams) }}" class="btn bo bsm"><i class="fas fa-file-csv"></i> Export CSV</a>
      <a href="{{ route('admin.audit-report.export-pdf', $exportParams) }}" class="btn bp bsm"><i class="fas fa-file-pdf"></i> Export Audit PDF</a>
      <a href="{{ $scopeUnit ? route('admin.balance-sheet.unit', $scopeUnit->id) : route('admin.balance-sheet') }}" class="btn bo bsm"><i class="fas fa-balance-scale"></i> Balance Sheet</a>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.audit-report') }}" style="padding:14px 18px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
    <div class="fg" style="margin:0;min-width:180px;flex:1;">
      <label>Unit (Meghala)</label>
      <select name="unit_id">
        <option value="">Overall Consolidated</option>
        @foreach($units as $u)
          <option value="{{ $u->id }}" {{ ($scopeUnit && $scopeUnit->id === $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="fg" style="margin:0;min-width:150px;">
      <label>From Date</label>
      <input type="date" name="from_date" value="{{ $st['from_date'] }}">
    </div>
    <div class="fg" style="margin:0;min-width:150px;">
      <label>To Date</label>
      <input type="date" name="to_date" value="{{ $st['to_date'] }}">
    </div>
    <button type="submit" class="btn bp bsm"><i class="fas fa-filter"></i> Apply</button>
    <a href="{{ route('admin.audit-report') }}" class="btn bo bsm">Clear</a>
  </form>
</div>

{{-- AUDIT KPIs --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:20px;">
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Checks Passed</div>
    <div style="font-size:22px;font-weight:700;color:#059669;margin-top:4px;">{{ $audit['pass_count'] }} / 7</div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Warnings / Failures</div>
    <div style="font-size:22px;font-weight:700;color:{{ $audit['fail_count'] > 0 ? '#dc2626' : ($audit['warning_count'] > 0 ? '#d97706' : '#059669') }};margin-top:4px;">
      {{ $audit['warning_count'] }} Warn &bull; {{ $audit['fail_count'] }} Fail
    </div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Audited Income</div>
    <div style="font-size:20px;font-weight:700;color:#059669;margin-top:4px;">₹{{ number_format($st['total_income'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Audited Expense</div>
    <div style="font-size:20px;font-weight:700;color:#dc2626;margin-top:4px;">₹{{ number_format($st['total_expenses'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;{{ $isLoss ? 'border:2px solid #dc2626;background:rgba(239,68,68,.08);' : '' }}">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Closing Cash + Bank</div>
    <div style="font-size:20px;font-weight:700;color:#2563eb;margin-top:4px;">₹{{ number_format($audit['closing_total'], 2) }}</div>
  </div>
</div>

{{-- 7 AUTOMATED AUDIT & COMPLIANCE CHECKS --}}
<div class="card" style="margin-bottom:20px;">
  <div class="ch"><div class="ct"><i class="fas fa-shield-alt"></i> Automated Audit &amp; Compliance Checks</div></div>
  <div class="tw">
    <table>
      <thead>
        <tr><th>#</th><th>Audit Check</th><th>Verification</th><th>Status</th><th>Remarks</th></tr>
      </thead>
      <tbody>
        @foreach($audit['checks'] as $chk)
          @php
            $chkStyle = match($chk['status']) {
                'PASS'    => 'background:rgba(16,185,129,.12);color:#059669;',
                'WARNING' => 'background:rgba(245,158,11,.15);color:#d97706;',
                default   => 'background:#dc2626;color:#fff;',
            };
          @endphp
          <tr>
            <td style="color:var(--text-dim)">{{ $chk['no'] }}</td>
            <td>
              <div style="font-weight:600;">{{ $chk['name'] }}</div>
              <div style="font-size:11px;color:var(--text-dim);">{{ $chk['formula'] }}</div>
            </td>
            <td style="font-size:12px;">{{ $chk['detail'] }}</td>
            <td><span class="badge" style="{{ $chkStyle }}">{{ $chk['status'] }}</span></td>
            <td style="font-size:12px;color:var(--text-dim);">{{ $chk['note'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

{{-- CASH & BANK RECONCILIATION + SOURCE TRAIL --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:20px;">
  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct"><i class="fas fa-university"></i> Cash &amp; Bank Reconciliation Statement</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Particulars</th><th style="text-align:right;">Cash Book</th><th style="text-align:right;">Bank Book</th></tr></thead>
        <tbody>
          <tr><td>Opening Balance</td><td style="text-align:right;">₹{{ number_format($st['opening_cash'], 2) }}</td><td style="text-align:right;">₹{{ number_format($st['opening_bank'], 2) }}</td></tr>
          <tr><td>Receipts / Deposits (+)</td><td style="text-align:right;color:#059669;">₹{{ number_format($st['cash_receipts'], 2) }}</td><td style="text-align:right;color:#059669;">₹{{ number_format($st['bank_deposits'], 2) }}</td></tr>
          <tr><td>Payments / Withdrawals (−)</td><td style="text-align:right;color:#dc2626;">₹{{ number_format($st['cash_payments'], 2) }}</td><td style="text-align:right;color:#dc2626;">₹{{ number_format($st['bank_withdrawals'], 2) }}</td></tr>
          <tr style="font-weight:700;border-top:2px solid var(--border);">
            <td>Closing Balance</td>
            <td style="text-align:right;">₹{{ number_format($st['closing_cash'], 2) }}</td>
            <td style="text-align:right;">₹{{ number_format($st['closing_bank'], 2) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct"><i class="fas fa-route"></i> Audit Trail by Source</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Source</th><th style="text-align:right;">Entries</th><th style="text-align:right;">Total Volume</th></tr></thead>
        <tbody>
          @foreach($audit['source_trail'] as $src)
            <tr>
              <td style="font-weight:600;">{{ $src['source'] }}</td>
              <td style="text-align:right;"><span class="badge">{{ $src['count'] }}</span></td>
              <td style="text-align:right;font-weight:600;">₹{{ number_format($src['amount'], 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- SCHEDULE A (INCOME) & SCHEDULE B (EXPENSE) --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-bottom:20px;">
  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct">Schedule A — Income Breakdown</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Category</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          @forelse($st['income_by_category'] as $cat => $amt)
            <tr><td>{{ $cat }}</td><td style="text-align:right;color:#059669;font-weight:600;">₹{{ number_format($amt, 2) }}</td></tr>
          @empty
            <tr><td colspan="2" style="text-align:center;color:var(--text-dim);padding:20px;">No income records</td></tr>
          @endforelse
          <tr style="font-weight:700;border-top:2px solid var(--border);"><td>Total Schedule A</td><td style="text-align:right;color:#059669;">₹{{ number_format($st['total_income'], 2) }}</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct">Schedule B — Expense Breakdown</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Category</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          @forelse($st['expense_by_category'] as $cat => $amt)
            <tr><td>{{ $cat }}</td><td style="text-align:right;color:#dc2626;font-weight:600;">₹{{ number_format($amt, 2) }}</td></tr>
          @empty
            <tr><td colspan="2" style="text-align:center;color:var(--text-dim);padding:20px;">No expense records</td></tr>
          @endforelse
          <tr style="font-weight:700;border-top:2px solid var(--border);"><td>Total Schedule B</td><td style="text-align:right;color:#dc2626;">₹{{ number_format($st['total_expenses'], 2) }}</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- UNIT-WISE AUDIT SUMMARY (CONSOLIDATED ONLY) --}}
@if(!$scopeUnit && $audit['unit_summaries']->isNotEmpty())
<div class="card">
  <div class="ch"><div class="ct"><i class="fas fa-building"></i> Unit-wise Audit Summary</div></div>
  <div class="tw">
    <table>
      <thead>
        <tr><th>#</th><th>Unit (Meghala)</th><th>District</th><th>Income</th><th>Expenses</th><th>Net P&amp;L</th><th>Entries</th><th>Audit</th></tr>
      </thead>
      <tbody>
        @foreach($audit['unit_summaries'] as $uRow)
          @php $uLoss = $uRow['profit_loss'] < 0; @endphp
          <tr style="{{ $uLoss ? 'background:rgba(239,68,68,.08);border-left:4px solid #dc2626;' : '' }}">
            <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
            <td style="font-weight:600;">{{ $uRow['unit']->name }} @if($uLoss)<span class="badge" style="background:#dc2626;color:#fff;margin-left:4px;">LOSS</span>@endif</td>
            <td style="color:var(--text-dim)">{{ $uRow['unit']->district?->name ?? '—' }}</td>
            <td style="color:#059669;">₹{{ number_format($uRow['total_income'], 2) }}</td>
            <td style="color:#dc2626;">₹{{ number_format($uRow['total_expenses'], 2) }}</td>
            <td style="font-weight:700;color:{{ $uLoss ? '#dc2626' : '#059669' }};">{{ $uLoss ? '-' : '' }}₹{{ number_format(abs($uRow['profit_loss']), 2) }}</td>
            <td><span class="badge">{{ $uRow['entries_count'] }}</span></td>
            <td><a href="{{ route('admin.audit-report.unit', $uRow['unit']->id) }}" class="btn bo bsm">View Unit Audit</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@endsection
