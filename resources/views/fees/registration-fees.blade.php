@extends($ctx['layout'])
@section('title', 'Registration & Partnership Fees')
@section('page_title', 'Registration & Partnership Fees')

@section('content')

<div class="card" style="margin-bottom:20px;">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-rupee-sign"></i> Configure Zone Fee ({{ $ctx['scope_label'] }})
    </div>
  </div>

  @if($errors->any())
    <div style="margin:12px 16px 0;padding:10px 14px;border-radius:8px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);color:#dc2626;font-size:13px;">
      <ul style="margin:0;padding-left:18px;">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route($ctx['routePrefix'] . 'registration-fees.store') }}" style="padding:18px;">
    @csrf
    <div class="fgrid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;align-items:end;">
      <div class="fg" style="margin:0;">
        <label>Zone @if($ctx['role'] !== 'super_admin')<span style="color:#f87171">*</span>@endif</label>
        <select name="zone_id" id="rfZoneId" {{ $ctx['role'] !== 'super_admin' ? 'required' : '' }}>
          @if($ctx['role'] === 'super_admin')
            <option value="">Global Default (Fallback when zone has no fee)</option>
          @else
            <option value="">Select Zone</option>
          @endif
          @foreach($zones as $z)
            <option value="{{ $z->id }}" {{ old('zone_id') == $z->id ? 'selected' : '' }}>
              {{ $z->name }} ({{ $z->unit->name ?? '—' }} &bull; {{ $z->unit->district->name ?? '—' }})
            </option>
          @endforeach
        </select>
      </div>

      <div class="fg" style="margin:0;">
        <label>Member Registration Fee (₹) <span style="color:#f87171">*</span></label>
        <input type="number" name="amount" id="rfAmount" step="0.01" min="0" value="{{ old('amount') }}" placeholder="e.g. 2000" required>
      </div>

      <div class="fg" style="margin:0;">
        <label>Partnership Fee per Partner (₹) <span style="color:#f87171">*</span></label>
        <input type="number" name="partner_amount" id="rfPartnerAmount" step="0.01" min="0" value="{{ old('partner_amount') }}" placeholder="e.g. 1000" required>
      </div>

      <div>
        <button type="submit" class="btn bp" style="width:100%;">
          <i class="fas fa-save"></i> Save Zone Fee
        </button>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-list"></i> Configured Zone Fees ({{ $fees->count() }})
    </div>
  </div>

  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Zone</th>
          <th>Meghala</th>
          <th>District</th>
          <th>Member Registration Fee</th>
          <th>Partnership Fee (Each)</th>
          <th>Updated</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($fees as $fee)
          <tr>
            <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
            <td>
              @if($fee->zone)
                <strong>{{ $fee->zone->name }}</strong>
              @else
                <span class="badge" style="background:rgba(59,130,246,.12);color:#2563eb;">Global Default</span>
              @endif
            </td>
            <td style="color:var(--text-dim)">{{ $fee->zone?->unit?->name ?? 'All' }}</td>
            <td style="color:var(--text-dim)">{{ $fee->zone?->unit?->district?->name ?? 'All' }}</td>
            <td style="font-weight:600;">₹{{ number_format((float) $fee->amount, 2) }}</td>
            <td style="font-weight:600;">₹{{ number_format((float) ($fee->partner_amount ?? 0), 2) }}</td>
            <td style="font-size:12px;color:var(--text-dim);">{{ $fee->updated_at ? $fee->updated_at->format('d M Y') : '—' }}</td>
            <td>
              <div style="display:flex;gap:6px;align-items:center;">
                <button type="button" class="ab" title="Edit"
                        onclick="openEditZoneFee('{{ $fee->zone_id ?? '' }}', '{{ (float) $fee->amount }}', '{{ (float) ($fee->partner_amount ?? 0) }}')">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" action="{{ route($ctx['routePrefix'] . 'registration-fees.delete') }}" style="display:inline;" onsubmit="return confirm('Delete this fee configuration?')">
                  @csrf @method('DELETE')
                  <input type="hidden" name="id" value="{{ $fee->id }}">
                  <button type="submit" class="ab rej" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" style="text-align:center;color:var(--text-dim);padding:36px;">
              No zone fees configured yet. Use the form above to set Member Registration &amp; Partnership fees for a zone.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- EDIT FEE MODAL --}}
<div class="mo" id="editZoneFeeM">
  <div class="md" style="width:520px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Edit Zone Registration &amp; Partnership Fee</span>
      <div class="mc3" onclick="cm('editZoneFeeM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route($ctx['routePrefix'] . 'registration-fees.store') }}">
      @csrf
      <div class="fgrid c1">
        <div class="fg">
          <label>Zone @if($ctx['role'] !== 'super_admin')<span style="color:#f87171">*</span>@endif</label>
          <select name="zone_id" id="editRfZoneId" {{ $ctx['role'] !== 'super_admin' ? 'required' : '' }}>
            @if($ctx['role'] === 'super_admin')
              <option value="">Global Default (Fallback when zone has no fee)</option>
            @else
              <option value="">Select Zone</option>
            @endif
            @foreach($zones as $z)
              <option value="{{ $z->id }}">
                {{ $z->name }} ({{ $z->unit->name ?? '—' }} &bull; {{ $z->unit->district->name ?? '—' }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Member Registration Fee (₹) <span style="color:#f87171">*</span></label>
          <input type="number" name="amount" id="editRfAmount" step="0.01" min="0" required>
        </div>
        <div class="fg">
          <label>Partnership Fee per Partner (₹) <span style="color:#f87171">*</span></label>
          <input type="number" name="partner_amount" id="editRfPartnerAmount" step="0.01" min="0" required>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editZoneFeeM')">Cancel</button>
        <button type="submit" class="btn bp"><i class="fas fa-save"></i> Update Fee</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditZoneFee(zoneId, amount, partnerAmount) {
  document.getElementById('editRfZoneId').value = zoneId;
  document.getElementById('editRfAmount').value = amount;
  document.getElementById('editRfPartnerAmount').value = partnerAmount;
  om('editZoneFeeM');
}
</script>

@endsection
