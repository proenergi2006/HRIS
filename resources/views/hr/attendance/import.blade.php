@extends('layouts.grain')
@section('title', __('Import Absensi dari Mesin'))

@section('content')
@include('components.notification')

<nav class="d-none d-md-block" aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hr.attendance.index') }}">{{ __('Rekap Absensi') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Import') }}</li>
  </ol>
</nav>

<div class="mb-3">
  <div class="h3 mb-0">{{ __('Import Absensi dari Mesin') }}</div>
</div>

<div class="row">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header font-weight-bold">{{ __('Upload File dari Mesin Absensi') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('hr.attendance.import') }}" enctype="multipart/form-data">
          @csrf

          <div class="form-group">
            <label class="font-weight-bold">{{ __('Perusahaan') }} <span class="text-danger">*</span></label>
            <select name="company_id" class="form-control @error('company_id') is-invalid @enderror" required>
              @foreach($companies as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-row">
            <div class="form-group col">
              <label class="font-weight-bold">{{ __('Bulan') }} <span class="text-danger">*</span></label>
              <select name="month" class="form-control" required>
                @foreach(range(1,12) as $m)
                  <option value="{{ $m }}" {{ now()->month == $m ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="form-group col">
              <label class="font-weight-bold">{{ __('Tahun') }} <span class="text-danger">*</span></label>
              <select name="year" class="form-control" required>
                @foreach(range(now()->year, now()->year - 2) as $y)
                  <option value="{{ $y }}" {{ now()->year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold">{{ __('File Absensi') }} <span class="text-danger">*</span></label>
            <div class="custom-file">
              <input type="file" name="file" id="importFile" class="custom-file-input" accept=".txt,.dat,.csv" required>
              <label class="custom-file-label" for="importFile">{{ __('Pilih file') }}</label>
            </div>
            <small class="form-text text-muted">{{ __('Format: .txt / .dat / .csv dari mesin Solution X606-s / X601') }}</small>
          </div>

          <button type="submit" class="btn btn-primary">{{ __('Import') }}</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-header font-weight-bold">{{ __('Cara Export dari Mesin Solution') }}</div>
      <div class="card-body">
        <ol class="small mb-0" style="line-height:2">
          <li>{{ __('Login ke software mesin Solution (USB / Ethernet)') }}</li>
          <li>{{ __('Pilih menu') }} <strong>{{ __('Laporan → Data Absensi') }}</strong></li>
          <li>{{ __('Pilih rentang tanggal sesuai bulan yang diinginkan') }}</li>
          <li>{{ __('Klik') }} <strong>{{ __('Export') }}</strong> {{ __('→ pilih format') }} <strong>{{ __('TXT') }}</strong> atau <strong>{{ __('CSV') }}</strong></li>
          <li>{{ __('Upload file hasil export di form ini') }}</li>
        </ol>
        <hr>
        <div class="small text-muted">
          <strong>{{ __('Format file yang didukung:') }}</strong><br>
          <code>{!! __('ID&nbsp;&nbsp;Tanggal&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Waktu&nbsp;&nbsp;&nbsp;&nbsp;Device&nbsp;Status') !!}</code><br>
          <code>{!! __('001&nbsp;2026-07-01&nbsp;&nbsp;08:00:10&nbsp;1&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;0') !!}</code><br>
          <small>{{ __('Status: 0=Check In, 1=Check Out') }}</small>
        </div>
        <hr>
        <p class="small text-muted mb-0">
          <strong>{{ __('Catatan:') }}</strong> {{ __('NIP karyawan di ProPeople harus sama dengan ID karyawan di mesin absensi.') }}
        </p>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card mt-3">
      <div class="card-header font-weight-bold">{{ __('Tarik Langsung dari Mesin (Fingerspot Cloud)') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('hr.attendance.pull') }}">
          @csrf
          <div class="form-group">
            <label class="font-weight-bold">{{ __('Mesin') }} <span class="text-danger">*</span></label>
            <select name="device" class="form-control" required>
              <option value="all">{{ __('Semua mesin aktif') }}</option>
              @foreach($devices as $d)
                <option value="{{ $d->id }}" {{ old('device') == $d->id ? 'selected' : '' }}>{{ $d->name }}{{ $d->branch ? ' — ' . $d->branch->name : '' }} ({{ $d->cloud_id }})</option>
              @endforeach
            </select>
            <small class="text-muted"><a href="{{ route('hr.attendance.devices') }}">{{ __('Kelola mesin') }}</a></small>
          </div>
          <div class="form-row">
            <div class="form-group col">
              <label class="font-weight-bold">{{ __('Dari') }} <span class="text-danger">*</span></label>
              <input type="date" name="start_date" class="form-control" value="{{ old('start_date', now()->subDay()->toDateString()) }}" required>
            </div>
            <div class="form-group col">
              <label class="font-weight-bold">{{ __('Sampai') }} <span class="text-danger">*</span></label>
              <input type="date" name="end_date" class="form-control" value="{{ old('end_date', now()->toDateString()) }}" required>
            </div>
          </div>
          <button type="submit" class="btn btn-outline-primary">{!! __('Tarik &amp; Preview') !!}</button>
          <small class="form-text text-muted">{{ __('Pin mesin dicocokkan ke') }} <em>{{ __('Finger ID') }}</em> {{ __('karyawan. Maksimal 2 hari per tarikan, data tersedia 60 hari ke belakang. Hasil hanya preview, belum disimpan.') }}</small>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('importFile').addEventListener('change', function() {
  this.nextElementSibling.textContent = this.files.length ? this.files[0].name : 'Pilih file';
});
</script>
@endsection
