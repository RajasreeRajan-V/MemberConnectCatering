@extends($zoneLayout ?? 'layouts.admin')
@section('title', 'Zone Admins')
@section('page_title', 'Zone Admins')

@section('content')
@php $zrp = $zoneRoutePrefix ?? 'admin.'; @endphp

<div class="card">
  <div class="ch" style="flex-wrap:wrap;gap:10px;">
    <div class="ct"><i class="fas fa-users-cog"></i>All Zone Admins ({{ $zoneAdmins->total() }})</div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <form method="GET" style="display:flex;gap:6px;align-items:center;">
        <select name="unit_id" style="padding:6px 10px;border-radius:7px;border:1px solid var(--border);background:var(--navy);color:var(--text);font-size:12px;">
          <option value="">All Meghalas</option>
          @foreach($meghalas as $m)
            <option value="{{ $m->id }}" {{ request('unit_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn bo bsm">Filter</button>
      </form>
      <button type="button" class="btn bp bsm" onclick="om('addZoneAdminModal')">
        <i class="fas fa-plus"></i>Create Zone Admin
      </button>
    </div>
  </div>
  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Zone</th>
          <th>Meghala</th>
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
            <td><span class="utag">{{ $za->zone?->name }}</span></td>
            <td style="color:var(--text-dim)">{{ $za->unit?->name }}</td>
            <td>
              <span class="badge {{ $za->user?->is_active ? 'bac' : 'brj' }}">
                {{ $za->user?->is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <form method="POST" action="{{ route($zrp . 'zone-admins.toggle', $za) }}">
                  @csrf
                  <button type="submit" class="btn bo bsm">{{ $za->user?->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route($zrp . 'zone-admins.reset-password', $za) }}"
                      onsubmit="const p=prompt('Enter new password (min 6 chars):'); if(!p || p.length<6) return false; this.password.value=p;">
                  @csrf
                  <input type="hidden" name="password" value="">
                  <button type="submit" class="btn bo bsm">Reset Password</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" style="text-align:center;color:var(--text-dim);">No Zone Admins found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div style="padding:12px;">{{ $zoneAdmins->links() }}</div>
</div>

{{-- ══ CREATE ZONE ADMIN MODAL ══ --}}
<div id="addZoneAdminModal" class="mo">
  <div class="md">
    <div class="mh">
      <div class="mt"><i class="fas fa-user-plus"></i> Create &amp; Assign Zone Admin</div>
      <div class="mx" onclick="cm('addZoneAdminModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route($zrp . 'zone-admins.store') }}" onsubmit="this.querySelector('[type=submit]').disabled=true;">
      @csrf
      @if($errors->any())
        <div style="margin:12px 18px 0;padding:10px 12px;border-radius:8px;background:rgba(248,113,113,.15);color:#ef4444;border:1px solid rgba(248,113,113,.3);font-size:12px;">
          <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
      @endif
      <div class="fgrid">
        <div class="fg">
          <label>Name *</label>
          <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter full name">
        </div>
        <div class="fg">
          <label>Email *</label>
          <input type="email" name="email" value="{{ old('email') }}" required placeholder="zoneadmin@servenet.com">
        </div>
        <div class="fg">
          <label>Phone (10 digits) *</label>
          <input type="text" name="phone" value="{{ old('phone') }}" maxlength="10" required placeholder="9845002001">
        </div>
        <div class="fg">
          <label>Zone *</label>
          <select name="zone_id" required>
            <option value="">Select Zone</option>
            @foreach($zones as $z)
              <option value="{{ $z->id }}" @selected(old('zone_id') == $z->id)>
                {{ $z->name }} ({{ $z->unit?->name }})
              </option>
            @endforeach
          </select>
        </div>
      </div>
      <div style="margin:0 18px 14px;padding:10px 12px;background:rgba(79,142,247,0.07);border-radius:8px;font-size:11px;color:var(--text-dim);">
        <i class="fas fa-info-circle" style="color:var(--accent)"></i>
        Initial password will be set to the Zone Admin's 10-digit phone number.
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('addZoneAdminModal')">Cancel</button>
        <button type="submit" class="btn bp"><i class="fas fa-user-shield"></i> Create Zone Admin</button>
      </div>
    </form>
  </div>
</div>

@if($errors->any())
<script>document.addEventListener('DOMContentLoaded', () => om('addZoneAdminModal'));</script>
@endif
@endsection
