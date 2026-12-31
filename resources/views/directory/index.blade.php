@extends('layouts.grain')
@section('title', __('Direktori Karyawan'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Direktori Karyawan') }}</div>
    <small class="text-muted">{{ __(':n karyawan aktif', ['n' => $employees->total()]) }}</small>
  </div>
  <form method="GET" class="d-flex" style="gap:.5rem">
    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" style="min-width:240px" placeholder="{{ __('Cari nama, NIP, jabatan, departemen…') }}">
    <select name="company" class="form-control form-control-sm" style="max-width:220px" onchange="this.form.submit()">
      <option value="">{{ __('Semua perusahaan') }}</option>
      @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId === $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <button class="btn btn-sm btn-primary">{{ __('Cari') }}</button>
  </form>
</div>

@if($employees->isEmpty())
  <div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada karyawan yang cocok') }}</div><div class="pp-empty-sub">{{ __('Coba kata kunci lain atau hapus filter perusahaan.') }}</div></div></div>
@else
<div class="pp-dir">
  @foreach($employees as $e)
    <a class="pp-dir-card" href="{{ route('directory.show', $e) }}">
      @include('components.avatar', ['name' => $e->name, 'url' => $e->avatarUrl(), 'tone' => 'pp-av-navy'])
      <span class="pp-dir-txt">
        <span class="pp-dir-name">{{ $e->name }}</span>
        <span class="pp-dir-pos">{{ $e->position?->name ?? '—' }}</span>
        <span class="pp-dir-dept">{{ collect([$e->department?->name, $e->company?->name])->filter()->implode(' · ') }}</span>
      </span>
    </a>
  @endforeach
</div>
<div class="mt-3">{{ $employees->links() }}</div>
@endif
@endsection
