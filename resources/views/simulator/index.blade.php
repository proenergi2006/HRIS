@extends('layouts.grain')
@section('title', __('Simulator Take-Home'))

@section('content')
@include('components.notification')
@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<div class="mb-3">
  <div class="h3 mb-0">{{ __('Simulator Take-Home') }}</div>
  <small class="text-muted">{{ __('Perkiraan gaji bersih setelah BPJS dan PPh21 (tarif TER). Hanya simulasi — angka resmi mengikuti slip gaji.') }}</small>
</div>
<div class="card mb-3"><div class="card-body">
  <form method="GET" class="form-row align-items-end" data-pp-nofilter>
    <div class="form-group col-md-5"><label class="small">{{ __('Penghasilan bruto per bulan (Rp)') }}</label>
      <input name="gross" class="form-control" inputmode="numeric" value="{{ $base ? number_format($base, 0, ',', '.') : '' }}" placeholder="{{ $last ? '' : __('Mis. 10.000.000') }}">
      @if($last)<small class="text-muted">{{ __('Awal: bruto slip terakhir') }}</small>@endif</div>
    <div class="form-group col-md-3"><label class="small">{{ __('Skenario kenaikan (%)') }}</label><input name="pct" type="number" step="0.5" min="-50" max="200" class="form-control" value="{{ $pct }}"></div>
    <div class="form-group col-md-2"><button class="btn btn-primary btn-block">{{ __('Hitung') }}</button></div>
  </form>
</div></div>

@if($result)
<div class="row">
  @foreach([['now', __('Saat ini'), null], ['new', __('Skenario :p%', ['p' => ($pct >= 0 ? '+' : '') . rtrim(rtrim(number_format($pct, 1), '0'), '.')]), $result['now']['net']]] as [$k, $ttl, $cmp])
  @php $r = $result[$k]; @endphp
  <div class="col-md-6 mb-3"><div class="card h-100 {{ $k === 'new' ? 'pp-sim-new' : '' }}">
    <div class="card-header font-weight-bold">{{ $ttl }}</div>
    <div class="card-body p-0"><table class="table table-sm mb-0"><tbody>
      <tr><td>{{ __('Penghasilan bruto') }}</td><td class="text-right">{{ $rp($r['gross']) }}</td></tr>
      <tr><td>{{ __('Potongan BPJS (porsi karyawan)') }}</td><td class="text-right text-danger">− {{ $rp($r['bpjs']) }}</td></tr>
      <tr><td>{{ __('PPh21 (TER :r%)', ['r' => rtrim(rtrim(number_format($r['rate'], 2), '0'), '.')]) }}</td><td class="text-right text-danger">− {{ $rp($r['pph']) }}</td></tr>
    </tbody><tfoot><tr class="font-weight-bold"><td>{{ __('Perkiraan gaji bersih') }}</td><td class="text-right">{{ $rp($r['net']) }}</td></tr></tfoot></table></div>
    @if($cmp !== null)<div class="card-footer small">{{ $r['net'] >= $cmp ? __('Naik') : __('Turun') }} {{ $rp(abs($r['net'] - $cmp)) }} {{ __('dari gaji bersih saat ini') }} ({{ $cmp > 0 ? number_format(($r['net'] - $cmp) / $cmp * 100, 1) : 0 }}%)</div>@endif
  </div></div>
  @endforeach
</div>
<div class="small text-muted">{{ __('Tidak termasuk tunjangan non-tetap, lembur, potongan lain (pinjaman, dll), maupun perhitungan PPh21 Desember yang bersifat tahunan.') }}</div>
@endif
@endsection
