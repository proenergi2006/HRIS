@extends('layouts.grain')
@section('title', __('Kesiapan Payroll'))

@section('content')
@include('components.notification')
@php $tone = ['ok' => ['success', '✓'], 'warn' => ['warning', '!'], 'fail' => ['danger', '✕']]; @endphp
<div class="mb-3">
  <a class="small" href="{{ route('hr.payroll.show', $period) }}">&lsaquo; {{ __('Periode') }} {{ $period->period_label }}</a>
  <div class="h3 mb-0">{{ __('Cek Kesiapan Payroll') }}</div>
  <small class="text-muted">{{ $period->company?->name }} · {{ $period->period_label }} · {{ __('cut-off') }} {{ $period->cutoffStart()->format('d/m/Y') }} – {{ $period->cutoffEnd()->format('d/m/Y') }}</small>
</div>

<div class="card mb-3"><div class="card-body d-flex align-items-center flex-wrap" style="gap:1rem">
  <div class="font-weight-bold" style="font-size:1.15rem">
    @if($res['ready'] && ! $res['warn'])<span class="text-success">✓ {{ __('Siap digenerate') }}</span>
    @elseif($res['ready'])<span class="text-warning">! {{ __('Bisa digenerate, tapi ada peringatan') }}</span>
    @else<span class="text-danger">✕ {{ __('Belum siap: perbaiki temuan merah') }}</span>@endif
  </div>
  <div class="small text-muted">{{ $res['fail'] }} {{ __('gagal') }} · {{ $res['warn'] }} {{ __('peringatan') }} · {{ $res['ok'] }} {{ __('lolos') }}</div>
  <div class="ml-auto"><a class="btn btn-sm btn-outline-secondary" href="{{ route('hr.payroll.readiness', $period) }}">{{ __('Periksa ulang') }}</a></div>
</div></div>

<div class="card"><ul class="list-group list-group-flush">
@foreach($res['checks'] as $c)
  <li class="list-group-item d-flex align-items-start" style="gap:.75rem">
    <span class="badge badge-{{ $tone[$c['status']][0] }} badge-pill mt-1" style="min-width:1.6rem">{{ $tone[$c['status']][1] }}</span>
    <div class="flex-grow-1">
      <div>{{ $c['label'] }}@if($c['count'] && $c['key'] !== 'employees') <strong>({{ $c['count'] }})</strong>@endif</div>
      @if($c['hint'])<div class="small text-muted">{{ $c['hint'] }}</div>@endif
      @if($c['sample'])<div class="small text-muted">{{ implode(', ', $c['sample']) }}{{ $c['count'] > count($c['sample']) ? ' …' : '' }}</div>@endif
    </div>
    @if($c['status'] !== 'ok' && $c['url'])<a class="btn btn-xs btn-outline-primary" href="{{ $c['url'] }}">{{ __('Perbaiki') }}</a>@endif
  </li>
@endforeach
</ul></div>
@endsection
