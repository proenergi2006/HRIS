@extends('layouts.grain')
@section('title', __('Clearance Saya'))

@section('content')
@include('components.notification')
@php
  $total = $tasks->count();
  $done  = $tasks->where('is_done', true)->count();
  $pct   = $total ? (int) round($done / $total * 100) : 0;
  $cats  = \App\Models\OffboardingChecklistItem::$categoryLabels;
@endphp
<div class="h3 mb-1">{{ __('Clearance Saya') }}</div>
<p class="text-muted">{{ __('Daftar yang perlu diselesaikan sebelum hari terakhir Anda. HR yang menandai setiap langkah selesai.') }}</p>

<div class="card mb-3"><div class="card-body py-3">
  <div class="d-flex justify-content-between small mb-1"><span class="font-weight-bold">{{ __('Progres Clearance') }}</span><span>{{ __(':done/:total selesai', ['done' => $done, 'total' => $total]) }}</span></div>
  <div class="progress" style="height:10px"><div class="progress-bar {{ $pct == 100 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $pct }}%"></div></div>
</div></div>

<div class="card"><div class="card-body p-0">
  <ul class="list-group list-group-flush">
  @foreach($tasks->groupBy(fn ($t) => $t->item->category) as $cat => $list)
    <li class="list-group-item bg-light small font-weight-bold text-uppercase text-muted">{{ __($cats[$cat] ?? $cat) }}</li>
    @foreach($list as $t)
    <li class="list-group-item d-flex align-items-center justify-content-between">
      <span class="{{ $t->is_done ? 'text-muted' : '' }}">{{ $t->is_done ? '✅' : '⬜' }} {{ $t->item->label }}@if($t->item->is_required)<span class="badge badge-light border ml-1">{{ __('wajib') }}</span>@endif</span>
      <small class="text-muted">{{ $t->is_done && $t->done_at ? $t->done_at->format('d/m/Y') : '' }}</small>
    </li>
    @endforeach
  @endforeach
  </ul>
</div></div>
@endsection
