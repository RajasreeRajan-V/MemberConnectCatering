@extends('layouts.admin')
@section('title', 'Certificate Settings')
@section('page_title', 'Certificate Settings')

@section('content')

  <form method="POST" action="{{ route('admin.certificate-settings.update') }}" enctype="multipart/form-data">
    @csrf

    @if ($errors->any())
      <div style="margin-bottom:16px;padding:12px 16px;background:rgba(239,68,68,0.1);
                  border:1px solid rgba(239,68,68,0.3);border-radius:8px;font-size:12px;color:#f87171;">
        <ul style="margin:0;padding-left:16px;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- 3 SIGNATORIES --}}
    <div class="card">
      <div class="ch" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div class="ct">
          <i class="fas fa-signature"></i>Certificate Signatories (3 People)
        </div>
        <a href="{{ route('admin.certificate-settings.preview') }}" target="_blank" class="bsm" style="background:rgba(79,142,247,0.12);border:1px solid rgba(79,142,247,0.35);color:var(--accent-2);text-decoration:none;">
          <i class="fas fa-file-pdf"></i> PDF Preview
        </a>
      </div>

      <div style="padding:18px 20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
        @foreach ([1 => 'First Signatory', 2 => 'Second Signatory', 3 => 'Third Signatory'] as $idx => $label)
          <div style="padding:16px;background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:10px;">
            <div style="font-size:13px;font-weight:600;color:var(--accent-2);margin-bottom:12px;">
              {{ $label }}
            </div>

            <div class="fg" style="margin-bottom:10px;">
              <label>Name</label>
              <input type="text" name="sign_{{ $idx }}_name" maxlength="120"
                     placeholder="e.g. Rajesh Menon"
                     value="{{ old("sign_{$idx}_name", $setting->{"sign_{$idx}_name"}) }}">
            </div>

            <div class="fg" style="margin-bottom:10px;">
              <label>Designation / Title</label>
              <input type="text" name="sign_{{ $idx }}_title" maxlength="120"
                     placeholder="e.g. State President"
                     value="{{ old("sign_{$idx}_title", $setting->{"sign_{$idx}_title"}) }}">
            </div>

            <div class="fg" style="margin-bottom:10px;">
              <label>Sub-title (optional)</label>
              <input type="text" name="sign_{{ $idx }}_subtitle" maxlength="120"
                     placeholder="e.g. Catero Kerala"
                     value="{{ old("sign_{$idx}_subtitle", $setting->{"sign_{$idx}_subtitle"}) }}">
            </div>

            <div class="fg" style="margin-bottom:10px;">
              <label>Signature Image (PNG with transparent bg recommended)</label>
              <input type="file" name="sign_{{ $idx }}_image" accept="image/png,image/jpeg,image/webp">
            </div>

            @if($setting->{"sign_{$idx}_image"})
              <div style="margin-top:8px;padding:8px 10px;background:#fff;border-radius:6px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <img src="{{ asset('storage/' . $setting->{"sign_{$idx}_image"}) }}" alt="Signature {{ $idx }}" style="height:40px;width:auto;">
                <label style="display:flex;align-items:center;gap:5px;font-size:11px;color:#dc2626;cursor:pointer;margin:0;">
                  <input type="checkbox" name="remove_sign_{{ $idx }}" value="1"> Remove
                </label>
              </div>
            @endif
          </div>
        @endforeach
      </div>

      <div class="ff">
        <button type="submit" class="btn bp">
          <i class="fas fa-save"></i>Save Certificate Settings
        </button>
      </div>
    </div>
  </form>

@endsection
