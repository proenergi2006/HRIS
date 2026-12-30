@extends('layouts.grain')
@section('title', __('Rekap Absensi'))

@section('content')
@include('components.notification')

@php
  $monthNames = ['',__('Januari'),__('Februari'),__('Maret'),__('April'),__('Mei'),__('Juni'),__('Juli'),__('Agustus'),__('September'),__('Oktober'),__('November'),__('Desember')];
  $dowLabel   = array_merge([''], array_map(fn ($n) => \Carbon\Carbon::create(2024, 1, $n)->translatedFormat('D'), range(1, 7)));

  $totalHadir = $totalTelat = $totalIzin = $totalAlpha = 0;
  foreach ($employees as $emp) {
    foreach ($records->get($emp->id, collect()) as $r) {
      if ($r->status === 'hadir')                          $totalHadir++;
      elseif ($r->status === 'telat')                    { $totalHadir++; $totalTelat++; }
      elseif (in_array($r->status, ['izin','sakit','cuti'])) $totalIzin++;
      elseif ($r->status === 'alpha')                      $totalAlpha++;
    }
  }

  // Warna diambil dari palet tema (.alert-* / .badge-* di graindashboard.css) agar seragam dgn seluruh app
  $cellBg  = [
    'hadir'  => '#cef8f1', 'telat' => '#fef7d8', 'izin'  => '#dadbfc',
    'sakit'  => '#d4dffc', 'cuti'  => '#cdf7fd', 'alpha' => '#fcdede',
    'libur'  => '#f2f2f2',
  ];
  $cellFg  = [
    'hadir'  => '#067260', 'telat' => '#836f1f', 'izin'  => '#25287c',
    'sakit'  => '#14307d', 'cuti'  => '#047080', 'alpha' => '#7c2f2f',
    'libur'  => '#adb5bd',
  ];
  $cellLbl = [
    'hadir'=>'H','telat'=>'T','izin'=>'I','sakit'=>'S','cuti'=>'C','alpha'=>'A','libur'=>'–',
  ];
@endphp

<nav class="d-none d-md-block" aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Rekap Absensi') }}</li>
  </ol>
</nav>

{{-- Page header --}}
<div class="mb-3 d-flex justify-content-between align-items-start flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Rekap Absensi') }}</div>
    <small class="text-muted">{{ $monthNames[$month] }} {{ $year }}</small>
  </div>
  <div class="d-flex" style="gap:.5rem">
    <a href="{{ route('hr.attendance.create', ['company_id' => $companyId]) }}" class="btn btn-primary btn-sm">
      <i class="gd-plus mr-1"></i> {{ __('Input Absensi') }}
    </a>
    <a href="{{ route('hr.attendance.autofill') }}" class="btn btn-outline-secondary btn-sm"><i class="gd-reload mr-1"></i>{{ __('Isi Otomatis') }}</a>
    <a href="{{ route('hr.attendance.import.form') }}" class="btn btn-outline-secondary btn-sm">
      <i class="gd-upload mr-1"></i> {{ __('Import Mesin') }}
    </a>
  </div>
</div>

{{-- Filter --}}
<div class="card mb-3 shadow-sm">
  <div class="card-body py-3">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Perusahaan') }}</label>
        <select name="company_id" class="form-control form-control-sm">
          @foreach($companies as $c)
            <option value="{{ $c->id }}" {{ $companyId == $c->id ? 'selected' : '' }}>{{ $c->short_name ?? $c->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-auto mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Bulan') }}</label>
        <select name="month" class="form-control form-control-sm">
          @foreach(range(1,12) as $m)
            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ $monthNames[$m] }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-auto mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Tahun') }}</label>
        <select name="year" class="form-control form-control-sm">
          @foreach(range(now()->year + 1, now()->year - 3) as $y)
            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-auto mb-0">
        <button type="submit" class="btn btn-primary btn-sm px-4">{{ __('Tampilkan') }}</button>
      </div>
    </form>
  </div>
</div>

{{-- Export Excel --}}
<div class="card mb-3 shadow-sm">
  <div class="card-body py-3">
    <form method="GET" action="{{ route('hr.attendance.export') }}" class="form-row align-items-end mb-0">
      <div class="col-12 mb-2"><span class="font-weight-bold small"><i class="gd-download mr-1"></i> {{ __('Export Excel (per tanggal)') }}</span></div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Dari') }}</label>
        <input type="date" name="from" class="form-control form-control-sm" value="{{ sprintf('%04d-%02d-01', $year, $month) }}" required>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Sampai') }}</label>
        <input type="date" name="to" class="form-control form-control-sm" value="{{ \Carbon\Carbon::create($year, $month, 1)->endOfMonth()->toDateString() }}" required>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Perusahaan') }}</label>
        <select name="company_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($companies as $c)<option value="{{ $c->id }}" {{ $companyId == $c->id ? 'selected' : '' }}>{{ $c->short_name ?? $c->name }}</option>@endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Cabang') }}</label>
        <select name="branch_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Mesin') }}</label>
        <select name="device_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($devices as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold text-muted">{{ __('Karyawan') }}</label>
        <select name="employee_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-12 mt-2"><button type="submit" class="btn btn-success btn-sm px-4"><i class="gd-download mr-1"></i> {{ __('Download Excel') }}</button></div>
    </form>
  </div>
</div>

@if(!$employees->isEmpty())
{{-- Summary cards --}}
<div class="card mb-3">
  <div class="card-body py-3">
    <div class="row text-center text-md-left">
      <div class="col-6 col-md-3 mb-2 mb-md-0">
        <div class="small text-muted">{{ __('Total hadir') }}</div>
        <div class="h3 mb-0" data-count>{{ $totalHadir }}</div>
        <div class="small text-muted">{{ __('pertemuan kehadiran') }}</div>
      </div>
      <div class="col-6 col-md-3 mb-2 mb-md-0">
        <div class="small text-muted">{{ __('Terlambat') }}</div>
        <div class="h3 mb-0" data-count>{{ $totalTelat }}</div>
        <div class="small text-muted">{{ __('pertemuan terlambat') }}</div>
      </div>
      <div class="col-6 col-md-3">
        <div class="small text-muted">{{ __('Izin / sakit / cuti') }}</div>
        <div class="h3 mb-0" data-count>{{ $totalIzin }}</div>
        <div class="small text-muted">{{ __('pertemuan tidak masuk') }}</div>
      </div>
      <div class="col-6 col-md-3">
        <div class="small text-muted">{{ __('Alpha') }}</div>
        <div class="h3 mb-0 {{ $totalAlpha > 0 ? 'text-danger' : '' }}" data-count>{{ $totalAlpha }}</div>
        <div class="small text-muted">{{ __('pertemuan tanpa keterangan') }}</div>
      </div>
    </div>
  </div>
</div>
@endif

{{-- Main attendance grid --}}
<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
    <span class="font-weight-bold" style="font-size:.95rem">
      <i class="gd-calendar mr-1"></i> {{ $monthNames[$month] }} {{ $year }}
    </span>
    <div>
      <span class="badge badge-success mr-1" style="font-size:.7rem">{{ __('H = Hadir') }}</span>
      <span class="badge badge-warning mr-1" style="font-size:.7rem">{{ __('T = Terlambat') }}</span>
      <span class="badge badge-info mr-1" style="font-size:.7rem">{{ __('I = Izin') }}</span>
      <span class="badge badge-primary mr-1" style="font-size:.7rem">{{ __('S = Sakit') }}</span>
      <span class="badge badge-secondary mr-1" style="font-size:.7rem">{{ __('C = Cuti') }}</span>
      <span class="badge badge-danger" style="font-size:.7rem">{{ __('A = Alpha') }}</span>
    </div>
  </div>

  @if($employees->isEmpty())
    <div class="card-body text-center text-muted py-5">
      <div style="font-size:3rem;opacity:.15">&#128100;</div>
      <div class="mt-2">{{ __('Belum ada karyawan aktif untuk perusahaan ini.') }}</div>
    </div>
  @else
  <div class="p-0" style="overflow-x:auto">
    <table style="border-collapse:collapse;font-size:.73rem;width:100%;min-width:900px">
      {{-- Header hari --}}
      <thead class="thead-light">
        <tr>
          <th style="min-width:150px;padding:6px 10px;text-align:left;border-right:1px solid #dee2e6;position:sticky;left:0;z-index:1;background:#f8f9fa">
            {{ __('Karyawan') }}
          </th>
          @for($d = 1; $d <= $daysInMonth; $d++)
            @php $dow = (int) date('N', mktime(0,0,0,$month,$d,$year)); @endphp
            <th style="padding:4px 2px;text-align:center;min-width:28px;color:{{ $dow >= 6 ? '#ef5b5b' : '#495057' }};border-right:1px solid #dee2e6;font-weight:{{ $dow >= 6 ? '700' : '500' }}">
              {{ $d }}<br><span style="font-size:.62rem;opacity:.75">{{ $dowLabel[$dow] }}</span>
            </th>
          @endfor
          <th style="padding:4px 6px;text-align:center;color:#067260;min-width:34px;border-left:2px solid #dee2e6">H</th>
          <th style="padding:4px 6px;text-align:center;color:#836f1f;min-width:34px">T</th>
          <th style="padding:4px 6px;text-align:center;color:#25287c;min-width:34px">I/S</th>
          <th style="padding:4px 6px;text-align:center;color:#7c2f2f;min-width:34px">A</th>
        </tr>
      </thead>
      <tbody>
        @foreach($employees as $idx => $emp)
        @php
          $empRecs = $records->get($emp->id, collect())->keyBy(fn($r) => $r->date->format('Y-m-d'));
          $hadir = $telat = $izin = $alpha = 0;
          $rowBg = $idx % 2 === 0 ? '#fff' : '#fafbfc';
        @endphp
        <tr style="background:{{ $rowBg }}">
          <td style="padding:6px 10px;border-right:1px solid #e5e9ef;border-bottom:1px solid #e5e9ef;position:sticky;left:0;z-index:1;background:{{ $rowBg }}">
            <div style="font-weight:600;color:#1a2e45;line-height:1.2">{{ $emp->name }}</div>
            <div style="font-size:.68rem;color:#8899aa">{{ $emp->nip ?? $emp->department?->name ?? '' }}</div>
          </td>
          @for($d = 1; $d <= $daysInMonth; $d++)
            @php
              $dateKey = sprintf('%04d-%02d-%02d', $year, $month, $d);
              $dow     = (int) date('N', strtotime($dateKey));
              $rec     = $empRecs[$dateKey] ?? null;
              $st      = $rec?->status ?? ($dow >= 6 ? 'libur' : null);
              if ($st === 'hadir')                             $hadir++;
              elseif ($st === 'telat')                       { $hadir++; $telat++; }
              elseif (in_array($st, ['izin','sakit','cuti'])) $izin++;
              elseif ($st === 'alpha')                         $alpha++;
              $bg  = $cellBg[$st]  ?? ($dow >= 6 ? '#f2f2f2' : 'transparent');
              $fg  = $cellFg[$st]  ?? '#ccc';
              $lbl = $cellLbl[$st] ?? '';
            @endphp
            <td style="text-align:center;padding:0;border-right:1px solid #e5e9ef;border-bottom:1px solid #e5e9ef;background:{{ $bg }}">
              <span style="display:block;padding:5px 2px;font-weight:700;color:{{ $fg }};font-size:.67rem;line-height:1">{{ $lbl }}</span>
            </td>
          @endfor
          {{-- Totals --}}
          <td style="text-align:center;border-left:2px solid #dee2e6;border-bottom:1px solid #e5e9ef;background:#cef8f1;font-weight:700;color:#067260;font-size:.78rem;padding:4px 2px">{{ $hadir }}</td>
          <td style="text-align:center;border-bottom:1px solid #e5e9ef;background:{{ $telat ? '#fef7d8' : 'transparent' }};color:{{ $telat ? '#836f1f' : '#ccc' }};font-size:.78rem;padding:4px 2px">{{ $telat ?: '–' }}</td>
          <td style="text-align:center;border-bottom:1px solid #e5e9ef;background:{{ $izin ? '#dadbfc' : 'transparent' }};color:{{ $izin ? '#25287c' : '#ccc' }};font-size:.78rem;padding:4px 2px">{{ $izin ?: '–' }}</td>
          <td style="text-align:center;border-bottom:1px solid #e5e9ef;background:{{ $alpha ? '#fcdede' : 'transparent' }};color:{{ $alpha ? '#7c2f2f' : '#ccc' }};font-weight:{{ $alpha ? '700' : '400' }};font-size:.78rem;padding:4px 2px">{{ $alpha ?: '–' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
