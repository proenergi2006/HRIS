@extends('layouts.grain')
@section('title', __('Tiket HR'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Tiket HR') }}</div>
    <small class="text-muted">{{ __('Ajukan pertanyaan atau permintaan ke HR. Status dan balasan tercatat di sini.') }}</small>
  </div>
  <div class="d-flex" style="gap:.5rem">
    @if($isHr)<a class="btn btn-sm btn-outline-primary" href="{{ route('tickets.manage') }}">{{ __('Kelola tiket (HR)') }}</a>@endif
    <a class="btn btn-sm btn-primary" href="{{ route('tickets.create') }}">+ {{ __('Tiket baru') }}</a>
  </div>
</div>

<div class="card"><div class="card-body p-0">
@if($tickets->isEmpty())
  <div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada tiket.') }}</div><div class="pp-empty-sub">{{ __('Butuh bantuan HR? Buat tiket baru, jawabannya tercatat di sini.') }}</div></div>
@else
  <div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Subjek') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Status') }}</th><th>{{ __('Batas jawab') }}</th><th class="text-right">{{ __('Balasan') }}</th></tr></thead>
    <tbody>
    @foreach($tickets as $t)
      <tr>
        <td class="align-middle"><a href="{{ route('tickets.show', $t) }}" class="font-weight-bold">{{ $t->subject }}</a><div class="small text-muted">{{ $t->created_at->format('d/m/Y H:i') }}</div></td>
        <td class="align-middle small">{{ $t->categoryLabel() }}</td>
        <td class="align-middle"><span class="badge badge-{{ \App\Models\HrTicket::$badges[$t->status] ?? 'secondary' }}">{{ $t->statusLabel() }}</span></td>
        <td class="align-middle small {{ $t->isOverdue() ? 'text-danger' : '' }}">{{ $t->isActive() && $t->due_at ? $t->due_at->format('d/m/Y') : '–' }}</td>
        <td class="align-middle text-right">{{ $t->replies_count ?: '–' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
</div></div>
@endsection
