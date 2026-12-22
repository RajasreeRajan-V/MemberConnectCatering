@extends('layouts.admin')
@section('title', 'Balance Sheet')
@section('page_title', 'Balance Sheet')

@section('content')

{{-- OVERALL CONSOLIDATED SUMMARY CARD --}}
<div class="card" style="margin-bottom:20px;">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-balance-scale"></i> Overall Consolidated Balance Sheet
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <form method="POST" action="{{ route('admin.balance-sheet.sync') }}" style="display:inline;">
        @csrf
        <button type="submit" class="btn bo bsm">
          <i class="fas fa-sync-alt"></i> Sync App Payments
        </button>
      </form>
      <a href="{{ route('admin.balance-sheet.overall') }}" class="btn bp bsm">
        <i class="fas fa-folder-open"></i> Open Overall Balance Sheet
      </a>
    </div>
  </div>

  <div style="padding:18px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">
    <div style="padding:14px;border-radius:10px;border:1px solid var(--border);background:rgba(16,185,129,.06);">
      <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Income</div>
      <div style="font-size:22px;font-weight:700;color:#059669;margin-top:4px;">₹{{ number_format($overall['total_income'], 2) }}</div>
    </div>
    <div style="padding:14px;border-radius:10px;border:1px solid var(--border);background:rgba(239,68,68,.06);">
      <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Expenses</div>
      <div style="font-size:22px;font-weight:700;color:#dc2626;margin-top:4px;">₹{{ number_format($overall['total_expenses'], 2) }}</div>
    </div>
    @php $isOverallLoss = $overall['net_pnl'] < 0; @endphp
    <div style="padding:14px;border-radius:10px;border:1px solid {{ $isOverallLoss ? '#ef4444' : 'var(--border)' }};background:{{ $isOverallLoss ? 'rgba(239,68,68,.12)' : 'rgba(59,130,246,.06)' }};">
      <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">
        Net P&amp;L
        @if($isOverallLoss)
          <span class="badge" style="background:#dc2626;color:#fff;margin-left:6px;">LOSS</span>
        @endif
      </div>
      <div style="font-size:22px;font-weight:700;color:{{ $isOverallLoss ? '#dc2626' : '#2563eb' }};margin-top:4px;">
        {{ $isOverallLoss ? '-' : '' }}₹{{ number_format(abs($overall['net_pnl']), 2) }}
      </div>
    </div>
    <div style="padding:14px;border-radius:10px;border:1px solid var(--border);background:rgba(139,92,246,.06);">
      <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Cash + Bank Balance</div>
      <div style="font-size:22px;font-weight:700;color:#7c3aed;margin-top:4px;">₹{{ number_format($overall['closing_cash'] + $overall['closing_bank'], 2) }}</div>
      <div style="font-size:11px;color:var(--text-dim);margin-top:2px;">Cash: ₹{{ number_format($overall['closing_cash'], 2) }} &bull; Bank: ₹{{ number_format($overall['closing_bank'], 2) }}</div>
    </div>
  </div>
</div>

{{-- UNIT-WISE BALANCE SHEETS --}}
<div class="card">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-building"></i> Unit-wise (Meghala) Balance Sheets ({{ $unitSummaries->total() }})
    </div>
    <form method="GET" action="{{ route('admin.balance-sheet') }}" style="display:flex;gap:8px;align-items:center;">
      <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search unit or district..." style="padding:5px 12px;font-size:12px;border-radius:8px;border:1px solid var(--border);">
      <button type="submit" class="btn bp bsm"><i class="fas fa-search"></i> Search</button>
      @if(!empty($search))
        <a href="{{ route('admin.balance-sheet') }}" class="btn bo bsm">Clear</a>
      @endif
    </form>
  </div>

  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Unit (Meghala)</th>
          <th>District</th>
          <th>Total Income</th>
          <th>Total Expenses</th>
          <th>Profit / Loss</th>
          <th>Entries</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($unitSummaries as $row)
          @php
            $u = $row['unit'];
            $isLoss = $row['profit_loss'] < 0;
          @endphp
          <tr style="{{ $isLoss ? 'background:rgba(239,68,68,.08);border-left:4px solid #dc2626;' : '' }}">
            <td style="color:var(--text-dim)">{{ $unitSummaries->firstItem() + $loop->index }}</td>
            <td style="font-weight:600;">
              {{ $u->name }}
              @if($isLoss)
                <span class="badge" style="background:#dc2626;color:#fff;margin-left:6px;font-size:10px;">LOSS</span>
              @endif
            </td>
            <td style="color:var(--text-dim)">{{ $u->district?->name ?? '—' }}</td>
            <td style="color:#059669;font-weight:600;">₹{{ number_format($row['total_income'], 2) }}</td>
            <td style="color:#dc2626;font-weight:600;">₹{{ number_format($row['total_expenses'], 2) }}</td>
            <td style="font-weight:700;color:{{ $isLoss ? '#dc2626' : '#059669' }};">
              {{ $isLoss ? '-' : '' }}₹{{ number_format(abs($row['profit_loss']), 2) }}
            </td>
            <td><span class="badge">{{ $row['entries_count'] }}</span></td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="{{ route('admin.balance-sheet.unit', $u->id) }}" class="btn bp bsm">
                  <i class="fas fa-balance-scale"></i> Balance Sheet
                </a>
                <a href="{{ route('admin.audit-report.unit', $u->id) }}" class="btn bo bsm">
                  <i class="fas fa-clipboard-check"></i> Audit Report
                </a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" style="text-align:center;color:var(--text-dim);padding:36px;">No units found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($unitSummaries->hasPages())
    <div style="padding:12px 16px;border-top:1px solid var(--border);">
      {{ $unitSummaries->links('pagination.custom') }}
    </div>
  @endif
</div>

@endsection
