@extends('layouts.grain')
@section('title', __('Status Sistem'))

@section('content')
@include('components.notification')
@php $ico = ['ok' => '✓', 'warn' => '!', 'fail' => '✕']; $word = ['ok' => __('Semua normal'), 'warn' => __('Ada yang perlu diperhatikan'), 'fail' => __('Ada masalah yang perlu diperbaiki')]; @endphp
<div class="mb-3">
  <div class="h3 mb-1">{{ __('Status Sistem') }}</div>
  <span class="pp-sys-badge pp-sys-{{ $worst }}">{{ $ico[$worst] }} {{ $word[$worst] }}</span>
</div>
@foreach($groups as $g => $rows)
<div class="card mb-3">
  <div class="card-header font-weight-bold">{{ __($g) }}</div>
  <div class="card-body p-0">
    @foreach($rows as $r)
    <div class="pp-sys-row">
      <span class="pp-sys-dot pp-sys-{{ $r['state'] }}">{{ $ico[$r['state']] }}</span>
      <div class="pp-sys-main"><div class="font-weight-bold">{{ __($r['label']) }}</div><div class="small text-muted">{{ $r['detail'] }}</div>@if($r['hint'])<div class="small pp-sys-hint">{{ $r['hint'] }}</div>@endif</div>
    </div>
    @endforeach
  </div>
</div>
@endforeach
<div class="small text-muted">{{ __('Diperiksa saat halaman dibuka. Muat ulang untuk memperbarui.') }}</div>
@endsection
