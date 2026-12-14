@extends($zoneLayout ?? 'layouts.admin')
@section('title', 'Zones')
@section('page_title', 'Zones')

@section('content')
@php $zrp = $zoneRoutePrefix ?? 'admin.'; @endphp

<div class="card">
  <div class="ch" style="flex-wrap:wrap;gap:10px;">
    <div class="ct"><i class="fas fa-layer-group"></i>All Zones ({{ $zones->total() }})</div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <form method="GET" style="display:flex;gap:6px;flex-wrap:nowrap;align-items:center;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search zone..." style="width:160px;padding:6px 10px;border-radius:7px;border:1px solid var(--border);background:var(--navy);color:var(--text);font-size:12px;">
        <select name="unit_id" style="width:150px;padding:6px 10px;border-radius:7px;border:1px solid var(--border);background:var(--navy);color:var(--text);font-size:12px;">
          <option value="">All Meghalas</option>
          @foreach($meghalas as $m)
            <option value="{{ $m->id }}" {{ request('unit_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
          @endforeach
        </select>
        <select name="status" style="width:120px;padding:6px 10px;border-radius:7px;border:1px solid var(--border);background:var(--navy);color:var(--text);font-size:12px;">
          <option value="">All Status</option>
          <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
          <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>
        <button type="submit" class="btn bo bsm" style="white-space:nowrap;">Filter</button>
      </form>
      <button type="button" class="btn bp bsm" style="white-space:nowrap;" onclick="om('addZoneModal')">
        <i class="fas fa-plus"></i>Create Zone
      </button>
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
          <th>Members</th>
          <th>Zone Admin</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($zones as $z)
          <tr>
            <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
            <td><strong>{{ $z->name }}</strong> {{ $z->code ? "({$z->code})" : '' }}<br><small style="color:var(--text-dim);">{{ $z->description }}</small></td>
            <td><span class="utag">{{ $z->unit?->name ?? '—' }}</span></td>
            <td style="color:var(--text-dim)">{{ $z->unit?->district?->name ?? '—' }}</td>
            <td><strong>{{ $z->members_count }}</strong></td>
            <td>{{ $z->activeZoneAdmin?->user?->name ?? 'Unassigned' }}</td>
            <td><span class="badge {{ $z->is_active ? 'bac' : 'brj' }}">{{ $z->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <form method="POST" action="{{ route($zrp . 'zones.toggle', $z) }}">
                  @csrf
                  <button type="submit" class="btn bo bsm">{{ $z->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <button type="button" class="btn bo bsm"
                        onclick="editZone({{ $z->id }}, {{ $z->unit_id }}, {{ json_encode($z->name) }}, {{ json_encode($z->code ?? '') }}, {{ json_encode($z->description ?? '') }}, {{ $z->is_active ? 1 : 0 }})">
                  Edit
                </button>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" style="text-align:center;color:var(--text-dim);">No zones found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div style="padding:12px;">{{ $zones->links() }}</div>
</div>

{{-- ══ CREATE ZONE MODAL ══ --}}
<div id="addZoneModal" class="mo">
  <div class="md">
    <div class="mh">
      <div class="mt"><i class="fas fa-map-pin"></i> Create Zone</div>
      <div class="mx" onclick="cm('addZoneModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route($zrp . 'zones.store') }}" onsubmit="this.querySelector('[type=submit]').disabled=true;">
      @csrf
      @if($errors->any())
        <div style="margin:12px 18px 0;padding:10px 12px;border-radius:8px;background:rgba(248,113,113,.15);color:#ef4444;border:1px solid rgba(248,113,113,.3);font-size:12px;">
          <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
      @endif
      <div class="fgrid">
        <div class="fg">
          <label>Meghala *</label>
          <select name="unit_id" required>
            <option value="">Select Meghala</option>
            @foreach($meghalas as $m)
              <option value="{{ $m->id }}" @selected(old('unit_id') == $m->id)>{{ $m->name }} ({{ $m->district?->name }})</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Zone Name *</label>
          <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Zone A">
        </div>
        <div class="fg">
          <label>Zone Code</label>
          <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. ZN-A">
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="is_active">
            <option value="1" selected>Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="fg">
          <label>Description</label>
          <input type="text" name="description" value="{{ old('description') }}" placeholder="Optional notes">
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
      <div class="mt"><i class="fas fa-edit"></i> Edit Zone</div>
      <div class="mx" onclick="cm('editZoneModal')"><i class="fas fa-times"></i></div>
    </div>
    <form id="editZoneForm" method="POST">
      @csrf @method('PUT')
      <div class="fgrid">
        <div class="fg">
          <label>Meghala *</label>
          <select id="ezUnit" name="unit_id" required>
            @foreach($meghalas as $m)
              <option value="{{ $m->id }}">{{ $m->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Zone Name *</label>
          <input id="ezName" name="name" required>
        </div>
        <div class="fg">
          <label>Zone Code</label>
          <input id="ezCode" name="code">
        </div>
        <div class="fg">
          <label>Description</label>
          <input id="ezDesc" name="description">
        </div>
        <div class="fg">
          <label>Status</label>
          <select id="ezActive" name="is_active">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editZoneModal')">Cancel</button>
        <button type="submit" class="btn bp">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function editZone(id, unitId, name, code, desc, active) {
  document.getElementById('editZoneForm').action = "{{ url(str_replace('.', '', $zrp ?? 'admin.') . '/zones') }}/" + id;
  document.getElementById('ezUnit').value = unitId;
  document.getElementById('ezName').value = name;
  document.getElementById('ezCode').value = code;
  document.getElementById('ezDesc').value = desc;
  document.getElementById('ezActive').value = active;
  om('editZoneModal');
}
</script>
@if($errors->any())
<script>document.addEventListener('DOMContentLoaded', () => om('addZoneModal'));</script>
@endif
@endsection
