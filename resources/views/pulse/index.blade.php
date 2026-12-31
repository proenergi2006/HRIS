@extends('layouts.grain')
@section('title', __('Denyut Tim'))

@section('content')
@include('components.notification')
@php $faces = \App\Models\PulseCheck::FACES; $maxN = max(1, collect($weeks)->max('n')); @endphp
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Denyut Tim') }}</div>
    <small class="text-muted">{{ __('Jawaban anonim. Rata-rata hanya tampil bila ada minimal :n jawaban dalam satu minggu.', ['n' => $min]) }}</small>
  </div>
  <form method="GET"><select name="company" class="form-control form-control-sm" onchange="this.form.submit()">
    <option value="">{{ __('Semua perusahaan') }}</option>
    @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId === $c->id)>{{ $c->name }}</option>@endforeach
  </select></form>
</div>
<div class="card">
  <div class="card-header font-weight-bold">{{ __('12 minggu terakhir') }}</div>
  <div class="card-body">
    <div class="pp-pulse-chart">
      @foreach($weeks as $w)
        <div class="pp-pulse-col" title="{{ $w['label'] }} · {{ $w['n'] }} {{ __('jawaban') }}">
          <div class="pp-pulse-val">{{ $w['avg'] !== null ? number_format($w['avg'], 1) : '–' }}</div>
          <div class="pp-pulse-bar"><span style="height: {{ $w['avg'] !== null ? round($w['avg'] / 5 * 100) : 0 }}%"></span></div>
          <div class="pp-pulse-face">{{ $w['avg'] !== null ? $faces[max(1, min(5, (int) round($w['avg'])))] : '' }}</div>
          <div class="pp-pulse-lbl">{{ $w['label'] }}</div>
          <div class="pp-pulse-n">{{ $w['n'] }}/{{ $headcount }}</div>
        </div>
      @endforeach
    </div>
    <div class="small text-muted mt-3">{{ __('Skala 1 (kurang baik) sampai 5 (sangat baik). Angka kecil di bawah = jumlah jawaban / karyawan aktif.') }}</div>
  </div>
</div>
@endsection
