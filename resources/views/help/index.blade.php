@extends('layouts.grain')
@section('title', __('Pusat Bantuan'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Pusat Bantuan') }}</div>
  @can('announcement.edit')<a href="{{ route('help.manage') }}" class="btn btn-sm btn-outline-primary">{{ __('Kelola artikel') }}</a>@endcan
</div>
<div class="card mb-3"><div class="card-body py-2">
  <form method="GET" class="d-flex" style="gap:.5rem" data-pp-nofilter>
    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="{{ __('Cari pertanyaan… (mis. cuti, slip, password)') }}" autofocus>
    <button class="btn btn-sm btn-primary">{{ __('Cari') }}</button>
  </form>
</div></div>
@forelse($items as $cat => $rows)
  <div class="card mb-3">
    <div class="card-header font-weight-bold">{{ __($cat) }}</div>
    <div class="card-body p-0">
      @foreach($rows as $a)
        <details class="pp-faq"><summary>{{ $a->title }}</summary><div class="pp-faq-body">{!! nl2br(e($a->body)) !!}</div></details>
      @endforeach
    </div>
  </div>
@empty
  <div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada artikel yang cocok.') }}</div><div class="pp-empty-sub">{{ __('Coba kata kunci lain, atau kirim masukan lewat tombol di pojok kanan bawah.') }}</div></div></div>
@endforelse
@endsection
