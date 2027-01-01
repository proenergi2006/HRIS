{{-- Form sertifikasi. Param: $action, $categories, $cert (opsional), $employees (opsional, HR) --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="pp-cert-form">
  @csrf
  @if(isset($cert) && $cert) @method('PUT') @endif
  <div class="form-row">
    @if(!empty($employees) && $employees->count() && !isset($cert))
    <div class="form-group col-md-4"><label class="small">{{ __('Karyawan') }}</label>
      <select name="employee_id" class="form-control form-control-sm" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select></div>
    @endif
    <div class="form-group col-md-4"><label class="small">{{ __('Nama sertifikasi') }}</label>
      <input name="name" class="form-control form-control-sm" maxlength="160" required value="{{ $cert->name ?? '' }}" placeholder="{{ __('mis. BNSP K3 Umum') }}"></div>
    <div class="form-group col-md-3"><label class="small">{{ __('Kategori') }}</label>
      <select name="category" class="form-control form-control-sm">@foreach($categories as $k => $l)<option value="{{ $k }}" @selected(($cert->category ?? 'lainnya') === $k)>{{ __($l) }}</option>@endforeach</select></div>
  </div>
  <div class="form-row">
    <div class="form-group col-md-3"><label class="small">{{ __('Penerbit') }}</label><input name="issuer" class="form-control form-control-sm" maxlength="160" value="{{ $cert->issuer ?? '' }}"></div>
    <div class="form-group col-md-3"><label class="small">{{ __('No. sertifikat') }}</label><input name="credential_no" class="form-control form-control-sm" maxlength="100" value="{{ $cert->credential_no ?? '' }}"></div>
    <div class="form-group col-md-2"><label class="small">{{ __('Terbit') }}</label><input type="date" name="issued_at" class="form-control form-control-sm" value="{{ isset($cert) && $cert?->issued_at ? $cert->issued_at->toDateString() : '' }}"></div>
    <div class="form-group col-md-2"><label class="small">{{ __('Berlaku s/d') }}</label><input type="date" name="expires_at" class="form-control form-control-sm" value="{{ isset($cert) && $cert?->expires_at ? $cert->expires_at->toDateString() : '' }}"></div>
    <div class="form-group col-md-2"><label class="small">{{ __('Berkas (PDF/JPG)') }}</label><input type="file" name="file" class="form-control-file small" accept=".pdf,.jpg,.jpeg,.png"></div>
  </div>
  <button class="btn btn-primary btn-sm">{{ __('Simpan') }}</button>
</form>
