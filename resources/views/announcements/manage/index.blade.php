@extends('layouts.grain')
@section('title', __('Kelola Pengumuman'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Kelola Pengumuman') }}</div>
  <a href="{{ route('announcements.create') }}" class="btn btn-primary btn-sm"><i class="gd-plus mr-1"></i> {{ __('Pengumuman Baru') }}</a>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead class="thead-light"><tr><th>{{ __('Judul') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Perusahaan') }}</th><th>{{ __('Terbit') }}</th><th class="text-center">{{ __('Pin') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($announcements as $a)
          <tr>
            <td>{{ $a->title }}</td>
            <td><span class="badge badge-{{ $a->categoryBadge() }}">{{ $a->categoryLabel() }}</span></td>
            <td class="small">{{ $a->company?->short_name ?? 'Semua PT' }}</td>
            <td class="small">{{ $a->published_at?->format('d/m/Y H:i') }}@if($a->is_active && $a->published_at && $a->published_at->isFuture())<div><span class="badge badge-info">{{ __('Terjadwal') }}</span></div>@elseif($a->expires_at && $a->expires_at->lt(today()))<div><span class="badge badge-secondary">{{ __('Kedaluwarsa') }}</span></div>@endif</td>
            <td class="text-center">{{ $a->is_pinned ? '📌' : '' }}</td>
            <td>
              <form method="POST" action="{{ route('announcements.toggle-publish', $a) }}" class="d-inline">
                @csrf
                <button class="btn btn-xs btn-{{ $a->is_active ? 'success' : 'outline-secondary' }}">{{ $a->is_active ? 'Terbit' : 'Draft' }}</button>
              </form>
            </td>
            <td>
              <a href="{{ route('announcements.edit', $a) }}" class="btn btn-xs btn-outline-warning"><i class="gd-pencil"></i></a>
              <form method="POST" action="{{ route('announcements.destroy', $a) }}" class="d-inline" data-pp-undo="{{ __('Pengumuman dihapus') }}" data-pp-undo-row="tr">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger"><i class="gd-trash"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-3">{{ __('Belum ada pengumuman.') }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
