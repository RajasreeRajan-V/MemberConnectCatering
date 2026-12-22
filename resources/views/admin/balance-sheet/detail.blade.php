@extends('layouts.admin')
@section('title', $scopeUnit ? ($scopeUnit->name . ' - Balance Sheet') : 'Overall Balance Sheet')
@section('page_title', $scopeUnit ? ('Balance Sheet: ' . $scopeUnit->name) : 'Overall Consolidated Balance Sheet')

@section('content')

@php
  $isLoss = $statement['net_pnl'] < 0;
  $baseUrl = $scopeUnit ? route('admin.balance-sheet.unit', $scopeUnit->id) : route('admin.balance-sheet.overall');
  $exportParams = array_filter([
      'unit_id'   => $scopeUnit?->id,
      'from_date' => $statement['from_date'],
      'to_date'   => $statement['to_date'],
  ]);
@endphp

{{-- TOP BAR: FILTERS + EXPORTS + ADD ENTRY --}}
<div class="card" style="margin-bottom:18px;">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-balance-scale"></i>
      {{ $scopeUnit ? ($scopeUnit->name . ' (' . ($scopeUnit->district?->name ?? '') . ')') : 'Overall Consolidated' }}
      <span class="badge" style="margin-left:8px;">
        {{ $statement['from_date'] || $statement['to_date'] ? (($statement['from_date'] ?? 'Start') . ' → ' . ($statement['to_date'] ?? 'Today')) : 'All Time' }}
      </span>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="{{ route('admin.balance-sheet') }}" class="btn bo bsm"><i class="fas fa-arrow-left"></i> Back</a>
      <button type="button" class="btn bp bsm" onclick="om('addManualTxnM')"><i class="fas fa-plus"></i> Direct Entry</button>
      <a href="{{ route('admin.balance-sheet.export-csv', $exportParams) }}" class="btn bo bsm"><i class="fas fa-file-csv"></i> Export CSV</a>
      <a href="{{ route('admin.balance-sheet.export-pdf', $exportParams) }}" class="btn bo bsm"><i class="fas fa-file-pdf"></i> Export PDF</a>
      <a href="{{ $scopeUnit ? route('admin.audit-report.unit', $scopeUnit->id) : route('admin.audit-report') }}" class="btn bo bsm"><i class="fas fa-clipboard-check"></i> Audit Report</a>
    </div>
  </div>

  <form method="GET" action="{{ $baseUrl }}" style="padding:14px 18px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
    <div class="fg" style="margin:0;min-width:150px;">
      <label>From Date</label>
      <input type="date" name="from_date" value="{{ $statement['from_date'] }}">
    </div>
    <div class="fg" style="margin:0;min-width:150px;">
      <label>To Date</label>
      <input type="date" name="to_date" value="{{ $statement['to_date'] }}">
    </div>
    <button type="submit" class="btn bp bsm"><i class="fas fa-filter"></i> Apply Range</button>
    <a href="{{ $baseUrl }}" class="btn bo bsm">Clear (All Time)</a>
  </form>
</div>

{{-- KPI CARDS --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:14px;margin-bottom:20px;">
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Income</div>
    <div style="font-size:21px;font-weight:700;color:#059669;margin-top:4px;">₹{{ number_format($statement['total_income'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Total Expenses</div>
    <div style="font-size:21px;font-weight:700;color:#dc2626;margin-top:4px;">₹{{ number_format($statement['total_expenses'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;{{ $isLoss ? 'border:2px solid #dc2626;background:rgba(239,68,68,.1);' : '' }}">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">
      Net Profit / Loss
      @if($isLoss)<span class="badge" style="background:#dc2626;color:#fff;margin-left:4px;">NET LOSS</span>@endif
    </div>
    <div style="font-size:21px;font-weight:700;color:{{ $isLoss ? '#dc2626' : '#2563eb' }};margin-top:4px;">
      {{ $isLoss ? '-' : '' }}₹{{ number_format(abs($statement['net_pnl']), 2) }}
    </div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">App Payments</div>
    <div style="font-size:21px;font-weight:700;color:#7c3aed;margin-top:4px;">₹{{ number_format($statement['app_payments_total'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Cash Book</div>
    <div style="font-size:18px;font-weight:700;margin-top:4px;">₹{{ number_format($statement['closing_cash'], 2) }}</div>
    <div style="font-size:11px;color:var(--text-dim);">Opening: ₹{{ number_format($statement['opening_cash'], 2) }}</div>
  </div>
  <div class="card" style="padding:14px;margin:0;">
    <div style="font-size:11px;color:var(--text-dim);text-transform:uppercase;font-weight:700;">Bank Book</div>
    <div style="font-size:18px;font-weight:700;margin-top:4px;">₹{{ number_format($statement['closing_bank'], 2) }}</div>
    <div style="font-size:11px;color:var(--text-dim);">Opening: ₹{{ number_format($statement['opening_bank'], 2) }}</div>
  </div>
</div>

{{-- SIDE-BY-SIDE INCOME & EXPENSE BREAKDOWN --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-bottom:20px;">
  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct"><i class="fas fa-arrow-down" style="color:#059669;"></i> Income Details Breakdown</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Category</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          @forelse($statement['income_by_category'] as $cat => $amt)
            <tr>
              <td>{{ $cat }}</td>
              <td style="text-align:right;font-weight:600;color:#059669;">₹{{ number_format($amt, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="2" style="text-align:center;color:var(--text-dim);padding:20px;">No income entries</td></tr>
          @endforelse
          <tr style="font-weight:700;border-top:2px solid var(--border);">
            <td>Total Income</td>
            <td style="text-align:right;color:#059669;">₹{{ number_format($statement['total_income'], 2) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="margin:0;">
    <div class="ch"><div class="ct"><i class="fas fa-arrow-up" style="color:#dc2626;"></i> Expense Breakdown &amp; P&amp;L</div></div>
    <div class="tw">
      <table>
        <thead><tr><th>Category</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          @forelse($statement['expense_by_category'] as $cat => $amt)
            <tr>
              <td>{{ $cat }}</td>
              <td style="text-align:right;font-weight:600;color:#dc2626;">₹{{ number_format($amt, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="2" style="text-align:center;color:var(--text-dim);padding:20px;">No expense entries</td></tr>
          @endforelse
          <tr style="font-weight:700;border-top:2px solid var(--border);">
            <td>Total Expenses</td>
            <td style="text-align:right;color:#dc2626;">₹{{ number_format($statement['total_expenses'], 2) }}</td>
          </tr>
          <tr style="font-weight:700;background:{{ $isLoss ? 'rgba(239,68,68,.1)' : 'rgba(16,185,129,.08)' }};">
            <td>Net {{ $isLoss ? 'Loss' : 'Surplus' }}</td>
            <td style="text-align:right;color:{{ $isLoss ? '#dc2626' : '#059669' }};">
              {{ $isLoss ? '-' : '' }}₹{{ number_format(abs($statement['net_pnl']), 2) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- LEDGER TABS: TRANSACTIONS / CASH BOOK / BANK BOOK --}}
<div class="card">
  <div class="ch">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" class="btn {{ $activeTab === 'txn' ? 'bp' : 'bo' }} bsm" id="tabBtnTxn" onclick="switchBsTab('txn')">Transaction History ({{ $transactionsPage->total() }})</button>
      <button type="button" class="btn {{ $activeTab === 'cash' ? 'bp' : 'bo' }} bsm" id="tabBtnCash" onclick="switchBsTab('cash')">Cash Book ({{ $cashBookPage->total() }})</button>
      <button type="button" class="btn {{ $activeTab === 'bank' ? 'bp' : 'bo' }} bsm" id="tabBtnBank" onclick="switchBsTab('bank')">Bank Book ({{ $bankBookPage->total() }})</button>
    </div>
  </div>

  {{-- TRANSACTION HISTORY --}}
  <div id="bsTabTxn" style="{{ $activeTab === 'txn' ? '' : 'display:none;' }}">
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th>TXN #</th>
            <th>Date</th>
            <th>Type</th>
            <th>Category</th>
            <th>Method</th>
            <th>Reference</th>
            <th>Description</th>
            <th>Amount</th>
          </tr>
        </thead>
        <tbody>
          @forelse($transactionsPage as $t)
          @php
            $badgeStyle = match($t->type) {
                'INCOME'  => 'background:rgba(16,185,129,.12);color:#059669;',
                'EXPENSE' => 'background:rgba(239,68,68,.12);color:#dc2626;',
                default   => 'background:rgba(59,130,246,.12);color:#2563eb;',
            };
          @endphp
          <tr>
            <td style="font-size:12px;color:var(--text-dim);">BS-{{ $t->id }}</td>
            <td style="font-size:12px;">{{ $t->transaction_date?->format('d M Y') }}</td>
            <td><span class="badge" style="{{ $badgeStyle }}">{{ $t->type }}</span></td>
            <td>{{ $t->category }}</td>
            <td style="font-size:12px;">{{ $t->payment_method ?? $t->book_type }}</td>
            <td style="font-size:12px;color:var(--text-dim);">{{ $t->reference_number ?? '—' }}</td>
            <td style="font-size:12px;max-width:240px;">{{ $t->description }}</td>
            <td style="font-weight:600;">₹{{ number_format((float) $t->amount, 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="8" style="text-align:center;color:var(--text-dim);padding:30px;">No transactions in this range.</td></tr>
        @endforelse
      </tbody>
    </table>
    </div>
    @if($transactionsPage->hasPages())
      <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $transactionsPage->links('pagination.custom') }}</div>
    @endif
  </div>

  {{-- CASH BOOK --}}
  <div id="bsTabCash" style="{{ $activeTab === 'cash' ? '' : 'display:none;' }}">
    <div class="tw">
    <table>
      <thead>
        <tr><th>Date</th><th>TXN #</th><th>Category / Description</th><th>Receipt (+)</th><th>Payment (-)</th><th>Running Balance</th></tr>
      </thead>
      <tbody>
        @forelse($cashBookPage as $row)
          <tr>
            <td style="font-size:12px;">{{ $row['transaction']->transaction_date?->format('d M Y') }}</td>
            <td style="font-size:12px;">BS-{{ $row['transaction']->id }}</td>
            <td>{{ $row['transaction']->category }} — {{ $row['transaction']->description }}</td>
            <td style="color:#059669;">{{ $row['credit'] > 0 ? '₹' . number_format($row['credit'], 2) : '—' }}</td>
            <td style="color:#dc2626;">{{ $row['debit'] > 0 ? '₹' . number_format($row['debit'], 2) : '—' }}</td>
            <td style="font-weight:700;">₹{{ number_format($row['balance'], 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:30px;">No Cash Book entries.</td></tr>
        @endforelse
      </tbody>
    </table>
    </div>
    @if($cashBookPage->hasPages())
      <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $cashBookPage->links('pagination.custom') }}</div>
    @endif
  </div>

  {{-- BANK BOOK --}}
  <div id="bsTabBank" style="{{ $activeTab === 'bank' ? '' : 'display:none;' }}">
    <div class="tw">
    <table>
      <thead>
        <tr><th>Date</th><th>TXN #</th><th>Category / Description</th><th>Deposit (+)</th><th>Withdrawal (-)</th><th>Running Balance</th></tr>
      </thead>
      <tbody>
        @forelse($bankBookPage as $row)
          <tr>
            <td style="font-size:12px;">{{ $row['transaction']->transaction_date?->format('d M Y') }}</td>
            <td style="font-size:12px;">BS-{{ $row['transaction']->id }}</td>
            <td>{{ $row['transaction']->category }} — {{ $row['transaction']->description }}</td>
            <td style="color:#059669;">{{ $row['credit'] > 0 ? '₹' . number_format($row['credit'], 2) : '—' }}</td>
            <td style="color:#dc2626;">{{ $row['debit'] > 0 ? '₹' . number_format($row['debit'], 2) : '—' }}</td>
            <td style="font-weight:700;">₹{{ number_format($row['balance'], 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:30px;">No Bank Book entries.</td></tr>
        @endforelse
      </tbody>
    </table>
    </div>
    @if($bankBookPage->hasPages())
      <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $bankBookPage->links('pagination.custom') }}</div>
    @endif
  </div>
</div>

{{-- ADD MANUAL TRANSACTION MODAL --}}
<div class="mo" id="addManualTxnM">
  <div class="md" style="width:580px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Direct Transaction Entry</span>
      <div class="mc3" onclick="cm('addManualTxnM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('admin.balance-sheet.manual.store') }}">
      @csrf
      <div class="fgrid c1">
        <div class="fg">
          <label>Unit (Meghala)</label>
          <select name="unit_id">
            <option value="">Central Association (No Unit)</option>
            @foreach($units as $u)
              <option value="{{ $u->id }}" {{ ($scopeUnit && $scopeUnit->id === $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Transaction Date <span style="color:#f87171">*</span></label>
          <input type="date" name="transaction_date" value="{{ now()->toDateString() }}" required>
        </div>
        <div class="fg">
          <label>Type <span style="color:#f87171">*</span></label>
          <select name="type" id="mType" onchange="syncTransferFields('m')" required>
            <option value="INCOME">Income</option>
            <option value="EXPENSE">Expense</option>
            <option value="TRANSFER">Cash ↔ Bank Transfer</option>
          </select>
        </div>
        <div class="fg" id="mBookWrap">
          <label>Book</label>
          <select name="book_type">
            <option value="CASH">Cash Book</option>
            <option value="BANK">Bank Book</option>
          </select>
        </div>
        <div class="fg" id="mTransferWrap" style="display:none;">
          <label>Transfer Direction</label>
          <select name="transfer_direction">
            <option value="CASH_TO_BANK">Cash → Bank (Deposit)</option>
            <option value="BANK_TO_CASH">Bank → Cash (Withdrawal)</option>
          </select>
        </div>
        <div class="fg">
          <label>Category <span style="color:#f87171">*</span></label>
          <input type="text" name="category" required placeholder="e.g. Office Expenses, Hall Rent, Donation">
        </div>
        <div class="fg">
          <label>Amount (₹) <span style="color:#f87171">*</span></label>
          <input type="number" name="amount" step="0.01" min="0.01" required>
        </div>
        <div class="fg">
          <label>Payment Method</label>
          <input type="text" name="payment_method" placeholder="Cash / UPI / Bank Transfer">
        </div>
        <div class="fg">
          <label>Reference / Voucher No.</label>
          <input type="text" name="reference_number" placeholder="Voucher / Receipt / UTR">
        </div>
        <div class="fg">
          <label>Party Name</label>
          <input type="text" name="party_name" placeholder="Paid to / Received from">
        </div>
        <div class="fg">
          <label>Description</label>
          <textarea name="description" rows="2"></textarea>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('addManualTxnM')">Cancel</button>
        <button type="submit" class="btn bp">Save Entry</button>
      </div>
    </form>
  </div>
</div>

{{-- EDIT MANUAL TRANSACTION MODAL --}}
<div class="mo" id="editManualTxnM">
  <div class="md" style="width:580px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Edit Manual Transaction</span>
      <div class="mc3" onclick="cm('editManualTxnM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('admin.balance-sheet.manual.update') }}">
      @csrf
      <input type="hidden" name="id" id="emId">
      <div class="fgrid c1">
        <div class="fg">
          <label>Unit (Meghala)</label>
          <select name="unit_id" id="emUnitId">
            <option value="">Central Association (No Unit)</option>
            @foreach($units as $u)
              <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Transaction Date <span style="color:#f87171">*</span></label>
          <input type="date" name="transaction_date" id="emDate" required>
        </div>
        <div class="fg">
          <label>Type <span style="color:#f87171">*</span></label>
          <select name="type" id="emType" onchange="syncTransferFields('em')" required>
            <option value="INCOME">Income</option>
            <option value="EXPENSE">Expense</option>
            <option value="TRANSFER">Cash ↔ Bank Transfer</option>
          </select>
        </div>
        <div class="fg" id="emBookWrap">
          <label>Book</label>
          <select name="book_type" id="emBookType">
            <option value="CASH">Cash Book</option>
            <option value="BANK">Bank Book</option>
          </select>
        </div>
        <div class="fg" id="emTransferWrap" style="display:none;">
          <label>Transfer Direction</label>
          <select name="transfer_direction" id="emTransferDir">
            <option value="CASH_TO_BANK">Cash → Bank (Deposit)</option>
            <option value="BANK_TO_CASH">Bank → Cash (Withdrawal)</option>
          </select>
        </div>
        <div class="fg">
          <label>Category <span style="color:#f87171">*</span></label>
          <input type="text" name="category" id="emCategory" required>
        </div>
        <div class="fg">
          <label>Amount (₹) <span style="color:#f87171">*</span></label>
          <input type="number" name="amount" id="emAmount" step="0.01" min="0.01" required>
        </div>
        <div class="fg">
          <label>Payment Method</label>
          <input type="text" name="payment_method" id="emMethod">
        </div>
        <div class="fg">
          <label>Reference / Voucher No.</label>
          <input type="text" name="reference_number" id="emRef">
        </div>
        <div class="fg">
          <label>Party Name</label>
          <input type="text" name="party_name" id="emParty">
        </div>
        <div class="fg">
          <label>Description</label>
          <textarea name="description" id="emDesc" rows="2"></textarea>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editManualTxnM')">Cancel</button>
        <button type="submit" class="btn bp">Update Entry</button>
      </div>
    </form>
  </div>
</div>

<script>
function switchBsTab(tab) {
  ['txn', 'cash', 'bank'].forEach(t => {
    document.getElementById('bsTab' + t.charAt(0).toUpperCase() + t.slice(1)).style.display = (t === tab) ? '' : 'none';
    const btn = document.getElementById('tabBtn' + t.charAt(0).toUpperCase() + t.slice(1));
    btn.className = (t === tab) ? 'btn bp bsm' : 'btn bo bsm';
  });
}

function syncTransferFields(p) {
  const type = document.getElementById(p + 'Type').value;
  document.getElementById(p + 'BookWrap').style.display = (type === 'TRANSFER') ? 'none' : '';
  document.getElementById(p + 'TransferWrap').style.display = (type === 'TRANSFER') ? '' : 'none';
}

function openEditManualTxn(t) {
  document.getElementById('emId').value = t.id;
  document.getElementById('emUnitId').value = t.unit_id || '';
  document.getElementById('emDate').value = t.transaction_date || '';
  document.getElementById('emType').value = t.type;
  document.getElementById('emBookType').value = t.book_type || 'CASH';
  document.getElementById('emTransferDir').value = t.transfer_direction || 'CASH_TO_BANK';
  document.getElementById('emCategory').value = t.category || '';
  document.getElementById('emAmount').value = t.amount || '';
  document.getElementById('emMethod').value = t.payment_method || '';
  document.getElementById('emRef').value = t.reference_number || '';
  document.getElementById('emParty').value = t.party_name || '';
  document.getElementById('emDesc').value = t.description || '';
  syncTransferFields('em');
  om('editManualTxnM');
}
</script>

@endsection
