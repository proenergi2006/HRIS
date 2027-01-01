@extends('layouts.grain')
@section('title', __('Notifikasi Saya'))

@section('content')
@include('components.notification')

<div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Notifikasi Saya') }}</div>
  <div class="d-flex flex-wrap" style="gap:.5rem">
    <a href="{{ route('account.notifications') }}" class="btn btn-sm btn-outline-secondary">{{ __('Preferensi') }}</a>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Tandai Semua Dibaca') }}</button></form>
    <form method="POST" action="{{ route('notifications.clear-read') }}" onsubmit="return confirm('{{ __('Hapus semua notifikasi yang sudah dibaca?') }}')">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Hapus yang sudah dibaca') }}</button></form>
  </div>
</div>

<div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.5rem">
  <div class="btn-group btn-group-sm" role="group">
    <a href="{{ route('notifications.index', array_filter(['q' => $q])) }}" class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('Semua') }}</a>
    <a href="{{ route('notifications.index', array_filter(['filter' => 'unread', 'q' => $q])) }}" class="btn {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('Belum dibaca') }} @if($unread)<span class="badge badge-light">{{ $unread }}</span>@endif</a>
  </div>
  <form method="GET" class="d-flex" style="gap:.5rem" data-pp-nofilter>
    @if($filter === 'unread')<input type="hidden" name="filter" value="unread">@endif
    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="{{ __('Cari notifikasi…') }}" style="min-width:220px">
    <button class="btn btn-sm btn-outline-secondary">{{ __('Cari') }}</button>
  </form>
</div></div>

<div class="card">
  <div class="card-body p-0">
    @forelse($notifications as $n)
      <a href="{{ route('notifications.read', $n->id) }}"
         class="d-flex align-items-start px-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}"
         style="text-decoration:none;color:inherit;{{ $n->read_at ? '' : 'background:#f5f8ff' }}">
        <div class="mr-3 mt-1"><i class="{{ $n->data['icon'] ?? 'gd-bell' }}" style="font-size:1.2rem;color:#0F2A4A"></i></div>
        <div class="flex-grow-1" style="min-width:0">
          <div class="font-weight-bold small">
            {{ $n->data['title'] ?? 'Notifikasi' }}
            @if(!$n->read_at)<span class="badge badge-primary ml-1" style="font-size:.6rem">{{ __('Baru') }}</span>@endif
          </div>
          <div class="text-muted small">{{ $n->data['message'] ?? '' }}</div>
          <div class="text-muted mt-1" style="font-size:.72rem"><i class="gd-time mr-1"></i>{{ $n->created_at->diffForHumans() }}</div>
        </div>
      </a>
    @empty
      <div class="text-muted small p-4 text-center">{{ $filter === 'unread' || $q !== '' ? __('Tidak ada notifikasi yang cocok.') : __('Belum ada notifikasi.') }}</div>
    @endforelse
  </div>
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
