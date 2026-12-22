<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Balance Sheet</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .meta { font-size: 11px; color: #64748b; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
    th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
    .right { text-align: right; }
    .loss { color: #dc2626; font-weight: bold; }
    .surplus { color: #059669; font-weight: bold; }
  </style>
</head>
<body>
  <h1>Catero — {{ $scopeUnit ? ($scopeUnit->name . ' Balance Sheet') : 'Overall Consolidated Balance Sheet' }}</h1>
  <div class="meta">
    Period: {{ $statement['from_date'] || $statement['to_date'] ? (($statement['from_date'] ?? 'Start') . ' to ' . ($statement['to_date'] ?? 'Today')) : 'All Time' }}
    &bull; Generated: {{ now()->format('d M Y, h:i A') }}
  </div>

  <table>
    <tr>
      <th>Total Income</th>
      <th>Total Expenses</th>
      <th>Net P&amp;L</th>
      <th>Closing Cash</th>
      <th>Closing Bank</th>
    </tr>
    <tr>
      <td class="surplus">Rs. {{ number_format($statement['total_income'], 2) }}</td>
      <td class="loss">Rs. {{ number_format($statement['total_expenses'], 2) }}</td>
      <td class="{{ $statement['net_pnl'] < 0 ? 'loss' : 'surplus' }}">
        {{ $statement['net_pnl'] < 0 ? '-' : '' }}Rs. {{ number_format(abs($statement['net_pnl']), 2) }}
      </td>
      <td>Rs. {{ number_format($statement['closing_cash'], 2) }}</td>
      <td>Rs. {{ number_format($statement['closing_bank'], 2) }}</td>
    </tr>
  </table>

  <table>
    <thead><tr><th>Income Category</th><th class="right">Amount (Rs.)</th></tr></thead>
    <tbody>
      @foreach($statement['income_by_category'] as $cat => $amt)
        <tr><td>{{ $cat }}</td><td class="right">{{ number_format($amt, 2) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <table>
    <thead><tr><th>Expense Category</th><th class="right">Amount (Rs.)</th></tr></thead>
    <tbody>
      @foreach($statement['expense_by_category'] as $cat => $amt)
        <tr><td>{{ $cat }}</td><td class="right">{{ number_format($amt, 2) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <table>
    <thead>
      <tr><th>TXN #</th><th>Date</th><th>Type</th><th>Category</th><th>Method</th><th>Ref</th><th class="right">Amount</th></tr>
    </thead>
    <tbody>
      @foreach($statement['transactions'] as $t)
        <tr>
          <td>BS-{{ $t->id }}</td>
          <td>{{ $t->transaction_date?->format('d M Y') }}</td>
          <td>{{ $t->type }}</td>
          <td>{{ $t->category }}</td>
          <td>{{ $t->payment_method ?? $t->book_type }}</td>
          <td>{{ $t->reference_number ?? '—' }}</td>
          <td class="right">{{ number_format((float) $t->amount, 2) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
