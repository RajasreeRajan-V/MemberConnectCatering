@extends($panelLayout ?? 'unit-admin.layout')
@section('title', 'Balance Sheet & Financial Summary')
@section('page_title', $zone ? 'Zone Balance Sheet — ' . $zone->name : 'Meghala Consolidated Balance Sheet — ' . ($unit->name ?? ''))

@section('content')
  <div class="sg" style="margin-bottom:16px;">
    <div class="sc">
      <div class="st"><div class="si" style="background:rgba(52,211,153,.15);color:var(--green);"><i class="fas fa-arrow-down"></i></div></div>
      <div class="sv">₹{{ number_format($collections, 2) }}</div>
      <div class="sl2">Total Collections</div>
    </div>
    <div class="sc">
      <div class="st"><div class="si" style="background:rgba(248,113,113,.15);color:var(--red);"><i class="fas fa-arrow-up"></i></div></div>
      <div class="sv">₹{{ number_format($expenses, 2) }}</div>
      <div class="sl2">Approved Expenses</div>
    </div>
    <div class="sc">
      <div class="st"><div class="si" style="background:rgba(245,200,66,.15);color:var(--gold);"><i class="fas fa-clock"></i></div></div>
      <div class="sv">₹{{ number_format($pendingDues, 2) }}</div>
      <div class="sl2">Pending Dues (Receivable)</div>
    </div>
    <div class="sc">
      <div class="st"><div class="si" style="background:rgba(79,142,247,.15);color:var(--accent-2);"><i class="fas fa-balance-scale"></i></div></div>
      <div class="sv">₹{{ number_format($netBalance, 2) }}</div>
      <div class="sl2">Net Fund Balance</div>
    </div>
  </div>

  <div class="card" style="margin-bottom:16px;">
    <div class="ch"><div class="ct"><i class="fas fa-balance-scale"></i> Balance Sheet Summary</div></div>
    <div style="padding:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;">
      <div>
        <h4 style="margin-bottom:8px;">Assets</h4>
        <table>
          <tbody>
            <tr><td>Cash &amp; Bank (Net Collections)</td><td style="text-align:right;">₹{{ number_format($netBalance, 2) }}</td></tr>
            <tr><td>Outstanding Member Receivables</td><td style="text-align:right;">₹{{ number_format($pendingDues, 2) }}</td></tr>
            <tr style="font-weight:700;border-top:2px solid var(--border);">
              <td>Total Assets</td>
              <td style="text-align:right;">₹{{ number_format($netBalance + $pendingDues, 2) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div>
        <h4 style="margin-bottom:8px;">Funds &amp; Reserves</h4>
        <table>
          <tbody>
            <tr><td>Accumulated Surplus / Fund Balance</td><td style="text-align:right;">₹{{ number_format($netBalance, 2) }}</td></tr>
            <tr><td>Receivable Dues Reserve</td><td style="text-align:right;">₹{{ number_format($pendingDues, 2) }}</td></tr>
            <tr style="font-weight:700;border-top:2px solid var(--border);">
              <td>Total Funds &amp; Liabilities</td>
              <td style="text-align:right;">₹{{ number_format($netBalance + $pendingDues, 2) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  @if(!$zone && count($zoneBreakdown) > 0)
    <div class="card">
      <div class="ch"><div class="ct"><i class="fas fa-layer-group"></i> Zone-wise Financial Breakdown</div></div>
      <div class="tw">
        <table>
          <thead><tr><th>Zone</th><th>Members</th><th style="text-align:right;">Collections</th><th style="text-align:right;">Expenses</th><th style="text-align:right;">Pending Dues</th><th style="text-align:right;">Net Balance</th></tr></thead>
          <tbody>
            @foreach($zoneBreakdown as $row)
              <tr>
                <td><strong>{{ $row['zone']->name }}</strong></td>
                <td>{{ $row['members'] }}</td>
                <td style="text-align:right;">₹{{ number_format($row['collections'], 2) }}</td>
                <td style="text-align:right;">₹{{ number_format($row['expenses'], 2) }}</td>
                <td style="text-align:right;">₹{{ number_format($row['pending'], 2) }}</td>
                <td style="text-align:right;"><strong>₹{{ number_format($row['net'], 2) }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endsection
