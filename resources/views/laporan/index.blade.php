@extends('layouts.grain')
@section('title', __('Laporan & Rekap'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Laporan & Rekap') }}</div>
</div>

<ul class="nav nav-pills mb-4">
  <li class="nav-item"><a class="nav-link active" href="{{ route('laporan.index') }}">{{ __('Rekap Umum') }}</a></li>
  <li class="nav-item"><a class="nav-link" href="{{ route('laporan.attendance-leave') }}">{{ __('Absensi & Cuti') }}</a></li>
  <li class="nav-item"><a class="nav-link" href="{{ route('laporan.payroll') }}">{{ __('Payroll Summary') }}</a></li>
  <li class="nav-item"><a class="nav-link" href="{{ route('laporan.headcount') }}">{{ __('Headcount') }}</a></li>
  <li class="nav-item"><a class="nav-link" href="{{ route('laporan.analytics') }}">{{ __('HR Analytics') }}</a></li>
  <li class="nav-item"><a class="nav-link" href="{{ route('laporan.report-builder') }}">{{ __('Report Builder') }}</a></li>
</ul>

{{-- ── Filter Periode ── --}}
<div class="card mb-4">
  <div class="card-header font-weight-bold">{{ __('Filter Periode') }}</div>
  <div class="card-body">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-auto mb-0">
        <label class="small font-weight-bold">{{ __('Bulan') }}</label>
        <select name="bulan" class="form-control form-control-sm">
          @foreach(range(1,12) as $m)
            <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
              {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-auto mb-0">
        <label class="small font-weight-bold">{{ __('Tahun') }}</label>
        <select name="tahun" class="form-control form-control-sm">
          @foreach(range(now()->year, now()->year - 4) as $y)
            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-auto mb-0">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Tampilkan') }}</button>
        <a href="{{ route('laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
           class="btn btn-outline-danger btn-sm ml-1">
          <i class="gd-file mr-1"></i> {{ __('Download PDF') }}
        </a>
      </div>
    </form>
  </div>
</div>

@php
  $periodLabel = \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y');
@endphp

<h5 class="mb-3 text-muted">{{ __('Periode:') }} <strong class="text-dark">{{ $periodLabel }}</strong></h5>

{{-- ── Summary Cards ── --}}
<div class="row mb-4">
  <div class="col-md-4 mb-3">
    <div class="card border-left-primary h-100" style="border-left:4px solid #0F2A4A">
      <div class="card-body">
        <div class="small text-muted font-weight-bold mb-1">{{ __('Reimbursement') }}</div>
        <div class="h4 mb-0 font-weight-bold">{{ __(':total pengajuan', ['total' => $stats['reimb']['total']]) }}</div>
        <div class="small text-success">{{ $stats['reimb']['approved'] }} disetujui &mdash; Rp {{ number_format($stats['reimb']['amount'],0,',','.') }}</div>
        <div class="small text-warning">{{ __(':pending menunggu', ['pending' => $stats['reimb']['pending']]) }}</div>
        <div class="small text-danger">{{ __(':rejected ditolak', ['rejected' => $stats['reimb']['rejected']]) }}</div>
      </div>
    </div>
  </div>
  <div class="col-md-4 mb-3">
    <div class="card h-100" style="border-left:4px solid #2e6da4">
      <div class="card-body">
        <div class="small text-muted font-weight-bold mb-1">{{ __('Perjalanan Dinas') }}</div>
        <div class="h4 mb-0 font-weight-bold">{{ __(':total pengajuan', ['total' => $stats['perdin']['total']]) }}</div>
        <div class="small text-success">{{ $stats['perdin']['approved'] }} disetujui &mdash; Rp {{ number_format($stats['perdin']['amount'],0,',','.') }}</div>
        <div class="small text-warning">{{ __(':pending menunggu', ['pending' => $stats['perdin']['pending']]) }}</div>
        <div class="small text-danger">{{ __(':rejected ditolak', ['rejected' => $stats['perdin']['rejected']]) }}</div>
      </div>
    </div>
  </div>
  <div class="col-md-4 mb-3">
    <div class="card h-100" style="border-left:4px solid #e8a020">
      <div class="card-body">
        <div class="small text-muted font-weight-bold mb-1">{{ __('Pengaduan (Whistleblower)') }}</div>
        <div class="h4 mb-0 font-weight-bold">{{ __(':total laporan', ['total' => $stats['wb']['total']]) }}</div>
        <div class="small text-danger">{{ __(':new belum ditangani', ['new' => $stats['wb']['new']]) }}</div>
        <div class="small text-success">{{ __(':resolved selesai', ['resolved' => $stats['wb']['resolved']]) }}</div>
        <div class="small text-muted">{!! __('&nbsp;') !!}</div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  {{-- Reimbursement per karyawan --}}
  <div class="col-md-6 mb-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="font-weight-bold">{{ __('Rekap Reimbursement per Karyawan') }}</span>
        <a href="{{ route('laporan.export.reimb', ['month' => $bulan, 'year' => $tahun]) }}"
           class="btn btn-xs btn-outline-success">
          <i class="gd-download mr-1"></i> {{ __('Excel') }}
        </a>
      </div>
      <div class="card-body p-0">
        @if($stats['reimb']['per_user']->isEmpty())
          <p class="text-center text-muted py-4">{{ __('Tidak ada data disetujui periode ini.') }}</p>
        @else
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr><th>{{ __('Karyawan') }}</th><th class="text-center">{{ __('Pengajuan') }}</th><th class="text-right">{{ __('Total Klaim') }}</th></tr>
          </thead>
          <tbody>
            @foreach($stats['reimb']['per_user'] as $row)
            <tr>
              <td>{{ $row['name'] }}</td>
              <td class="text-center">{{ $row['count'] }}</td>
              <td class="text-right">Rp {{ number_format($row['total'],0,',','.') }}</td>
            </tr>
            @endforeach
          </tbody>
          <tfoot class="table-light font-weight-bold">
            <tr>
              <td>{{ __('Total') }}</td>
              <td class="text-center">{{ $stats['reimb']['approved'] }}</td>
              <td class="text-right">Rp {{ number_format($stats['reimb']['amount'],0,',','.') }}</td>
            </tr>
          </tfoot>
        </table>
        @endif
      </div>
    </div>
  </div>

  {{-- Perdin per karyawan --}}
  <div class="col-md-6 mb-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="font-weight-bold">{{ __('Rekap Perdin per Karyawan') }}</span>
        <a href="{{ route('laporan.export.perdin', ['month' => $bulan, 'year' => $tahun]) }}"
           class="btn btn-xs btn-outline-success">
          <i class="gd-download mr-1"></i> {{ __('Excel') }}
        </a>
      </div>
      <div class="card-body p-0">
        @if($stats['perdin']['per_user']->isEmpty())
          <p class="text-center text-muted py-4">{{ __('Tidak ada data disetujui periode ini.') }}</p>
        @else
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr><th>{{ __('Karyawan') }}</th><th class="text-center">{{ __('Pengajuan') }}</th><th class="text-right">{{ __('Total Budget') }}</th></tr>
          </thead>
          <tbody>
            @foreach($stats['perdin']['per_user'] as $row)
            <tr>
              <td>{{ $row['name'] }}</td>
              <td class="text-center">{{ $row['count'] }}</td>
              <td class="text-right">Rp {{ number_format($row['total'],0,',','.') }}</td>
            </tr>
            @endforeach
          </tbody>
          <tfoot class="table-light font-weight-bold">
            <tr>
              <td>{{ __('Total') }}</td>
              <td class="text-center">{{ $stats['perdin']['approved'] }}</td>
              <td class="text-right">Rp {{ number_format($stats['perdin']['amount'],0,',','.') }}</td>
            </tr>
          </tfoot>
        </table>
        @endif
      </div>
    </div>
  </div>
</div>

{{-- Reimbursement dibayarkan pada periode gaji ini --}}
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span class="font-weight-bold">{{ __('Reimbursement Dibayarkan pada Periode Gaji :periodLabel', ['periodLabel' => $periodLabel]) }}</span>
    <a href="{{ route('laporan.export.reimb', ['by' => 'payment', 'month' => $bulan, 'year' => $tahun]) }}"
       class="btn btn-xs btn-outline-success">
      <i class="gd-download mr-1"></i> {{ __('Excel') }}
    </a>
  </div>
  <div class="card-body p-0">
    <small class="text-muted d-block px-3 pt-3">
      {{ __('Klaim yang admin tetapkan periode pembayarannya (saat approve) ke bulan ini — dipakai untuk rekap payroll, terpisah dari tanggal pengajuan klaim.') }}
    </small>
    @if($stats['reimb']['by_payment_period']['per_user']->isEmpty())
      <p class="text-center text-muted py-4">{{ __('Tidak ada klaim yang jatuh tempo dibayar pada periode ini.') }}</p>
    @else
    <table class="table table-sm mb-0 mt-2">
      <thead class="thead-light">
        <tr><th>{{ __('Karyawan') }}</th><th class="text-center">{{ __('Klaim') }}</th><th class="text-right">{{ __('Total Dibayarkan') }}</th></tr>
      </thead>
      <tbody>
        @foreach($stats['reimb']['by_payment_period']['per_user'] as $row)
        <tr>
          <td>{{ $row['name'] }}</td>
          <td class="text-center">{{ $row['count'] }}</td>
          <td class="text-right">Rp {{ number_format($row['total'],0,',','.') }}</td>
        </tr>
        @endforeach
      </tbody>
      <tfoot class="table-light font-weight-bold">
        <tr>
          <td>{{ __('Total') }}</td>
          <td class="text-center">{{ $stats['reimb']['by_payment_period']['count'] }}</td>
          <td class="text-right">Rp {{ number_format($stats['reimb']['by_payment_period']['amount'],0,',','.') }}</td>
        </tr>
      </tfoot>
    </table>
    @endif
  </div>
</div>

{{-- Kontrak karyawan --}}
@if($stats['karyawan']['expired']->isNotEmpty() || $stats['karyawan']['expiring']->isNotEmpty())
<div class="card mb-4">
  <div class="card-header font-weight-bold">{{ __('Status Kontrak Karyawan') }}</div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead class="thead-light">
        <tr><th>{{ __('Nama') }}</th><th>{{ __('Departemen') }}</th><th>{{ __('Tgl Kontrak Berakhir') }}</th><th>{{ __('Status') }}</th></tr>
      </thead>
      <tbody>
        @foreach($stats['karyawan']['expired'] as $e)
        <tr class="table-danger">
          <td>{{ $e->name }}</td>
          <td>{{ $e->department?->name ?? '-' }}</td>
          <td>{{ $e->contract_end_date->format('d M Y') }}</td>
          <td><span class="badge badge-danger">{{ __('Sudah Berakhir') }}</span></td>
        </tr>
        @endforeach
        @foreach($stats['karyawan']['expiring'] as $e)
        <tr class="table-warning">
          <td>{{ $e->name }}</td>
          <td>{{ $e->department?->name ?? '-' }}</td>
          <td>{{ $e->contract_end_date->format('d M Y') }}</td>
          <td><span class="badge badge-warning">{{ now()->diffInDays($e->contract_end_date) }} hari lagi</span></td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- ── Export Semua Data ── --}}
<div class="card mb-4">
  <div class="card-header font-weight-bold">{{ __('Export Data') }}</div>
  <div class="card-body">
    <div class="d-flex flex-wrap" style="gap:.5rem">
      <a href="{{ route('laporan.export.karyawan') }}" class="btn btn-outline-primary">
        <i class="gd-user mr-1"></i> {{ __('Export Karyawan (Excel)') }}
      </a>
      <a href="{{ route('laporan.export.reimb', ['month' => $bulan, 'year' => $tahun]) }}"
         class="btn btn-outline-primary">
        <i class="gd-file mr-1"></i> {{ __('Export Reimbursement Bulan Ini (Excel)') }}
      </a>
      <a href="{{ route('laporan.export.perdin', ['month' => $bulan, 'year' => $tahun]) }}"
         class="btn btn-outline-primary">
        <i class="gd-file mr-1"></i> {{ __('Export Perdin Bulan Ini (Excel)') }}
      </a>
      <a href="{{ route('laporan.export.reimb') }}" class="btn btn-outline-secondary">
        {{ __('Export Semua Reimbursement') }}
      </a>
      <a href="{{ route('laporan.export.perdin') }}" class="btn btn-outline-secondary">
        {{ __('Export Semua Perdin') }}
      </a>
    </div>
  </div>
</div>

@endsection
