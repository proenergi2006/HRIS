@extends('layouts.grain')
@section('title', __('Hitung Pesangon') . ' — ' . $employee->name)

@section('content')
@include('components.notification')
@php $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.'); @endphp
<div class="mb-3"><a href="{{ route('hr.offboarding.show', $employee) }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali ke clearance') }}</a></div>
<div class="h3 mb-3">{{ __('Hitung Pesangon — :name', ['name' => $employee->name]) }}</div>

<div class="alert alert-warning py-2 px-3" style="font-size:.85rem">
  <i class="gd-alert mr-1"></i>
  {{ __('Perhitungan mengikuti PP 35/2021. Ini alat bantu — hasilnya wajib divalidasi bagian legal sebelum dibayarkan, terutama bila Perjanjian Kerja/PP/PKB menjanjikan manfaat lebih besar (yang lebih menguntungkan karyawan berlaku).') }}
</div>

<div class="row">
  <div class="col-lg-5 mb-3">
    <div class="card">
      <div class="card-header">{{ __('Data perhitungan') }}</div>
      <div class="card-body">
        <form method="GET">
          <div class="form-group"><label class="small">{{ __('Jenis') }}</label>
            <select name="mode" class="form-control form-control-sm" onchange="this.form.submit()">
              <option value="phk" @selected($input['mode']==='phk')>{{ __('PHK / resign / pensiun (karyawan tetap)') }}</option>
              <option value="pkwt" @selected($input['mode']==='pkwt')>{{ __('Kompensasi akhir kontrak PKWT') }}</option>
            </select></div>
          @if($input['mode']==='phk')
          <div class="form-group"><label class="small">{{ __('Alasan berakhirnya hubungan kerja') }}</label>
            <select name="reason" class="form-control form-control-sm">
              @foreach($reasons as $k => $r)<option value="{{ $k }}" @selected($input['reason']===$k)>{{ __($r[0]) }}</option>@endforeach
            </select></div>
          @endif
          <div class="form-row">
            <div class="form-group col-6"><label class="small">{{ __('Tanggal mulai kerja') }}</label><input type="date" name="start_date" class="form-control form-control-sm" value="{{ $input['start_date'] }}" required></div>
            <div class="form-group col-6"><label class="small">{{ __('Hari terakhir') }}</label><input type="date" name="end_date" class="form-control form-control-sm" value="{{ $input['end_date'] }}" required></div>
          </div>
          <div class="form-group"><label class="small">{{ __('Upah sebulan (Gaji Pokok + tunjangan tetap)') }}</label>
            <input name="wage" data-rupiah class="form-control form-control-sm" value="{{ $input['wage'] }}">
            @if(!$defaultWage)<div class="small text-danger">{{ __('Struktur gaji karyawan belum diisi — isi manual.') }}</div>@endif</div>
          <div class="form-row">
            <div class="form-group col-6"><label class="small">{{ __('Sisa cuti tahunan (hari)') }}</label><input type="number" step="0.5" name="leave_days" class="form-control form-control-sm" value="{{ $input['leave_days'] }}"></div>
            <div class="form-group col-6"><label class="small">{{ __('Hak lain / ongkos pulang (Rp)') }}</label><input name="other_uph" data-rupiah class="form-control form-control-sm" value="{{ $input['other_uph'] }}"></div>
          </div>
          <button class="btn btn-sm btn-primary">{{ __('Hitung') }}</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7 mb-3">
    @if($result)
    <div class="card">
      <div class="card-header">{{ __('Hasil') }}</div>
      <div class="card-body">
        <div class="small text-muted mb-2">{{ __('Masa kerja') }}: <strong>{{ $result['tenure']['years'] }} {{ __('tahun') }} {{ $result['tenure']['months'] }} {{ __('bulan') }}</strong>
          @if($result['mode']==='phk') · {{ __($result['reason_label']) }}@endif</div>
        <table class="table table-sm">
          @if($result['mode']==='phk')
            <tr><td>{{ __('Uang pesangon') }} <span class="text-muted small">({{ $result['pesangon_months'] }} {{ __('bulan') }} × {{ $result['pesangon_multiplier'] }})</span></td><td class="text-right">{{ $rp($result['pesangon']) }}</td></tr>
            <tr><td>{{ __('Uang penghargaan masa kerja (UPMK)') }} <span class="text-muted small">({{ $result['upmk_months'] }} {{ __('bulan') }} × {{ $result['upmk_multiplier'] }})</span></td><td class="text-right">{{ $rp($result['upmk']) }}</td></tr>
            <tr><td>{{ __('Uang penggantian hak (cuti + lain-lain)') }}</td><td class="text-right">{{ $rp($result['uph']) }}</td></tr>
            @if($result['uang_pisah_note'])<tr><td colspan="2" class="small text-muted">{{ __('Mengundurkan diri/mangkir: hanya uang penggantian hak + uang pisah. Uang pisah mengikuti Perjanjian Kerja/PP/PKB — tambahkan manual di “Hak lain”.') }}</td></tr>@endif
          @else
            <tr><td>{{ __('Uang kompensasi PKWT') }} <span class="text-muted small">({{ $result['tenure']['total_months'] }}/12 {{ __('× upah sebulan') }})</span></td><td class="text-right">{{ $rp($result['compensation']) }}</td></tr>
            <tr><td>{{ __('Uang cuti belum diambil') }}</td><td class="text-right">{{ $rp($result['leave_pay']) }}</td></tr>
            <tr><td>{{ __('Hak lain') }}</td><td class="text-right">{{ $rp($result['other_uph']) }}</td></tr>
          @endif
          <tr class="font-weight-bold"><td>{{ __('Total') }}</td><td class="text-right">{{ $rp($result['total']) }}</td></tr>
        </table>
        <div class="small text-muted mb-3">{{ __('Uang cuti dihitung sisa hari × upah sebulan ÷ 25. Pajak atas pesangon (PPh21 Pasal 21 final/progresif) belum dihitung di sini.') }}</div>
        @if($termination)
        <form method="POST" action="{{ route('hr.severance.apply', $employee) }}">@csrf
          <input type="hidden" name="amount" value="{{ $result['total'] }}">
          <input type="hidden" name="notes" value="@if($result['mode']==='phk'){{ __($result['reason_label']) }}: pesangon {{ $rp($result['pesangon']) }}, UPMK {{ $rp($result['upmk']) }}, UPH {{ $rp($result['uph']) }}.@else{{ __('Kompensasi PKWT') }} {{ $rp($result['compensation']) }}, {{ __('uang cuti') }} {{ $rp($result['leave_pay']) }}, {{ __('hak lain') }} {{ $rp($result['other_uph']) }}.@endif {{ __('Masa kerja') }} {{ $result['tenure']['years'] }}th {{ $result['tenure']['months'] }}bln, {{ __('upah') }} {{ $rp($input['wage']) }}.">
          <button class="btn btn-sm btn-outline-primary" onclick="return confirm(@json(__('Isi nominal & rincian Final Settlement dengan hasil ini?')))">{{ __('Pakai sebagai Final Settlement') }}</button>
        </form>
        @else
          <div class="small text-muted">{{ __('Belum ada pengajuan terminasi untuk karyawan ini, jadi hasil tidak bisa disimpan otomatis.') }}</div>
        @endif
      </div>
    </div>
    @else
      <div class="card"><div class="card-body text-muted">{{ __('Lengkapi data lalu klik Hitung.') }}</div></div>
    @endif
  </div>
</div>
@endsection
