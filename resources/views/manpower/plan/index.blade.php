@extends('layouts.grain')
@section('title', __('Manpower Planning'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Manpower Planning') }}</div>
  @can('manpower-plan.create')
  <a href="{{ route('manpower.plans.create') }}" class="btn btn-primary btn-sm">
    <i class="gd-plus mr-1"></i> {{ __('Rencana Baru') }}
  </a>
  @endcan
</div>

<div class="row mb-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body py-3">
        <div class="text-muted small">{{ __('Total Grup (semua company, :year)', ['year' => $year]) }}</div>
        <div class="h4 mb-0">
          {{ __(':groupActual aktual', ['groupActual' => $groupActual]) }}
          <span class="text-muted small font-weight-normal">{{ __('/ :groupPlanned rencana disetujui', ['groupPlanned' => $groupPlanned]) }}</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Perusahaan') }}</label>
        <select name="company_id" class="form-control form-control-sm" onchange="this.form.submit()">
          @foreach($companies as $c)
            <option value="{{ $c->id }}" @selected($companyId == $c->id)>{{ $c->short_name ?? $c->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold">{{ __('Tahun') }}</label>
        <input type="number" name="year" value="{{ $year }}" class="form-control form-control-sm" onchange="this.form.submit()">
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body">
    @if($plans->isEmpty())
      <p class="text-muted small mb-0">{!! __('Belum ada rencana manpower untuk perusahaan &amp; tahun ini.') !!}</p>
    @else
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr>
              <th>{{ __('Unit / Jabatan') }}</th><th>{{ __('Periode') }}</th><th class="text-center">{{ __('Rencana') }}</th>
              <th class="text-center">{{ __('Aktual') }}</th><th class="text-center">{{ __('Selisih') }}</th>
              <th class="text-center">{{ __('Direkrut') }}</th><th class="text-center">{{ __('Sisa Kuota') }}</th>
              <th>{{ __('Status') }}</th><th>{{ __('Diajukan Oleh') }}</th><th></th>
            </tr>
          </thead>
          <tbody>
          @foreach($plans as $p)
            @php
              $actual = $p->actualHeadcount();
              $variance = $actual - $p->planned_headcount;
              $committed = $p->isApproved() ? $p->committedHeadcount() : 0;
              $remaining = $p->isApproved() ? $p->planned_headcount - $actual - $committed : null;
            @endphp
            <tr>
              <td>{{ $p->scopeLabel() }}</td>
              <td>{{ $p->periodLabel() }}</td>
              <td class="text-center">{{ $p->planned_headcount }}</td>
              <td class="text-center">{{ $actual }}</td>
              <td class="text-center {{ $variance < 0 ? 'text-danger' : ($variance > 0 ? 'text-warning' : 'text-success') }}">
                {{ $variance > 0 ? '+' : '' }}{{ $variance }}
              </td>
              <td class="text-center text-muted">{{ $p->isApproved() ? $committed : '—' }}</td>
              <td class="text-center {{ $remaining === null ? 'text-muted' : ($remaining < 0 ? 'text-danger font-weight-bold' : ($remaining === 0 ? 'text-warning' : 'text-success')) }}">
                {{ $remaining === null ? '—' : $remaining }}
              </td>
              <td><span class="badge badge-{{ \App\Models\ManpowerPlan::$statusBadges[$p->status] ?? 'secondary' }}">{{ \App\Models\ManpowerPlan::$statusLabels[$p->status] ?? $p->status }}</span></td>
              <td class="small text-muted">{{ $p->requestedBy?->name ?? '—' }}</td>
              <td><a href="{{ route('manpower.plans.show', $p) }}" class="btn btn-xs btn-outline-secondary">{{ __('Detail') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
