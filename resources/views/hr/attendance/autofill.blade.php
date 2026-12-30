@extends('layouts.grain')
@section('title', __('Isi Otomatis Absensi'))

@section('content')
@include('components.notification')
<div class="mb-3"><a href="{{ route('hr.attendance.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali ke Rekap Absensi') }}</a></div>
<div class="h3 mb-3">{{ __('Isi Otomatis Absensi (Cuti & Alpha)') }}</div>

<div class="alert alert-info py-2 px-3" style="font-size:.85rem">
  <ul class="mb-0 pl-3">
    <li>{{ __('Cuti/sakit/izin yang sudah disetujui diisikan ke absensi untuk hari kerja dalam rentang cuti.') }}</li>
    <li>{{ __('Hari kerja tanpa scan, tanpa cuti, dan tanpa perjalanan dinas yang disetujui dicatat sebagai alpha.') }}</li>
    <li>{{ __('Alpha hanya dibuat untuk tanggal & PT yang sudah ada data scan masuk (tanda data mesin sudah ditarik/diimpor), dan tidak pernah menimpa baris yang sudah ada. Scan yang masuk belakangan otomatis menggantikan alpha otomatis.') }}</li>
    <li>{{ __('Berjalan otomatis tiap hari pukul 03:00 untuk 7 hari terakhir.') }}</li>
  </ul>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form method="POST" action="{{ route('hr.attendance.autofill.run') }}" class="form-row align-items-end">
      @csrf
      <div class="form-group col-md-3"><label class="small font-weight-bold">{{ __('Perusahaan') }}</label>
        <select name="company_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua PT') }}</option>
          @foreach($companies as $c)<option value="{{ $c->id }}" @selected($in['company_id'] == $c->id)>{{ $c->short_name ?? $c->name }}</option>@endforeach
        </select></div>
      <div class="form-group col-md-2"><label class="small font-weight-bold">{{ __('Dari') }}</label><input type="date" name="from" class="form-control form-control-sm" value="{{ $in['from'] }}" required></div>
      <div class="form-group col-md-2"><label class="small font-weight-bold">{{ __('Sampai') }}</label><input type="date" name="to" class="form-control form-control-sm" value="{{ $in['to'] }}" required></div>
      <div class="form-group col-md-5">
        <button name="action" value="preview" class="btn btn-sm btn-outline-secondary">{{ __('Pratinjau') }}</button>
        <button name="action" value="run" class="btn btn-sm btn-primary" onclick="return confirm(@json(__('Isi absensi untuk rentang ini?')))">{{ __('Jalankan') }}</button>
        <button name="action" value="clear" class="btn btn-sm btn-outline-danger" onclick="return confirm(@json(__('Tarik kembali semua alpha otomatis pada rentang ini?')))">{{ __('Tarik kembali alpha otomatis') }}</button>
      </div>
      @if($errors->any())<div class="col-12 text-danger small">{{ $errors->first() }}</div>@endif
    </form>
  </div>
</div>

@if($preview)
<div class="card">
  <div class="card-header">{{ $preview['dry'] ? __('Hasil pratinjau') : __('Hasil') }}</div>
  <div class="card-body">
    <div class="row text-center">
      <div class="col-4"><div class="h4 mb-0">{{ $preview['leave'] }}</div><div class="small text-muted">{{ __('hari cuti/izin/sakit diisi') }}</div></div>
      <div class="col-4"><div class="h4 mb-0">{{ $preview['alpha'] }}</div><div class="small text-muted">{{ __('alpha otomatis') }}</div></div>
      <div class="col-4"><div class="h4 mb-0">{{ $preview['skipped'] }}</div><div class="small text-muted">{{ __('dilewati: data mesin belum ada') }}</div></div>
    </div>
    @if($preview['days'])
      <hr><div class="small text-muted mb-1">{{ __('Alpha per tanggal') }}</div>
      @foreach($preview['days'] as $d => $n)<span class="badge badge-secondary mr-1">{{ \Carbon\Carbon::parse($d)->format('d/m') }}: {{ $n }}</span>@endforeach
    @endif
  </div>
</div>
@endif
@endsection
