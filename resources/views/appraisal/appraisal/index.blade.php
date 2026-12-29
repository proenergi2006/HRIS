@extends('layouts.grain')
@section('title', __('Data Penilaian'))

@section('content')
@include('components.notification')

<div class="card mb-3 mb-md-4">
<div class="card-body">
<nav class="d-none d-md-block" aria-label="breadcrumb">
<ol class="breadcrumb">
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
<li class="breadcrumb-item active">{{ __('Data Penilaian') }}</li>
</ol>
</nav>

<div class="mb-3 mb-md-4 d-flex justify-content-between align-items-center">
<div class="h3 mb-0">{{ __('Data Penilaian Kinerja') }}</div>
<a href="{{ route('appraisal.appraisals.create') }}" class="btn btn-primary">{{ __('Buat Penilaian') }}</a>
</div>

{{-- Filter --}}
<form method="GET" action="{{ route('appraisal.appraisals.index') }}" class="mb-3">
<div class="form-row align-items-end">
  <div class="form-group col-12 col-md-4 mb-2">
    <label for="period_id" class="mb-1">{{ __('Periode') }}</label>
    <select name="period_id" id="period_id" class="form-control form-control-sm">
      <option value="">{{ __('Semua Periode') }}</option>
      @foreach($periods as $p)
      <option value="{{ $p->id }}" {{ $selectedPeriod == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="form-group col-12 col-md-4 mb-2">
    <label for="search" class="mb-1">{{ __('Cari Karyawan') }}</label>
    <input type="text" name="search" id="search" class="form-control form-control-sm"
           placeholder="{{ __('Nama karyawan...') }}" value="{{ $search ?? '' }}">
  </div>
  <div class="form-group col-auto mb-2">
    <button type="submit" class="btn btn-secondary btn-sm">{{ __('Filter') }}</button>
    @if($selectedPeriod || ($search ?? ''))
    <a href="{{ route('appraisal.appraisals.index') }}" class="btn btn-outline-secondary btn-sm ml-1">{{ __('Reset') }}</a>
    @endif
  </div>
</div>
</form>

<div class="table-responsive">
<table class="table mb-0">
<thead class="thead-light">
<tr>
<th class="border-top-0 py-2">#</th>
<th class="border-top-0 py-2">{{ __('Karyawan') }}</th>
<th class="border-top-0 py-2">{{ __('Periode') }}</th>
<th class="border-top-0 py-2">{{ __('Template') }}</th>
<th class="border-top-0 py-2 text-center">{{ __('Skor') }}</th>
<th class="border-top-0 py-2 text-center">{{ __('Grade') }}</th>
<th class="border-top-0 py-2">{{ __('Status') }}</th>
<th class="border-top-0 py-2">{{ __('Aksi') }}</th>
</tr>
</thead>
<tbody>
@forelse($appraisals as $appraisal)
<tr>
<td class="py-3">{{ $appraisals->firstItem() + $loop->index }}</td>
<td class="py-3">
<div class="font-weight-bold">{{ $appraisal->employee?->name ?? '-' }}</div>
<small class="text-muted">{{ $appraisal->employee?->position?->name ?? '' }}</small>
</td>
<td class="py-3">{{ $appraisal->period?->name ?? '-' }}</td>
<td class="py-3">{{ $appraisal->template?->name ?? '-' }}</td>
<td class="py-3 text-center">{{ $appraisal->total_score ?: '-' }}</td>
<td class="py-3 text-center">
@if($appraisal->grade)
<span class="badge badge-info">{{ $appraisal->grade }}</span>
@else
<span class="text-muted">-</span>
@endif
</td>
<td class="py-3">
<span class="badge badge-{{ \App\Models\Appraisal\Appraisal::$statusBadges[$appraisal->status] ?? 'secondary' }}">{{ $appraisal->status_label }}</span>
</td>
<td class="py-3">
<a href="{{ route('appraisal.appraisals.show', $appraisal) }}"
   class="btn btn-sm btn-outline-info mr-1" title="{{ __('Lihat detail') }}">
  <i class="gd-eye icon-text"></i>
</a>
@if($appraisal->isDraft())
<a href="{{ route('appraisal.appraisals.edit', $appraisal) }}"
   class="btn btn-sm btn-outline-primary mr-1" title="{{ __('Edit') }}">
  <i class="gd-pencil icon-text"></i>
</a>
<button type="button" class="btn btn-sm btn-outline-danger"
  title="{{ __('Hapus') }}"
  data-confirm="Hapus penilaian &ldquo;{{ $appraisal->employee?->name }}&rdquo; — {{ $appraisal->period?->name }}? Tindakan ini tidak dapat dibatalkan."
  data-confirm-title="{{ __('Hapus Penilaian') }}"
  data-form="del-{{ $appraisal->id }}">
  <i class="gd-trash icon-text"></i>
</button>
<form id="del-{{ $appraisal->id }}"
  action="{{ route('appraisal.appraisals.destroy', $appraisal) }}"
  method="POST" class="d-none">
  @csrf @method('DELETE')
</form>
@endif
</td>
</tr>
@empty
<tr><td colspan="8" class="text-center text-muted py-4">{{ __('Tidak ada data penilaian.') }}</td></tr>
@endforelse
</tbody>
</table>
</div>

@if($appraisals->hasPages())
<div class="mt-3 d-flex justify-content-between align-items-center">
  <small class="text-muted">
    Menampilkan {{ $appraisals->firstItem() }}–{{ $appraisals->lastItem() }} dari {{ $appraisals->total() }} data
  </small>
  {{ $appraisals->links() }}
</div>
@endif

</div>
</div>
@endsection
