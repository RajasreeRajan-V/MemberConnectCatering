@extends($ctx['layout'])
@section('title', 'Announcements')
@section('page_title', 'Announcements')

@section('content')

<div class="card">
  <div class="ch">
    <div class="ct">
      <i class="fas fa-bullhorn"></i> Announcements ({{ $ctx['scope_label'] }})
    </div>
    <button class="btn bp bsm" onclick="openCreateAnnouncement()">
      <i class="fas fa-plus"></i> Create Announcement
    </button>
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

  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Title</th>
          <th>Target Scope</th>
          <th>Attachments</th>
          <th>Status</th>
          <th>Published At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($announcements as $item)
          @php
            $imgCount = count($item->images ?? []);
            $pdfCount = count($item->pdfs ?? []);
            $vidCount = count($item->videos ?? []);
            $scopeText = match($item->target_type) {
                'district' => 'District: ' . ($item->district->name ?? '—'),
                'meghala'  => 'Meghala: ' . ($item->unit->name ?? '—'),
                'zone'     => 'Zone: ' . ($item->zone->name ?? '—'),
                default    => 'All Members',
            };
            $payload = [
                'id'          => $item->id,
                'title'       => $item->title,
                'description' => $item->description ?? '',
                'target_type' => $item->target_type ?? 'all',
                'district_id' => $item->district_id,
                'unit_id'     => $item->unit_id,
                'zone_id'     => $item->zone_id,
                'is_active'   => $item->is_active ? '1' : '0',
                'scope_text'  => $scopeText,
                'published_at'=> $item->published_at ? $item->published_at->format('d M Y, h:i A') : 'Draft',
                'images'      => collect($item->images ?? [])->map(fn($p) => ['path' => $p, 'url' => str_starts_with($p, 'http') ? $p : url('/media/' . ltrim($p, '/'))])->values(),
                'pdfs'        => collect($item->pdfs ?? [])->map(fn($p) => [
                    'name' => is_array($p) ? ($p['name'] ?? basename($p['path'] ?? '')) : basename($p),
                    'path' => is_array($p) ? ($p['path'] ?? $p['url'] ?? '') : $p,
                    'url'  => str_starts_with((string)(is_array($p) ? ($p['url'] ?? $p['path'] ?? '') : $p), 'http')
                                ? (is_array($p) ? ($p['url'] ?? $p['path']) : $p)
                                : url('/media/' . ltrim((string)(is_array($p) ? ($p['path'] ?? '') : $p), '/')),
                ])->values(),
                'videos'      => collect($item->videos ?? [])->map(fn($v) => [
                    'title' => is_array($v) ? ($v['title'] ?? 'Video') : basename($v),
                    'path'  => is_array($v) ? ($v['path'] ?? $v['url'] ?? '') : $v,
                    'url'   => str_starts_with((string)(is_array($v) ? ($v['url'] ?? $v['path'] ?? '') : $v), 'http')
                                ? (is_array($v) ? ($v['url'] ?? $v['path']) : $v)
                                : url('/media/' . ltrim((string)(is_array($v) ? ($v['path'] ?? '') : $v), '/')),
                    'thumbnail_url' => (is_array($v) && !empty($v['thumbnail_url']))
                                ? (str_starts_with((string)$v['thumbnail_url'], 'http') ? $v['thumbnail_url'] : url('/media/' . ltrim((string)$v['thumbnail_url'], '/')))
                                : '',
                ])->values(),
            ];
          @endphp
          <tr>
            <td style="color:var(--text-dim)">{{ $announcements->firstItem() + $loop->index }}</td>
            <td>
              <div style="font-weight:600;">{{ $item->title }}</div>
              <div style="font-size:12px;color:var(--text-dim);max-width:300px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                {{ $item->description }}
              </div>
            </td>
            <td>
              <span class="badge" style="background:rgba(59,130,246,.12);color:#2563eb;">{{ $scopeText }}</span>
            </td>
            <td style="font-size:12px;">
              <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                @foreach($payload['images'] as $img)
                  <a href="{{ $img['url'] }}" target="_blank" title="View Image" style="display:inline-block;">
                    <img src="{{ $img['url'] }}" alt="img" style="width:28px;height:28px;object-fit:cover;border-radius:4px;border:1px solid var(--border);vertical-align:middle;">
                  </a>
                @endforeach
                @foreach($payload['pdfs'] as $pdf)
                  <a href="{{ $pdf['url'] }}" target="_blank" class="badge" style="text-decoration:none;background:rgba(239,68,68,.1);color:#dc2626;" title="View PDF">
                    📄 {{ \Illuminate\Support\Str::limit($pdf['name'], 14) }}
                  </a>
                @endforeach
                @foreach($payload['videos'] as $vid)
                  <a href="{{ $vid['url'] }}" target="_blank" class="badge" style="text-decoration:none;background:rgba(139,92,246,.1);color:#7c3aed;" title="Play Video">
                    🎬 {{ \Illuminate\Support\Str::limit($vid['title'], 14) }}
                  </a>
                @endforeach
                @if(!$imgCount && !$pdfCount && !$vidCount)
                  <span style="color:var(--text-dim)">None</span>
                @endif
              </div>
            </td>
            <td>
              @if($item->is_active)
                <span class="badge" style="background:rgba(16,185,129,.12);color:#059669;">Published</span>
              @else
                <span class="badge" style="background:rgba(245,158,11,.12);color:#d97706;">Draft</span>
              @endif
            </td>
            <td style="font-size:12px;color:var(--text-dim);">
              {{ $item->published_at ? $item->published_at->format('d M Y') : '—' }}
            </td>
            <td>
              <div style="display:flex;gap:6px;align-items:center;">
                <button type="button" class="ab" title="Preview" data-ann="{{ json_encode($payload) }}" onclick="previewAnnouncement(JSON.parse(this.dataset.ann))">
                  <i class="fas fa-eye"></i>
                </button>
                <button type="button" class="ab" title="Edit" data-ann="{{ json_encode($payload) }}" onclick="editAnnouncement(JSON.parse(this.dataset.ann))">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" action="{{ route($ctx['routePrefix'] . 'announcements.toggle-status') }}" style="display:inline;">
                  @csrf
                  <input type="hidden" name="id" value="{{ $item->id }}">
                  <button type="submit" class="ab" title="{{ $item->is_active ? 'Unpublish' : 'Publish' }}">
                    <i class="fas {{ $item->is_active ? 'fa-eye-slash' : 'fa-check' }}"></i>
                  </button>
                </form>
                <form method="POST" action="{{ route($ctx['routePrefix'] . 'announcements.delete') }}" style="display:inline;" onsubmit="return confirm('Delete {{ addslashes($item->title) }}?')">
                  @csrf @method('DELETE')
                  <input type="hidden" name="id" value="{{ $item->id }}">
                  <button type="submit" class="ab rej" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" style="text-align:center;color:var(--text-dim);padding:40px;">
              <div style="font-size:32px;margin-bottom:8px;">📢</div>
              <div style="font-size:14px;font-weight:600;margin-bottom:6px;">No announcements yet</div>
              <button class="btn bp bsm" onclick="openCreateAnnouncement()">
                <i class="fas fa-plus"></i> Create Announcement
              </button>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($announcements->hasPages())
    <div style="padding:12px 16px;border-top:1px solid var(--border);">
      {{ $announcements->links() }}
    </div>
  @endif
</div>

{{-- CREATE MODAL --}}
<div class="mo" id="createAnnM">
  <div class="md" style="width:640px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Create Announcement</span>
      <div class="mc3" onclick="cm('createAnnM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route($ctx['routePrefix'] . 'announcements.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="fgrid c1">
          <div class="fg">
            <label>Title <span style="color:#f87171">*</span></label>
            <input type="text" name="title" required maxlength="255" placeholder="Enter announcement title">
          </div>
          <div class="fg">
            <label>Description</label>
            <textarea name="description" rows="4" placeholder="Write announcement details..."></textarea>
          </div>

          @if($ctx['role'] !== 'zone_admin')
          <div class="fg">
            <label>Target Audience</label>
            <select name="target_type" id="cTargetType" onchange="syncTargetFields('c')">
              @if($ctx['role'] === 'super_admin')
                <option value="all">All Members (Association-wide)</option>
                <option value="district">Specific District</option>
                <option value="meghala">Specific Meghala</option>
                <option value="zone">Specific Zone</option>
              @elseif($ctx['role'] === 'district_admin')
                <option value="district">Entire District ({{ $ctx['scope_label'] }})</option>
                <option value="meghala">Specific Meghala in District</option>
                <option value="zone">Specific Zone in District</option>
              @elseif($ctx['role'] === 'unit_admin')
                <option value="meghala">Entire Meghala ({{ $ctx['scope_label'] }} &amp; Zones)</option>
                <option value="zone">Specific Zone in Meghala</option>
              @endif
            </select>
          </div>
          @else
            <input type="hidden" name="target_type" value="zone">
          @endif

          @if($ctx['role'] === 'super_admin')
          <div class="fg" id="cDistrictWrap" style="display:none;">
            <label>District</label>
            <select name="district_id" id="cDistrictId" onchange="filterMeghalas('c')">
              <option value="">Select District</option>
              @foreach($districts as $d)
                <option value="{{ $d->id }}">{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if(in_array($ctx['role'], ['super_admin', 'district_admin']))
          <div class="fg" id="cMeghalaWrap" style="display:none;">
            <label>Meghala</label>
            <select name="unit_id" id="cUnitId" onchange="filterZones('c')">
              <option value="">Select Meghala</option>
              @foreach($meghalas as $m)
                <option value="{{ $m->id }}" data-district="{{ $m->district_id }}">{{ $m->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if($ctx['role'] !== 'zone_admin')
          <div class="fg" id="cZoneWrap" style="display:none;">
            <label>Zone</label>
            <select name="zone_id" id="cZoneId">
              <option value="">Select Zone</option>
              @foreach($zones as $z)
                <option value="{{ $z->id }}" data-unit="{{ $z->unit_id }}">{{ $z->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          <div class="fg">
            <label>Images (JPG, PNG, WEBP — multiple allowed, click again to add more)</label>
            <input type="file" id="cImagesInput" name="images[]" multiple accept="image/jpeg,image/png,image/webp" onchange="appendImages('c', this)">
            <div id="cImagesList" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;"></div>
          </div>
          <div class="fg">
            <label>PDF Document (single PDF, max 10 MB)</label>
            <input type="file" name="pdf" accept="application/pdf">
          </div>
          <div class="fg">
            <label>Video (MP4, WEBM, MOV — max 2 MB)</label>
            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" onchange="checkVideoSize(this)">
          </div>
          <div class="fg">
            <label>External Video URLs (optional, one URL per line)</label>
            <textarea name="video_urls" rows="2" placeholder="https://example.com/video.mp4"></textarea>
          </div>
          <div class="fg">
            <label>Video Thumbnail Image (optional, JPG/PNG/WEBP — max 2 MB)</label>
            <input type="file" name="video_thumbnail" accept="image/jpeg,image/png,image/webp">
          </div>
          <div class="fg">
            <label>Status</label>
            <select name="is_active">
              <option value="1">Published (visible to target members)</option>
              <option value="0">Draft (hidden)</option>
            </select>
          </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('createAnnM')">Cancel</button>
        <button type="submit" class="btn bp">Save Announcement</button>
      </div>
    </form>
  </div>
</div>

{{-- EDIT MODAL --}}
<div class="mo" id="editAnnM">
  <div class="md" style="width:640px;max-width:95vw;">
    <div class="mh">
      <span class="mt2">Edit Announcement</span>
      <div class="mc3" onclick="cm('editAnnM')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST" action="{{ route($ctx['routePrefix'] . 'announcements.update') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="id" id="eId">
      <div class="fgrid c1">
          <div class="fg">
            <label>Title <span style="color:#f87171">*</span></label>
            <input type="text" name="title" id="eTitle" required maxlength="255">
          </div>
          <div class="fg">
            <label>Description</label>
            <textarea name="description" id="eDescription" rows="4"></textarea>
          </div>

          @if($ctx['role'] !== 'zone_admin')
          <div class="fg">
            <label>Target Audience</label>
            <select name="target_type" id="eTargetType" onchange="syncTargetFields('e')">
              @if($ctx['role'] === 'super_admin')
                <option value="all">All Members (Association-wide)</option>
                <option value="district">Specific District</option>
                <option value="meghala">Specific Meghala</option>
                <option value="zone">Specific Zone</option>
              @elseif($ctx['role'] === 'district_admin')
                <option value="district">Entire District ({{ $ctx['scope_label'] }})</option>
                <option value="meghala">Specific Meghala in District</option>
                <option value="zone">Specific Zone in District</option>
              @elseif($ctx['role'] === 'unit_admin')
                <option value="meghala">Entire Meghala ({{ $ctx['scope_label'] }} &amp; Zones)</option>
                <option value="zone">Specific Zone in Meghala</option>
              @endif
            </select>
          </div>
          @else
            <input type="hidden" name="target_type" value="zone">
          @endif

          @if($ctx['role'] === 'super_admin')
          <div class="fg" id="eDistrictWrap" style="display:none;">
            <label>District</label>
            <select name="district_id" id="eDistrictId" onchange="filterMeghalas('e')">
              <option value="">Select District</option>
              @foreach($districts as $d)
                <option value="{{ $d->id }}">{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if(in_array($ctx['role'], ['super_admin', 'district_admin']))
          <div class="fg" id="eMeghalaWrap" style="display:none;">
            <label>Meghala</label>
            <select name="unit_id" id="eUnitId" onchange="filterZones('e')">
              <option value="">Select Meghala</option>
              @foreach($meghalas as $m)
                <option value="{{ $m->id }}" data-district="{{ $m->district_id }}">{{ $m->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if($ctx['role'] !== 'zone_admin')
          <div class="fg" id="eZoneWrap" style="display:none;">
            <label>Zone</label>
            <select name="zone_id" id="eZoneId">
              <option value="">Select Zone</option>
              @foreach($zones as $z)
                <option value="{{ $z->id }}" data-unit="{{ $z->unit_id }}">{{ $z->name }}</option>
              @endforeach
            </select>
          </div>
          @endif

          <div class="fg" id="eExistingMedia"></div>

          <div class="fg">
            <label>Add More Images (multiple allowed, click again to add more)</label>
            <input type="file" id="eImagesInput" name="images[]" multiple accept="image/jpeg,image/png,image/webp" onchange="appendImages('e', this)">
            <div id="eImagesList" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;"></div>
          </div>
          <div class="fg">
            <label>Add PDF Document (single PDF, max 10 MB)</label>
            <input type="file" name="pdf" accept="application/pdf">
          </div>
          <div class="fg">
            <label>Add Video (MP4, WEBM, MOV — max 2 MB)</label>
            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" onchange="checkVideoSize(this)">
          </div>
          <div class="fg">
            <label>Add External Video URLs (one per line)</label>
            <textarea name="video_urls" rows="2"></textarea>
          </div>
          <div class="fg">
            <label>Video Thumbnail Image (optional, JPG/PNG/WEBP — max 2 MB)</label>
            <input type="file" name="video_thumbnail" accept="image/jpeg,image/png,image/webp">
          </div>
          <div class="fg">
            <label>Status</label>
            <select name="is_active" id="eIsActive">
              <option value="1">Published</option>
              <option value="0">Draft</option>
            </select>
          </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editAnnM')">Cancel</button>
        <button type="submit" class="btn bp">Update Announcement</button>
      </div>
    </form>
  </div>
</div>

{{-- PREVIEW MODAL --}}
<div class="mo" id="previewAnnM">
  <div class="md" style="width:720px;max-width:95vw;">
    <div class="mh">
      <span class="mt2" id="pTitle">Announcement Preview</span>
      <div class="mc3" onclick="cm('previewAnnM')"><i class="fas fa-times"></i></div>
    </div>
    <div id="pBody" style="padding:18px 20px;"></div>
    <div class="ff">
      <button type="button" class="btn bo" onclick="cm('previewAnnM')">Close</button>
    </div>
  </div>
</div>

<script>
const imageBuffers = { c: new DataTransfer(), e: new DataTransfer() };

function appendImages(p, input) {
  const buf = imageBuffers[p];
  Array.from(input.files).forEach(file => {
    const exists = Array.from(buf.files).some(f => f.name === file.name && f.size === file.size);
    if (!exists) buf.items.add(file);
  });
  input.files = buf.files;
  renderImageChips(p);
}

function removeBufferedImage(p, index) {
  const oldFiles = Array.from(imageBuffers[p].files);
  const next = new DataTransfer();
  oldFiles.forEach((f, i) => { if (i !== index) next.items.add(f); });
  imageBuffers[p] = next;
  document.getElementById(p + 'ImagesInput').files = next.files;
  renderImageChips(p);
}

function renderImageChips(p) {
  const wrap = document.getElementById(p + 'ImagesList');
  if (!wrap) return;
  wrap.innerHTML = Array.from(imageBuffers[p].files).map((f, i) =>
    `<span style="display:inline-flex;align-items:center;gap:6px;padding:3px 8px;border-radius:6px;background:rgba(59,130,246,.12);color:#2563eb;font-size:12px;">
      🖼️ ${f.name}
      <button type="button" onclick="removeBufferedImage('${p}', ${i})" style="border:none;background:none;color:#dc2626;cursor:pointer;font-weight:700;padding:0;">&times;</button>
    </span>`
  ).join('');
}

function checkVideoSize(input) {
  if (input.files && input.files[0] && input.files[0].size > 2 * 1024 * 1024) {
    alert('Video must be 2 MB or smaller.');
    input.value = '';
  }
}

function openCreateAnnouncement() {
  imageBuffers.c = new DataTransfer();
  const cIn = document.getElementById('cImagesInput');
  if (cIn) cIn.value = '';
  renderImageChips('c');
  syncTargetFields('c');
  om('createAnnM');
}

function syncTargetFields(p) {
  const typeEl = document.getElementById(p + 'TargetType');
  if (!typeEl) return;
  const val = typeEl.value;
  const dWrap = document.getElementById(p + 'DistrictWrap');
  const mWrap = document.getElementById(p + 'MeghalaWrap');
  const zWrap = document.getElementById(p + 'ZoneWrap');

  if (dWrap) dWrap.style.display = (val === 'district' || val === 'meghala' || val === 'zone') ? '' : 'none';
  if (mWrap) mWrap.style.display = (val === 'meghala' || val === 'zone') ? '' : 'none';
  if (zWrap) zWrap.style.display = (val === 'zone') ? '' : 'none';
}

function filterMeghalas(p) {
  const dEl = document.getElementById(p + 'DistrictId');
  const uEl = document.getElementById(p + 'UnitId');
  if (!dEl || !uEl) return;
  const dId = dEl.value;
  Array.from(uEl.options).forEach(opt => {
    if (!opt.value) return;
    opt.style.display = (!dId || opt.dataset.district === dId) ? '' : 'none';
  });
}

function filterZones(p) {
  const uEl = document.getElementById(p + 'UnitId');
  const zEl = document.getElementById(p + 'ZoneId');
  if (!uEl || !zEl) return;
  const uId = uEl.value;
  Array.from(zEl.options).forEach(opt => {
    if (!opt.value) return;
    opt.style.display = (!uId || opt.dataset.unit === uId) ? '' : 'none';
  });
}

function editAnnouncement(item) {
  document.getElementById('eId').value = item.id;
  document.getElementById('eTitle').value = item.title || '';
  document.getElementById('eDescription').value = item.description || '';
  document.getElementById('eIsActive').value = item.is_active || '1';

  const tEl = document.getElementById('eTargetType');
  if (tEl) {
    tEl.value = item.target_type || tEl.options[0].value;
    syncTargetFields('e');
  }
  const dEl = document.getElementById('eDistrictId');
  if (dEl) dEl.value = item.district_id || '';
  const uEl = document.getElementById('eUnitId');
  if (uEl) uEl.value = item.unit_id || '';
  const zEl = document.getElementById('eZoneId');
  if (zEl) zEl.value = item.zone_id || '';

  let html = '';
  if ((item.images && item.images.length) || (item.pdfs && item.pdfs.length) || (item.videos && item.videos.length)) {
    html += '<label>Existing Attachments</label><div style="display:flex;flex-direction:column;gap:8px;font-size:12px;">';
    (item.images || []).forEach(img => {
      html += `<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 10px;border:1px solid var(--border);border-radius:8px;background:rgba(0,0,0,.02);">
        <div style="display:flex;align-items:center;gap:10px;">
          <a href="${img.url}" target="_blank"><img src="${img.url}" alt="Image" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid var(--border);"></a>
          <a href="${img.url}" target="_blank" style="color:#2563eb;font-weight:600;text-decoration:none;">View Image</a>
        </div>
        <span style="display:inline-flex;align-items:center;gap:6px;color:#dc2626;font-weight:600;">
          <input type="checkbox" name="remove_images[]" value="${img.path}" style="width:auto;height:auto;margin:0;cursor:pointer;"> Remove
        </span>
      </div>`;
    });
    (item.pdfs || []).forEach(pdf => {
      html += `<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 10px;border:1px solid var(--border);border-radius:8px;background:rgba(0,0,0,.02);">
        <a href="${pdf.url}" target="_blank" style="color:#2563eb;font-weight:600;text-decoration:none;">📄 ${pdf.name}</a>
        <span style="display:inline-flex;align-items:center;gap:6px;color:#dc2626;font-weight:600;">
          <input type="checkbox" name="remove_pdfs[]" value="${pdf.path}" style="width:auto;height:auto;margin:0;cursor:pointer;"> Remove
        </span>
      </div>`;
    });
    (item.videos || []).forEach(vid => {
      html += `<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 10px;border:1px solid var(--border);border-radius:8px;background:rgba(0,0,0,.02);">
        <a href="${vid.url}" target="_blank" style="color:#2563eb;font-weight:600;text-decoration:none;">🎬 ${vid.title}</a>
        <span style="display:inline-flex;align-items:center;gap:6px;color:#dc2626;font-weight:600;">
          <input type="checkbox" name="remove_videos[]" value="${vid.path}" style="width:auto;height:auto;margin:0;cursor:pointer;"> Remove
        </span>
      </div>`;
    });
    html += '</div>';
  }
  document.getElementById('eExistingMedia').innerHTML = html;
  om('editAnnM');
}

function previewAnnouncement(item) {
  document.getElementById('pTitle').textContent = item.title;
  let html = `<div style="font-size:12px;color:var(--text-dim);margin-bottom:10px;">Scope: <strong>${item.scope_text}</strong> &bull; ${item.published_at}</div>`;
  html += `<p style="white-space:pre-line;margin-bottom:16px;">${item.description || ''}</p>`;

  if (item.images && item.images.length) {
    html += '<div style="font-weight:600;margin-bottom:6px;">Images</div><div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;">';
    item.images.forEach(img => {
      html += `<a href="${img.url}" target="_blank"><img src="${img.url}" style="width:120px;height:90px;object-fit:cover;border-radius:6px;border:1px solid var(--border);"></a>`;
    });
    html += '</div>';
  }

  if (item.pdfs && item.pdfs.length) {
    html += '<div style="font-weight:600;margin-bottom:6px;">PDF Documents</div><ul style="margin:0 0 14px 18px;">';
    item.pdfs.forEach(pdf => {
      html += `<li><a href="${pdf.url}" target="_blank">${pdf.name}</a> (<a href="${pdf.url}" download>Download</a>)</li>`;
    });
    html += '</ul>';
  }

  if (item.videos && item.videos.length) {
    html += '<div style="font-weight:600;margin-bottom:6px;">Videos</div><div style="display:flex;flex-direction:column;gap:10px;">';
    item.videos.forEach(vid => {
      html += `<div><div style="font-size:12px;margin-bottom:4px;">${vid.title}</div><video controls ${vid.thumbnail_url ? `poster="${vid.thumbnail_url}"` : ''} style="width:100%;max-height:260px;border-radius:6px;" src="${vid.url}"></video></div>`;
    });
    html += '</div>';
  }

  document.getElementById('pBody').innerHTML = html;
  om('previewAnnM');
}
</script>

@endsection
