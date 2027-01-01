@extends('layouts.grain')
@section('title', __('Keputusan Kontrak'))

@section('content')
@include('components.notification')
@php $d = $employee->contract_end_date ? (int) today()->diffInDays($employee->contract_end_date, false) : null; @endphp
<div class="mb-3">
  <a class="small" href="{{ route('hr.workspace') }}">&lsaquo; {{ __('Pusat Kerja HR') }}</a>
  <div class="h3 mb-0">{{ __('Keputusan Kontrak') }}</div>
  <small class="text-muted">{{ $employee->name }} · {{ $employee->position?->name }} · {{ $employee->company?->name }}</small>
</div>

<div class="card mb-3" style="max-width:760px"><div class="card-body small">
  <div><strong>{{ __('Status saat ini') }}:</strong> {{ $employee->employment_status === 'probation' ? __('Probation') : ($employee->employment_status === 'permanent' ? __('Karyawan tetap') : __('Kontrak')) }}</div>
  <div><strong>{{ __('Berakhir') }}:</strong> {{ $employee->contract_end_date?->format('d/m/Y') ?? '—' }}@if($d !== null) <span class="{{ $d < 0 ? 'text-danger' : 'text-warning' }}">({{ $d < 0 ? __('lewat :n hari', ['n' => abs($d)]) : __(':n hari lagi', ['n' => $d]) }})</span>@endif</div>
  <div><strong>{{ __('Atasan') }}:</strong> {{ $employee->manager?->name ?? '—' }}</div>
  @if($current)<div><strong>{{ __('Kontrak aktif') }}:</strong> {{ $types[$current->contract_type] ?? $current->contract_type }} {{ $current->number ? '· ' . $current->number : '' }}</div>@endif
</div></div>

<form method="POST" action="{{ route('hr.contract-renewal.store', $employee) }}" class="card" style="max-width:760px" id="crForm">
  @csrf
  <div class="card-body">
    <div class="form-group">
      <label class="font-weight-bold">{{ __('Keputusan') }}</label>
      @foreach(['renew' => __('Perpanjang kontrak'), 'permanent' => __('Angkat menjadi karyawan tetap'), 'terminate' => __('Tidak diperpanjang (mulai clearance)')] as $k => $lbl)
        <div class="custom-control custom-radio"><input type="radio" class="custom-control-input" id="dec_{{ $k }}" name="decision" value="{{ $k }}" @checked(old('decision', 'renew') === $k)><label class="custom-control-label" for="dec_{{ $k }}">{{ $lbl }}</label></div>
      @endforeach
    </div>
    <div data-cr-show="renew">
      <div class="form-row">
        <div class="form-group col-md-4"><label class="small">{{ __('Berakhir pada') }}</label><input type="date" name="new_end_date" class="form-control form-control-sm" value="{{ old('new_end_date', $employee->contract_end_date?->copy()->addYear()->toDateString()) }}">
          @error('new_end_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label class="small">{{ __('Jenis kontrak') }}</label><select name="contract_type" class="form-control form-control-sm">@foreach($types as $k => $l)<option value="{{ $k }}" @selected(old('contract_type', 'pkwt') === $k)>{{ $l }}</option>@endforeach</select></div>
      </div>
    </div>
    <div class="form-row" data-cr-show="renew,permanent">
      <div class="form-group col-md-6"><label class="small">{{ __('No. kontrak (opsional)') }}</label><input name="number" class="form-control form-control-sm" maxlength="100" value="{{ old('number') }}"></div>
      <div class="form-group col-md-6"><label class="small">{{ __('Terbitkan surat dari template (opsional)') }}</label>
        <select name="template_id" class="form-control form-control-sm"><option value="">— {{ __('tanpa surat') }} —</option>@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select></div>
    </div>
    <div class="form-group"><label class="small">{{ __('Catatan') }}</label><textarea name="notes" rows="2" class="form-control form-control-sm" maxlength="1000">{{ old('notes') }}</textarea></div>
    <div class="small text-muted mb-2" data-cr-show="terminate">{{ __('Karyawan tetap aktif sampai hari terakhir. Checklist clearance dibuat dan HR serta atasan dikabari.') }}</div>
    <button class="btn btn-primary" onclick="return confirm('{{ __('Simpan keputusan kontrak ini?') }}')">{{ __('Simpan keputusan') }}</button>
    <a class="btn btn-link" href="{{ route('hr.workspace') }}">{{ __('Batal') }}</a>
  </div>
</form>
@endsection

@section('scripts')
<script>
(function () {
  var f = document.getElementById('crForm');
  function sync() {
    var v = (f.querySelector('input[name=decision]:checked') || {}).value;
    f.querySelectorAll('[data-cr-show]').forEach(function (el) { el.style.display = el.getAttribute('data-cr-show').split(',').indexOf(v) >= 0 ? '' : 'none'; });
  }
  f.addEventListener('change', sync); sync();
})();
</script>
@endsection
