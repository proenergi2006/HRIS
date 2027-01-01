@extends('layouts.grain')
@section('title', __('Ringkasan Tahun :y', ['y' => $r['year']]))

@section('content')
@include('components.notification')
@php $first = \Illuminate\Support\Str::of($name)->before(' ')->title(); @endphp
<div class="pp-yir" data-confetti='["yir-{{ $r['year'] }}"]'>
  <div class="pp-yir-head">
    <div class="pp-yir-year">{{ $r['year'] }}</div>
    <div class="pp-yir-title">{{ __('Tahun Anda di ProPeople, :name', ['name' => $first]) }}</div>
    @if($r['tenure_years'] !== null)<div class="pp-yir-sub">{{ __('Masa kerja :y tahun :m bulan per akhir :yr', ['y' => $r['tenure_years'], 'm' => $r['tenure_months'], 'yr' => $r['year']]) }}</div>@endif
  </div>
  @if(! $r['has_data'])
    <div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada data untuk tahun ini.') }}</div></div></div>
  @else
  <div class="pp-yir-grid">
    <div class="pp-yir-card"><b data-countup="{{ $r['present'] }}">{{ $r['present'] }}</b><span>{{ __('hari hadir') }}</span></div>
    @if($r['ontime_pct'] !== null)<div class="pp-yir-card"><b data-countup="{{ $r['ontime_pct'] }}">{{ $r['ontime_pct'] }}</b><span>% {{ __('tepat waktu') }}</span></div>@endif
    <div class="pp-yir-card"><b>{{ rtrim(rtrim(number_format($r['leave_days'], 1, '.', ''), '0'), '.') ?: '0' }}</b><span>{{ __('hari cuti/izin') }}</span></div>
    <div class="pp-yir-card"><b data-countup="{{ $r['kudos_received'] }}">{{ $r['kudos_received'] }}</b><span>{{ __('apresiasi diterima') }}</span>@if($r['top_category'])<small>{{ __('Terbanyak') }}: {{ __($r['top_category']) }}</small>@endif</div>
    <div class="pp-yir-card"><b data-countup="{{ $r['kudos_given'] }}">{{ $r['kudos_given'] }}</b><span>{{ __('apresiasi diberikan') }}</span></div>
    @if($r['wishes'])<div class="pp-yir-card"><b data-countup="{{ $r['wishes'] }}">{{ $r['wishes'] }}</b><span>{{ __('ucapan ulang tahun') }}</span></div>@endif
    @if($r['slips'])<div class="pp-yir-card"><b data-countup="{{ $r['slips'] }}">{{ $r['slips'] }}</b><span>{{ __('slip gaji terbit') }}</span></div>@endif
  </div>
  <div class="text-center mt-4 text-muted small">{{ __('Terima kasih sudah menjadi bagian dari perjalanan kami. Selamat menyongsong tahun baru!') }}</div>
  @endif
  <div class="text-center mt-3">
    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">&larr; {{ __('Kembali ke dashboard') }}</a>
    @foreach([$r['year'] - 1] as $py)@if($py >= 2020)<a href="{{ route('year-review.show', $py) }}" class="btn btn-sm btn-outline-secondary">{{ __('Lihat tahun :y', ['y' => $py]) }}</a>@endif @endforeach
  </div>
</div>
@endsection
