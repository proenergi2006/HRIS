@extends('layouts.grain')
@section('title', __('Dokumen & Kebijakan'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Dokumen & Kebijakan') }}</div>
  @can('announcement.edit')<a href="{{ route('policies.manage') }}" class="btn btn-sm btn-outline-primary">{{ __('Kelola dokumen') }}</a>@endcan
</div>
<div class="card mb-3"><div class="card-body py-2">
  <form method="GET" class="d-flex flex-wrap align-items-center" style="gap:.5rem" data-pp-nofilter>
    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" style="max-width:260px" placeholder="{{ __('Cari dokumen…') }}">
    <select name="category" class="form-control form-control-sm" style="max-width:220px" onchange="this.form.submit()">
      <option value="">{{ __('Semua kategori') }}</option>
      @foreach(\App\Models\PolicyDocument::$categories as $k => $l)<option value="{{ $k }}" @selected($cat === $k)>{{ __($l) }}</option>@endforeach
    </select>
    <button class="btn btn-sm btn-primary">{{ __('Cari') }}</button>
  </form>
</div></div>

<div class="row">
@forelse($docs as $d)
  @php $read = in_array($d->version, $acked[$d->id] ?? [], true); @endphp
  <div class="col-md-6 col-xl-4 mb-3">
    <div class="card h-100 pp-doc">
      <div class="card-body d-flex flex-column">
        <div class="mb-1"><span class="badge badge-light">{{ __(\App\Models\PolicyDocument::$categories[$d->category] ?? $d->category) }}</span> <span class="small text-muted">v{{ $d->version }}</span></div>
        <div class="font-weight-bold">{{ $d->title }}</div>
        @if($d->description)<div class="small text-muted mt-1">{{ $d->description }}</div>@endif
        <div class="small text-muted mt-1">{{ __('Diperbarui') }} {{ $d->updated_at->diffForHumans() }}</div>
        <div class="mt-auto pt-3 d-flex align-items-center flex-wrap" style="gap:.5rem">
          <a href="{{ route('policies.download', $d) }}" class="btn btn-sm btn-outline-primary"><i class="gd-download mr-1"></i>{{ __('Unduh') }}</a>
          @if($read)
            <span class="pp-read-ok">&#10003; {{ __('Sudah dibaca') }}</span>
          @else
            <form method="POST" action="{{ route('policies.ack', $d) }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Sudah saya baca') }}</button></form>
          @endif
        </div>
      </div>
    </div>
  </div>
@empty
  <div class="col-12"><div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada dokumen') }}</div><div class="pp-empty-sub">{{ __('SOP, peraturan perusahaan, dan formulir akan muncul di sini.') }}</div></div></div></div>
@endforelse
</div>
@endsection
