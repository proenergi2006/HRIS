@extends('layouts.grain')
@section('title', __('Slip Gaji') . ' ' . $slip->period?->period_label)

@section('content')
@include('components.notification')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $gross = (float) $slip->gross_salary; $ded = (float) $slip->total_deductions; $net = (float) $slip->net_salary;
    $pctDed = $gross > 0 ? min(100, round($ded / $gross * 100)) : 0;
    $delta = $prev ? $net - (float) $prev->net_salary : null;
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Slip Gaji') }} · {{ $slip->period?->period_label }}</div>
    <small class="text-muted">{{ __('Hadir :a dari :w hari kerja', ['a' => $slip->attendance_days, 'w' => $slip->working_days]) }}@if($slip->alpha_days) · {{ __(':n hari alpha', ['n' => $slip->alpha_days]) }}@endif</small>
  </div>
  <div>
    <a href="{{ route('payroll.my.index') }}" class="btn btn-sm btn-outline-secondary">&larr; {{ __('Kembali') }}</a>
    <a href="{{ route('payroll.my.pdf', $slip) }}" class="btn btn-sm btn-primary"><i class="gd-download mr-1"></i>{{ __('Unduh PDF') }}</a>
  </div>
</div>

<div class="row mb-3">
  <div class="col-lg-5 mb-3 mb-lg-0">
    <div class="card h-100"><div class="card-body pp-slip-sum">
      <div class="pp-donut" style="--p: {{ $pctDed }}" role="img" aria-label="{{ __('Potongan :n% dari gaji kotor', ['n' => $pctDed]) }}">
        <div class="pp-donut-in"><small>{{ __('Diterima') }}</small><strong>{{ $rp($net) }}</strong></div>
      </div>
      <div class="pp-donut-leg">
        <span><i class="pp-dot pp-dot-net"></i>{{ __('Bersih') }} {{ 100 - $pctDed }}%</span>
        <span><i class="pp-dot pp-dot-ded"></i>{{ __('Potongan') }} {{ $pctDed }}%</span>
      </div>
      @if($delta !== null)
        <div class="small text-muted text-center mt-2">{{ $delta >= 0 ? __('Naik') : __('Turun') }} {{ $rp(abs($delta)) }} {{ __('dibanding slip sebelumnya') }}</div>
      @endif
    </div></div>
  </div>
  <div class="col-lg-7">
    <div class="pp-slip-kpis">
      <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Pendapatan kotor') }}</span><span class="pp-kpi-v">{{ $rp($gross) }}</span></div>
      <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Total potongan') }}</span><span class="pp-kpi-v">{{ $rp($ded) }}</span></div>
      <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Gaji bersih') }}</span><span class="pp-kpi-v">{{ $rp($net) }}</span></div>
    </div>
  </div>
</div>

<div class="row">
  @foreach([[__('Pendapatan'), $earnings, $gross], [__('Potongan'), $deductions, $ded]] as [$ttl, $rows, $tot])
  <div class="col-md-6 mb-3">
    <div class="card h-100">
      <div class="card-header font-weight-bold">{{ $ttl }}</div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <tbody>
          @forelse($rows as $d)
            <tr><td>{{ $d->component_name }}</td><td class="text-right">{{ $rp($d->amount) }}</td></tr>
          @empty
            <tr><td class="text-muted small">{{ __('Tidak ada') }}</td><td></td></tr>
          @endforelse
          </tbody>
          <tfoot><tr class="font-weight-bold"><td>{{ __('Total') }}</td><td class="text-right">{{ $rp($tot) }}</td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
  @endforeach
</div>
@endsection
