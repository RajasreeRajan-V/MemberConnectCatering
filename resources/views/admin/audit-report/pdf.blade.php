<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Financial Audit Report</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; }
    h1 { font-size: 17px; margin: 0 0 4px; }
    h2 { font-size: 12px; margin: 14px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
    .meta { font-size: 10px; color: #64748b; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
    th { background: #f1f5f9; font-size: 9.5px; text-transform: uppercase; }
    .right { text-align: right; }
    .pass { color: #059669; font-weight: bold; }
    .warn { color: #d97706; font-weight: bold; }
    .fail { color: #dc2626; font-weight: bold; }
    .sign-table { margin-top: 28px; border: none; }
    .sign-table td { border: none; width: 33.33%; text-align: center; padding-top: 34px; }
    .sign-line { border-top: 1px solid #334155; padding-top: 4px; font-weight: bold; font-size: 10px; }
  </style>
</head>
<body>
  @php $st = $audit['statement']; @endphp
  <h1>Catero — Financial Audit Report ({{ $scopeUnit ? $scopeUnit->name : 'Overall Consolidated' }})</h1>
  <div class="meta">
    Period: {{ $st['from_date'] || $st['to_date'] ? (($st['from_date'] ?? 'Start') . ' to ' . ($st['to_date'] ?? 'Today')) : 'All Time' }}
    &bull; Generated: {{ now()->format('d M Y, h:i A') }}
    &bull; Checks: {{ $audit['pass_count'] }} PASS, {{ $audit['warning_count'] }} WARNING, {{ $audit['fail_count'] }} FAIL
  </div>

  <h2>1. Automated Audit &amp; Compliance Checks</h2>
  <table>
    <thead><tr><th>#</th><th>Check</th><th>Verification Detail</th><th>Status</th><th>Remarks</th></tr></thead>
    <tbody>
      @foreach($audit['checks'] as $chk)
        @php $cls = $chk['status'] === 'PASS' ? 'pass' : ($chk['status'] === 'WARNING' ? 'warn' : 'fail'); @endphp
        <tr>
          <td>{{ $chk['no'] }}</td>
          <td>{{ $chk['name'] }}</td>
          <td>{{ $chk['detail'] }}</td>
          <td class="{{ $cls }}">{{ $chk['status'] }}</td>
          <td>{{ $chk['note'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <h2>2. Cash &amp; Bank Reconciliation Statement</h2>
  <table>
    <thead><tr><th>Particulars</th><th class="right">Cash Book (Rs.)</th><th class="right">Bank Book (Rs.)</th></tr></thead>
    <tbody>
      <tr><td>Opening Balance</td><td class="right">{{ number_format($st['opening_cash'], 2) }}</td><td class="right">{{ number_format($st['opening_bank'], 2) }}</td></tr>
      <tr><td>Receipts / Deposits (+)</td><td class="right">{{ number_format($st['cash_receipts'], 2) }}</td><td class="right">{{ number_format($st['bank_deposits'], 2) }}</td></tr>
      <tr><td>Payments / Withdrawals (-)</td><td class="right">{{ number_format($st['cash_payments'], 2) }}</td><td class="right">{{ number_format($st['bank_withdrawals'], 2) }}</td></tr>
      <tr><th>Closing Balance</th><th class="right">{{ number_format($st['closing_cash'], 2) }}</th><th class="right">{{ number_format($st['closing_bank'], 2) }}</th></tr>
    </tbody>
  </table>

  <h2>3. Schedule A (Income) &amp; Schedule B (Expense)</h2>
  <table>
    <thead><tr><th>Schedule A — Income Category</th><th class="right">Amount (Rs.)</th></tr></thead>
    <tbody>
      @foreach($st['income_by_category'] as $cat => $amt)
        <tr><td>{{ $cat }}</td><td class="right">{{ number_format($amt, 2) }}</td></tr>
      @endforeach
      <tr><th>Total Income</th><th class="right">{{ number_format($st['total_income'], 2) }}</th></tr>
    </tbody>
  </table>

  <table>
    <thead><tr><th>Schedule B — Expense Category</th><th class="right">Amount (Rs.)</th></tr></thead>
    <tbody>
      @foreach($st['expense_by_category'] as $cat => $amt)
        <tr><td>{{ $cat }}</td><td class="right">{{ number_format($amt, 2) }}</td></tr>
      @endforeach
      <tr><th>Total Expenses</th><th class="right">{{ number_format($st['total_expenses'], 2) }}</th></tr>
    </tbody>
  </table>

  <table class="sign-table">
    <tr>
      <td><div class="sign-line">Prepared By / Treasurer</div></td>
      <td><div class="sign-line">President / Secretary</div></td>
      <td><div class="sign-line">Verified By / Auditor</div></td>
    </tr>
  </table>
</body>
</html>
