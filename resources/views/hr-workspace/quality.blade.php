@extends('layouts.grain')
@section('title', __('Kualitas Data Karyawan'))

@section('content')
@include('components.notification')
@php
  $sev = ['high' => ['danger', __('Tinggi')], 'med' => ['warning', __('Sedang')], 'low' => ['secondary', __('Rendah')]];
  $tone = $res['score'] >= 90 ? 'success' : ($res['score'] >= 75 ? 'warning' : 'danger');
@endphp
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <a class="small" href="{{ route('hr.workspace') }}">&lsaquo; {{ __('Pusat Kerja HR') }}</a>
    <div class="h3 mb-0">{{ __('Kualitas Data Karyawan') }}</div>
    <small class="text-muted">{{ __('Dihitung dari :n karyawan aktif. Temuan tingkat tinggi berdampak ke payroll atau kepatuhan.', ['n' => $res['total']]) }}</small>
  </div>
  <div class="d-flex" style="gap:.5rem">
    <form method="GET" class="m-0"><select name="company" class="form-control form-control-sm" onchange="this.form.submit()">
      <option value="">{{ __('Semua perusahaan') }}</option>
      @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId === $c->id)>{{ $c->name }}</option>@endforeach
    </select></form>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('hr.data-quality', array_filter(['company' => $companyId, 'export' => 1])) }}">{{ __('Unduh CSV') }}</a>
  </div>
</div>

<div class="card mb-3"><div class="card-body d-flex align-items-center" style="gap:1.25rem">
  <div class="text-{{ $tone }}" style="font-size:2.6rem;font-weight:700;line-height:1">{{ $res['score'] }}<small style="font-size:1rem">/100</small></div>
  <div class="flex-grow-1"><div class="progress" style="height:10px"><div class="progress-bar bg-{{ $tone }}" style="width:{{ $res['score'] }}%"></div></div>
    <div class="small text-muted mt-1">{{ __('Skor kelengkapan & konsistensi data') }}</div></div>
</div></div>

<div class="card mb-3"><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0">
  <thead class="thead-light"><tr><th>{{ __('Pemeriksaan') }}</th><th>{{ __('Tingkat') }}</th><th class="text-right">{{ __('Temuan') }}</th><th></th></tr></thead>
  <tbody>
  @foreach($res['checks'] as $c)
    <tr class="{{ $open === $c['key'] ? 'table-active' : '' }}">
      <td class="align-middle">{{ $c['label'] }}</td>
      <td class="align-middle"><span class="badge badge-{{ $sev[$c['severity']][0] }}">{{ $sev[$c['severity']][1] }}</span></td>
      <td class="align-middle text-right">@if($c['count'])<strong>{{ $c['count'] }}</strong>@else<span class="text-success">✓</span>@endif</td>
      <td class="align-middle text-right">@if($c['count'])<a class="btn btn-xs btn-outline-primary" href="{{ route('hr.data-quality', array_filter(['company' => $companyId, 'cek' => $c['key']])) }}#daftar">{{ __('Lihat') }}</a>@endif</td>
    </tr>
  @endforeach
  </tbody>
</table></div></div></div>

@if($rows->isNotEmpty())
<div class="card" id="daftar"><div class="card-header font-weight-bold">{{ collect($res['checks'])->firstWhere('key', $open)['label'] ?? '' }}</div>
  <div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Nama') }}</th><th>{{ __('Jabatan') }}</th><th>{{ __('PT') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($rows as $e)
      <tr><td><a href="{{ route('appraisal.employees.show', $e) }}">{{ $e->name }}</a></td><td class="small">{{ $e->position?->name ?? '—' }}</td><td class="small">{{ $e->company?->name }}</td>
        <td class="text-right"><a class="btn btn-xs btn-primary" href="{{ route('appraisal.employees.edit', $e) }}">{{ __('Perbaiki') }}</a></td></tr>
    @endforeach
    </tbody>
  </table></div></div></div>
@endif
@endsection
