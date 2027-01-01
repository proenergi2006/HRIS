@extends('layouts.grain')
@section('title', __('Linimasa 360') . ' — ' . $employee->name)

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <a class="small" href="{{ route('appraisal.employees.show', $employee) }}">&lsaquo; {{ $employee->name }}</a>
    <div class="h3 mb-0">{{ __('Linimasa 360') }}</div>
    <small class="text-muted">{{ $employee->position?->name }} · {{ $employee->department?->name }} · {{ $employee->company?->name }}</small>
  </div>
</div>

<div class="pp-cal-legend mb-3">
  @foreach($types as $k => [$lbl, $emo])
    @if(collect($events)->contains('type', $k))
    <label class="pp-cal-key"><input type="checkbox" checked data-tl-toggle="{{ $k }}"> <span>{{ $emo }} {{ __($lbl) }}</span></label>
    @endif
  @endforeach
</div>

@if(empty($events))
  <div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada riwayat.') }}</div></div></div>
@else
<div class="pp-tl">
  @php $lastYear = null; @endphp
  @foreach($events as $e)
    @if($lastYear !== $e['date']->year)<div class="pp-tl-year" data-tl-year>{{ $e['date']->year }}</div>@php $lastYear = $e['date']->year; @endphp@endif
    <div class="pp-tl-item" data-tl-type="{{ $e['type'] }}">
      <span class="pp-tl-dot">{{ $types[$e['type']][1] }}</span>
      <div class="pp-tl-body">
        <div class="pp-tl-date">{{ $e['date']->format('d/m/Y') }} · {{ __($types[$e['type']][0]) }}</div>
        <div class="font-weight-bold">@if($e['url'])<a href="{{ $e['url'] }}">{{ $e['title'] }}</a>@else{{ $e['title'] }}@endif</div>
        @if($e['detail'])<div class="small text-muted">{{ $e['detail'] }}</div>@endif
      </div>
    </div>
  @endforeach
</div>
@endif
@endsection

@section('scripts')
<script>
document.querySelectorAll('[data-tl-toggle]').forEach(function (cb) {
  cb.addEventListener('change', function () {
    var t = cb.getAttribute('data-tl-toggle');
    document.querySelectorAll('.pp-tl-item[data-tl-type="' + t + '"]').forEach(function (el) { el.style.display = cb.checked ? '' : 'none'; });
  });
});
</script>
@endsection
