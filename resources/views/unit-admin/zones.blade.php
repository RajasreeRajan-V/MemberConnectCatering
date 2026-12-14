@extends('unit-admin.layout')
@section('title', 'Zone Management')
@section('page_title', 'Zone Management — ' . $meghala->name)

@section('content')

@if($errors->any())
  <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
@endif

{{-- ── SUMMARY STAT CARDS ── --}}
<div class="sg">
  <div class="sc">
    <div class="st"><div class="si" style="background:rgba(79,142,247,0.15);color:var(--accent);"><i class="fas fa-map-pin"></i></div></div>
    <div class="sv">{{ $allZones->count() }}</div>
    <div class="sl2">Total Zones</div>
  </div>
  <div class="sc">
    <div class="st"><div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-check-circle"></i></div></div>
    <div class="sv">{{ $allZones->where('is_active', true)->count() }}</div>
    <div class="sl2">Active Zones</div>
  </div>
  <div class="sc">
    <div class="st"><div class="si" style="background:rgba(167,139,250,0.15);color:var(--purple);"><i class="fas fa-user-shield"></i></div></div>
    <div class="sv">{{ $zoneAdmins->count() }}</div>
    <div class="sl2">Zone Admins</div>
  </div>
  <div class="sc">
    <div class="st"><div class="si" style="background:rgba(245,200,66,0.15);color:var(--gold);"><i class="fas fa-users"></i></div></div>
    <div class="sv">{{ $zones->sum('members_count') }}</div>
    <div class="sl2">Zone Members</div>
  </div>
</div>

{{-- ── ZONES TABLE ── --}}
<div class="card">
  <div class="ch">
    <div class="ct"><i class="fas fa-layer-group"></i> Zones in {{ $meghala->name }} ({{ $zones->count() }})</div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <form method="GET" style="display:flex;gap:6px;align-items:center;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search zone..." style="width:150px;padding:6px 10px;font-size:11.5px;">
        <select name="status" style="width:120px;padding:6px 10px;font-size:11.5px;">
          <option value="">All Status</option>
          <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
          <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>
        <button type="submit" class="btn bo bsm">Filter</button>
      </form>
      <button type="button" class="btn bp bsm" onclick="om('addZoneModal')">
        <i class="fas fa-plus"></i> Create Zone
      </button>
    </div>
  </div>
  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Zone Name</th>
          <th>Code</th>
          <th>Members</th>
          <th>Assigned Zone Admin</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($zones as $z)
          <tr>
            <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
            <td>
              <strong>{{ $z->name }}</strong>
              @if($z->description)
                <br><small style="color:var(--text-dim);">{{ $z->description }}</small>
              @endif
            </td>
            <td style="color:var(--text-dim)">{{ $z->code ?? '—' }}</td>
            <td><strong>{{ $z->members_count }}</strong></td>
            <td>{{ $z->activeZoneAdmin?->user?->name ?? 'Unassigned' }}</td>
            <td><span class="badge {{ $z->is_active ? 'bac' : 'brj' }}">{{ $z->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <form method="POST" action="{{ route('unit-admin.zones.toggle', $z) }}">
                  @csrf
                  <button type="submit" class="btn bo bsm">{{ $z->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <button type="button" class="btn bo bsm"
                        onclick="editZone({{ $z->id }}, {{ json_encode($z->name) }}, {{ json_encode($z->code ?? '') }}, {{ json_encode($z->description ?? '') }}, {{ $z->is_active ? 1 : 0 }})">
                  Edit
                </button>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="text-align:center;color:var(--text-dim);padding:24px;">No zones created yet. Click <strong>+ Create Zone</strong> to add one.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ── ZONE ADMINS TABLE ── --}}
<div class="card">
  <div class="ch">
    <div class="ct"><i class="fas fa-users-cog"></i> Zone Admins ({{ $zoneAdmins->count() }})</div>
    <button type="button" class="btn bp bsm" onclick="om('addZoneAdminModal')">
      <i class="fas fa-user-plus"></i> Create Zone Admin
    </button>
  </div>
  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Assigned Zone</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($zoneAdmins as $za)
          <tr>
            <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
            <td><strong>{{ $za->user?->name }}</strong></td>
            <td style="color:var(--text-dim)">{{ $za->user?->email }}</td>
            <td style="color:var(--text-dim)">{{ $za->user?->phone }}</td>
            <td><span class="badge ban">{{ $za->zone?->name }}</span></td>
            <td><span class="badge {{ $za->user?->is_active ? 'bac' : 'brj' }}">{{ $za->user?->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <form method="POST" action="{{ route('unit-admin.zone-admins.toggle', $za) }}">
                  @csrf
                  <button type="submit" class="btn bo bsm">{{ $za->user?->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route('unit-admin.zone-admins.reset-password', $za) }}"
                      onsubmit="const p=prompt('Enter new password (min 6 chars):'); if(!p || p.length<6) return false; this.password.value=p;">
                  @csrf
                  <input type="hidden" name="password" value="">
                  <button type="submit" class="btn bo bsm">Reset Password</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="text-align:center;color:var(--text-dim);padding:24px;">No Zone Admins assigned yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ── CONSOLIDATED ZONE SUMMARY ── --}}
<div class="card">
  <div class="ch"><div class="ct"><i class="fas fa-chart-bar"></i> Zone-wise Consolidated Summary — {{ $meghala->name }}</div></div>
  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>Zone</th>
          <th>Members</th>
          <th>Collections (₹)</th>
          <th>Pending Dues (₹)</th>
          <th>Approved Expenses (₹)</th>
          <th>Net Balance (₹)</th>
        </tr>
      </thead>
      <tbody>
        @forelse($zoneSummary as $row)
          <tr>
            <td><strong>{{ $row['zone']->name }}</strong></td>
            <td>{{ $row['members'] }}</td>
            <td>₹{{ number_format($row['collections'], 2) }}</td>
            <td>₹{{ number_format($row['pending'], 2) }}</td>
            <td>₹{{ number_format($row['expenses'], 2) }}</td>
            <td><strong>₹{{ number_format($row['net'], 2) }}</strong></td>
          </tr>
        @empty
          <tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:24px;">No zones to summarize.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ══ CREATE ZONE MODAL ══ --}}
<div id="addZoneModal" class="mo">
  <div class="md">
    <div class="mh">
      <div class="mt2"><i class="fas fa-map-pin" style="color:var(--accent)"></i> Create New Zone</div>
      <div class="mc3" onclick="cm('addZoneModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('unit-admin.zones.store') }}" onsubmit="this.querySelector('[type=submit]').disabled=true;">
      @csrf
      <div class="fgrid">
        <div class="fg">
          <label>Zone Name *</label>
          <input type="text" name="name" required placeholder="e.g. Zone A">
        </div>
        <div class="fg">
          <label>Zone Code</label>
          <input type="text" name="code" placeholder="e.g. ZN-A">
        </div>
        <div class="fg">
          <label>Meghala</label>
          <input type="text" value="{{ $meghala->name }}" disabled style="opacity:0.7;">
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="is_active">
            <option value="1" selected>Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="fg s2">
          <label>Description</label>
          <input type="text" name="description" placeholder="Optional notes">
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('addZoneModal')">Cancel</button>
        <button type="submit" class="btn bp"><i class="fas fa-plus"></i> Create Zone</button>
      </div>
    </form>
  </div>
</div>

{{-- ══ EDIT ZONE MODAL ══ --}}
<div id="editZoneModal" class="mo">
  <div class="md">
    <div class="mh">
      <div class="mt2"><i class="fas fa-edit" style="color:var(--accent)"></i> Edit Zone</div>
      <div class="mc3" onclick="cm('editZoneModal')"><i class="fas fa-times"></i></div>
    </div>
    <form id="editZoneForm" method="POST">
      @csrf @method('PUT')
      <div class="fgrid">
        <div class="fg">
          <label>Zone Name *</label>
          <input id="ezName" name="name" required>
        </div>
        <div class="fg">
          <label>Zone Code</label>
          <input id="ezCode" name="code">
        </div>
        <div class="fg">
          <label>Status</label>
          <select id="ezActive" name="is_active">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="fg s2">
          <label>Description</label>
          <input id="ezDesc" name="description">
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editZoneModal')">Cancel</button>
        <button type="submit" class="btn bp">Save Changes</button>
      </div>
    </form>
  </div>
</div>

{{-- ══ CREATE ZONE ADMIN MODAL ══ --}}
<div id="addZoneAdminModal" class="mo">
  <div class="md">
    <div class="mh">
      <div class="mt2"><i class="fas fa-user-plus" style="color:var(--accent)"></i> Create &amp; Assign Zone Admin</div>
      <div class="mc3" onclick="cm('addZoneAdminModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('unit-admin.zone-admins.store') }}" onsubmit="this.querySelector('[type=submit]').disabled=true;">
      @csrf
      <div class="fgrid">
        <div class="fg">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Enter full name">
        </div>
        <div class="fg">
          <label>Email *</label>
          <input type="email" name="email" required placeholder="zoneadmin@servenet.com">
        </div>
        <div class="fg">
          <label>Phone (10 digits) *</label>
          <input type="text" name="phone" required maxlength="10" placeholder="9845002001">
        </div>
        <div class="fg">
          <label>Zone *</label>
          <select name="zone_id" required>
            <option value="">Select Zone</option>
            @foreach($allZones as $z)
              <option value="{{ $z->id }}">{{ $z->name }}</option>
            @endforeach
          </select>
        </div>
        <input type="hidden" name="is_active" value="1">
      </div>
      <div style="margin:0 18px 14px;padding:10px 12px;background:rgba(79,142,247,0.07);border-radius:8px;font-size:11px;color:var(--text-dim);">
        <i class="fas fa-info-circle" style="color:var(--accent)"></i>
        Initial password is set to the Zone Admin's 10-digit phone number and emailed to them automatically.
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('addZoneAdminModal')">Cancel</button>
        <button type="submit" class="btn bp"><i class="fas fa-user-shield"></i> Create Zone Admin</button>
      </div>
    </form>
  </div>
</div>

@endsection

@section('scripts')
<script>
function editZone(id, name, code, desc, active) {
  document.getElementById('editZoneForm').action = "{{ url('meghala-admin/zones') }}/" + id;
  document.getElementById('ezName').value = name;
  document.getElementById('ezCode').value = code;
  document.getElementById('ezDesc').value = desc;
  document.getElementById('ezActive').value = active;
  om('editZoneModal');
}
</script>
@endsection
