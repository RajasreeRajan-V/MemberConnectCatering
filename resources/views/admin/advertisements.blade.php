@extends('layouts.admin')
@section('title', 'Advertisements')
@section('page_title', 'Advertisements')

@section('content')

<div class="card">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-ad"></i> Advertisements
    </div>
    <button class="btn bp bsm" onclick="om('createAdM')">
      <i class="fas fa-plus"></i> Add Advertisement
    </button>
  </div>

  {{-- Search & Filter --}}
  <form method="GET" action="{{ route('admin.advertisements') }}" style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, advertiser..." style="max-width:260px;">
    <select name="status" style="max-width:160px;">
      <option value="">All Status</option>
      <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
      <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
    </select>
    <button type="submit" class="btn bp bsm"><i class="fas fa-search"></i> Filter</button>
    @if(request()->filled('search') || request()->filled('status'))
      <a href="{{ route('admin.advertisements') }}" class="btn bo bsm">Clear</a>
    @endif
  </form>

  @if($errors->any())
    <div style="margin:12px 16px 0;padding:10px 14px;border-radius:8px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);color:#dc2626;font-size:13px;">
      <ul style="margin:0;padding-left:18px;">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Image</th>
          <th>Title</th>
          <th>Advertiser Name</th>
          <th>Valid Until</th>
          <th>Status</th>
          <th>Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($advertisements as $ad)
          @php
            $imgUrl = $ad->image
                ? (str_starts_with($ad->image, 'http') ? $ad->image : url('/media/' . ltrim($ad->image, '/')))
                : '';
            $isExpired = $ad->valid_until && $ad->valid_until->lt(now()->startOfDay());
            $payload = [
                'id'              => $ad->id,
                'title'           => $ad->title,
                'description'     => $ad->description ?? '',
                'advertiser_name' => $ad->advertiser_name ?? '',
                'image_url'       => $imgUrl,
                'redirect_url'    => $ad->redirect_url ?? '',
                'valid_until'     => $ad->valid_until ? $ad->valid_until->format('Y-m-d') : '',
                'is_active'       => $ad->is_active ? '1' : '0',
                'created_at'      => $ad->created_at ? $ad->created_at->format('d M Y') : '',
            ];
          @endphp
          <tr>
            <td style="color:var(--text-dim)">#{{ $ad->id }}</td>
            <td>
              @if($imgUrl)
                <a href="{{ $imgUrl }}" target="_blank">
                  <img src="{{ $imgUrl }}" alt="{{ $ad->title }}" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                </a>
              @else
                <span style="color:var(--text-dim)">—</span>
              @endif
            </td>
            <td>
              <div style="font-weight:600;">{{ $ad->title }}</div>
              @if($ad->redirect_url)
                <a href="{{ $ad->redirect_url }}" target="_blank" style="font-size:11px;color:#2563eb;">
                  {{ \Illuminate\Support\Str::limit($ad->redirect_url, 36) }}
                </a>
              @endif
            </td>
            <td>{{ $ad->advertiser_name ?? '—' }}</td>
            <td style="font-size:12px;">
              @if($ad->valid_until)
                {{ $ad->valid_until->format('d M Y') }}
                @if($isExpired)
                  <span class="badge" style="background:rgba(239,68,68,.12);color:#dc2626;margin-left:4px;">Expired</span>
                @endif
              @else
                <span style="color:var(--text-dim)">No Expiry</span>
              @endif
            </td>
            <td>
              @if($ad->is_active)
                <span class="badge" style="background:rgba(16,185,129,.12);color:#059669;">Active</span>
              @else
                <span class="badge" style="background:rgba(245,158,11,.12);color:#d97706;">Inactive</span>
              @endif
            </td>
            <td style="font-size:12px;color:var(--text-dim);">{{ $ad->created_at ? $ad->created_at->format('d M Y') : '—' }}</td>
            <td>
              <div style="display:flex;gap:6px;align-items:center;">
                <button type="button" class="ab" title="View" data-ad="{{ json_encode($payload) }}" onclick="previewAd(JSON.parse(this.dataset.ad))">
                  <i class="fas fa-eye"></i>
                </button>
                <button type="button" class="ab" title="Edit" data-ad="{{ json_encode($payload) }}" onclick="editAd(JSON.parse(this.dataset.ad))">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" action="{{ route('admin.advertisements.toggle-status') }}" style="display:inline;">
                  @csrf
                  <input type="hidden" name="id" value="{{ $ad->id }}">
                  <button type="submit" class="ab" title="{{ $ad->is_active ? 'Deactivate' : 'Activate' }}">
                    <i class="fas {{ $ad->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                  </button>
                </form>
                <form method="POST" action="{{ route('admin.advertisements.delete') }}" style="display:inline;" onsubmit="return confirm('Delete {{ addslashes($ad->title) }}?')">
                  @csrf @method('DELETE')
                  <input type="hidden" name="id" value="{{ $ad->id }}">
                  <button type="submit" class="ab rej" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" style="text-align:center;color:var(--text-dim);padding:40px;">
              <div style="font-size:32px;margin-bottom:8px;">📣</div>
              <div style="font-size:14px;font-weight:600;margin-bottom:6px;">No advertisements yet</div>
              <button class="btn bp bsm" onclick="om('createAdM')">
                <i class="fas fa-plus"></i> Add Advertisement
              </button>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($advertisements->hasPages())
    <div style="padding:12px 16px;border-top:1px solid var(--border);">
      {{ $advertisements->links() }}
    </div>
  @endif
</div>

{{-- CREATE MODAL --}}
<div class="mo" id="createAdM">
  <div class="md" style="width:600px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Add Advertisement</span>
      <div class="mc3" onclick="cm('createAdM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('admin.advertisements.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="fgrid c1">
        <div class="fg">
          <label>Title <span style="color:#f87171">*</span></label>
          <input type="text" name="title" required maxlength="255" placeholder="e.g. Commercial Kitchen Equipment Sale">
        </div>
        <div class="fg">
          <label>Advertiser Name <span style="color:#f87171">*</span></label>
          <input type="text" name="advertiser_name" required maxlength="255" placeholder="e.g. Metro Kitchen Supplies">
        </div>
        <div class="fg">
          <label>Description</label>
          <textarea name="description" rows="3" placeholder="Promotional details..."></textarea>
        </div>
        <div class="fg">
          <label>Advertisement Image (JPG, PNG, WEBP — max 5 MB) <span style="color:#f87171">*</span></label>
          <input type="file" name="image" required accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="fg">
          <label>Redirect URL</label>
          <input type="url" name="redirect_url" maxlength="500" placeholder="https://example.com">
        </div>
        <div class="fg">
          <label>Valid Until</label>
          <input type="date" name="valid_until">
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="is_active">
            <option value="1">Active (visible in API)</option>
            <option value="0">Inactive (hidden)</option>
          </select>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('createAdM')">Cancel</button>
        <button type="submit" class="btn bp">Save Advertisement</button>
      </div>
    </form>
  </div>
</div>

{{-- EDIT MODAL --}}
<div class="mo" id="editAdM">
  <div class="md" style="width:600px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Edit Advertisement</span>
      <div class="mc3" onclick="cm('editAdM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route('admin.advertisements.update') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="id" id="adEditId">
      <div class="fgrid c1">
        <div class="fg">
          <label>Title <span style="color:#f87171">*</span></label>
          <input type="text" name="title" id="adEditTitle" required maxlength="255">
        </div>
        <div class="fg">
          <label>Advertiser Name <span style="color:#f87171">*</span></label>
          <input type="text" name="advertiser_name" id="adEditAdvertiser" required maxlength="255">
        </div>
        <div class="fg">
          <label>Description</label>
          <textarea name="description" id="adEditDesc" rows="3"></textarea>
        </div>
        <div class="fg" id="adEditPreviewWrap"></div>
        <div class="fg">
          <label>Replace Advertisement Image (optional)</label>
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="fg">
          <label>Redirect URL</label>
          <input type="url" name="redirect_url" id="adEditRedirect" maxlength="500">
        </div>
        <div class="fg">
          <label>Valid Until</label>
          <input type="date" name="valid_until" id="adEditValidUntil">
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="is_active" id="adEditStatus">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editAdM')">Cancel</button>
        <button type="submit" class="btn bp">Update Advertisement</button>
      </div>
    </form>
  </div>
</div>

{{-- PREVIEW MODAL --}}
<div class="mo" id="previewAdM">
  <div class="md" style="width:560px;max-width:95vw;">
    <div class="mh">
      <span class="mt2" id="adPrevTitle">Advertisement</span>
      <div class="mc3" onclick="cm('previewAdM')"><i class="fas fa-times"></i></div>
    </div>
    <div id="adPrevBody" style="padding:18px 20px;"></div>
    <div class="ff">
      <button type="button" class="btn bo" onclick="cm('previewAdM')">Close</button>
    </div>
  </div>
</div>

<script>
function editAd(ad) {
  document.getElementById('adEditId').value = ad.id;
  document.getElementById('adEditTitle').value = ad.title || '';
  document.getElementById('adEditAdvertiser').value = ad.advertiser_name || '';
  document.getElementById('adEditDesc').value = ad.description || '';
  document.getElementById('adEditRedirect').value = ad.redirect_url || '';
  document.getElementById('adEditValidUntil').value = ad.valid_until || '';
  document.getElementById('adEditStatus').value = ad.is_active || '1';

  const wrap = document.getElementById('adEditPreviewWrap');
  wrap.innerHTML = ad.image_url
    ? `<label>Current Image</label><div><a href="${ad.image_url}" target="_blank"><img src="${ad.image_url}" style="width:90px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--border);"></a></div>`
    : '';
  om('editAdM');
}

function previewAd(ad) {
  document.getElementById('adPrevTitle').textContent = ad.title;
  let html = '';
  if (ad.image_url) {
    html += `<div style="margin-bottom:12px;"><img src="${ad.image_url}" style="width:100%;max-height:260px;object-fit:contain;border-radius:8px;border:1px solid var(--border);"></div>`;
  }
  html += `<div style="font-size:13px;margin-bottom:6px;"><strong>Advertiser:</strong> ${ad.advertiser_name || '—'}</div>`;
  html += `<div style="font-size:13px;margin-bottom:6px;"><strong>Valid Until:</strong> ${ad.valid_until || 'No Expiry'}</div>`;
  if (ad.redirect_url) {
    html += `<div style="font-size:13px;margin-bottom:10px;"><strong>Redirect URL:</strong> <a href="${ad.redirect_url}" target="_blank">${ad.redirect_url}</a></div>`;
  }
  html += `<p style="white-space:pre-line;font-size:13px;color:var(--text-dim);margin:0;">${ad.description || ''}</p>`;
  document.getElementById('adPrevBody').innerHTML = html;
  om('previewAdM');
}
</script>

@endsection
