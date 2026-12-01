@extends('layouts.grain')
@section('title', 'Preview Log Absensi dari Mesin')

@section('content')
@include('components.notification')

@php
  $verifyLabel = [1=>'Sidik Jari', 2=>'Password', 3=>'Kartu', 4=>'Wajah', 6=>'Vein', 7=>'QR'];
  $statusLabel = [
    0=>'Masuk', 1=>'Keluar', 2=>'Istirahat Masuk', 3=>'Istirahat Keluar',
    4=>'Lembur Masuk', 5=>'Lembur Keluar', 6=>'Rapat Masuk', 7=>'Rapat Keluar',
    8=>'Kustom 1', 9=>'Kustom 2',
  ];
@endphp

<nav class="d-none d-md-block" aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hr.attendance.index') }}">Rekap Absensi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hr.attendance.import.form') }}">Import</a></li>
    <li class="breadcrumb-item active">Preview Tarik Mesin</li>
  </ol>
</nav>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">Preview Log dari Mesin</div>
    <small class="text-muted">{{ $deviceName }} &middot; {{ $startDate }} s/d {{ $endDate }}</small>
  </div>
  <a href="{{ route('hr.attendance.import.form') }}" class="btn btn-outline-secondary btn-sm">
    <i class="gd-angle-left mr-1"></i> Kembali
  </a>
</div>

<div class="alert alert-info py-2 small mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <span>Ini baru <strong>preview</strong> — data di bawah <strong>belum disimpan</strong> ke rekap absensi. Pin yang tidak dikenali dilewati.</span>
  @if($rows->isNotEmpty())
  <form method="POST" action="{{ route('hr.attendance.pull.save') }}" onsubmit="return confirm('Simpan scan ini ke Rekap Absensi?')">
    @csrf
    <input type="hidden" name="device" value="{{ $device }}">
    <input type="hidden" name="start_date" value="{{ $startDate }}">
    <input type="hidden" name="end_date" value="{{ $endDate }}">
    <button type="submit" class="btn btn-sm btn-primary"><i class="gd-save mr-1"></i> Simpan ke Rekap</button>
  </form>
  @endif
</div>

<div class="card shadow-sm">
  <div class="card-header font-weight-bold">
    {{ $rows->count() }} record ditemukan
  </div>

  @if($rows->isEmpty())
    <div class="card-body text-center text-muted py-5">
      Tidak ada data absensi dari mesin untuk rentang tanggal ini.
    </div>
  @else
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
      <thead class="thead-light">
        <tr>
          <th>Mesin</th>
          <th>Pin</th>
          <th>Karyawan</th>
          <th>Tanggal &amp; Jam</th>
          <th>Verifikasi</th>
          <th>Status</th>
          <th>Foto</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rows as $row)
        <tr>
          <td>{{ $row['device'] }}</td>
          <td>{{ $row['pin'] }}</td>
          <td>
            @if($row['employee_name'])
              {{ $row['employee_name'] }}
            @else
              <span class="badge badge-warning">Pin tidak dikenali</span>
            @endif
          </td>
          <td>{{ $row['scan_date'] }}</td>
          <td>{{ $verifyLabel[$row['verify']] ?? $row['verify'] }}</td>
          <td>{{ $statusLabel[$row['status_scan']] ?? $row['status_scan'] }}</td>
          <td>
            @if($row['photo_url'])
              <img src="{{ $row['photo_url'] }}" alt="Foto" class="pull-photo-thumb" style="width:36px;height:36px;border-radius:6px;object-fit:cover;cursor:pointer">
            @else
              <span class="text-muted">&ndash;</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection

@push('modals')
<div class="sipro-overlay" id="pullPhotoModal" role="dialog" aria-modal="true" aria-labelledby="pullPhotoTitle">
  <div class="sipro-backdrop" onclick="closeSiproModal('pullPhotoModal')"></div>
  <div class="sipro-dialog" style="max-width:480px;">
    <div class="sipro-header">
      <h5 id="pullPhotoTitle">Foto Scan</h5>
      <button class="sipro-close" onclick="closeSiproModal('pullPhotoModal')" aria-label="Tutup">&times;</button>
    </div>
    <div class="sipro-body text-center">
      <img id="pullPhotoFull" src="" alt="Foto scan" style="max-width:100%;max-height:70vh;border-radius:8px">
    </div>
  </div>
</div>
@endpush

@section('scripts')
<script>
$(function () {
  $(document).on('click', '.pull-photo-thumb', function () {
    $('#pullPhotoFull').attr('src', $(this).attr('src'));
    openSiproModal('pullPhotoModal');
  });
});
</script>
@endsection
