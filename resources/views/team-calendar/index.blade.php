@extends('layouts.grain')
@section('title', __('Kalender Tim'))

@section('content')
@include('components.notification')
@php
    $loc = app()->getLocale() === 'en' ? 'en' : 'id';
    $dow = collect(range(0, 6))->map(fn ($i) => \Carbon\Carbon::parse('2026-01-05')->addDays($i)->locale($loc)->isoFormat('ddd'));
    $typeLabel = ['holiday' => __('Libur'), 'leave' => __('Cuti'), 'birthday' => __('Ulang tahun')];
@endphp

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Kalender Tim') }}</div>
    <small class="text-muted">{{ __('Lingkup') }}: {{ $scopeLabel }}</small>
  </div>
  <div class="d-flex align-items-center" style="gap:.5rem">
    @if($isHr)
    <form method="GET" class="m-0"><input type="hidden" name="m" value="{{ $month->format('Y-m') }}">
      <select name="company" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="">{{ __('Semua perusahaan') }}</option>
        @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId === $c->id)>{{ $c->name }}</option>@endforeach
      </select>
    </form>
    @endif
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('team-calendar.index', array_filter(['m' => $prev, 'company' => $isHr ? $companyId : null])) }}" aria-label="{{ __('Bulan sebelumnya') }}">&lsaquo;</a>
    <strong class="px-1" style="min-width:140px;text-align:center">{{ $month->copy()->locale($loc)->isoFormat('MMMM YYYY') }}</strong>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('team-calendar.index', array_filter(['m' => $next, 'company' => $isHr ? $companyId : null])) }}" aria-label="{{ __('Bulan berikutnya') }}">&rsaquo;</a>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('team-calendar.index', array_filter(['company' => $isHr ? $companyId : null])) }}">{{ __('Hari ini') }}</a>
  </div>
</div>

<div class="pp-cal-legend mb-2">
  @foreach($typeLabel as $t => $lbl)
    <label class="pp-cal-key pp-cal-{{ $t }}"><input type="checkbox" checked data-cal-toggle="{{ $t }}"> <span>{{ $lbl }}</span></label>
  @endforeach
</div>

<div class="card pp-cal d-none d-md-block">
  <div class="pp-cal-head">@foreach($dow as $d)<div>{{ $d }}</div>@endforeach</div>
  @foreach($weeks as $week)
  <div class="pp-cal-week">
    @foreach($week as $cell)
      @php $isToday = $cell['date']->isToday(); $ev = $cell['events']; @endphp
      <div class="pp-cal-cell {{ $cell['in'] ? '' : 'is-out' }} {{ $isToday ? 'is-today' : '' }} {{ $cell['date']->isWeekend() ? 'is-we' : '' }}">
        <div class="pp-cal-d">{{ $cell['date']->day }}</div>
        @foreach(array_slice($ev, 0, 3) as $e)
          <div class="pp-cal-ev pp-cal-{{ $e['type'] }}" data-type="{{ $e['type'] }}" title="{{ $e['label'] }}{{ $e['detail'] ? ' · ' . $e['detail'] : '' }}">{{ $e['label'] }}</div>
        @endforeach
        @if(count($ev) > 3)
          <div class="pp-cal-more" title="{{ collect($ev)->slice(3)->map(fn ($e) => $e['label'])->implode(', ') }}">+{{ count($ev) - 3 }} {{ __('lagi') }}</div>
        @endif
      </div>
    @endforeach
  </div>
  @endforeach
</div>

<div class="card mt-3">
  <div class="card-header font-weight-bold">{{ __('Agenda bulan ini') }}</div>
  <div class="card-body p-0">
    @forelse($agenda as $date => $list)
      @php $d = \Carbon\Carbon::parse($date)->locale($loc); @endphp
      <div class="pp-ag" data-ag>
        <div class="pp-ag-date {{ $d->isToday() ? 'is-today' : '' }}"><b>{{ $d->day }}</b><span>{{ $d->isoFormat('ddd') }}</span></div>
        <div class="pp-ag-list">
          @foreach($list as $e)
            <div class="pp-ag-item" data-type="{{ $e['type'] }}"><span class="pp-ag-dot pp-cal-{{ $e['type'] }}"></span><span>{{ $e['label'] }}@if($e['detail']) <small class="text-muted">· {{ $e['detail'] }}</small>@endif</span></div>
          @endforeach
        </div>
      </div>
    @empty
      <div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada acara bulan ini') }}</div><div class="pp-empty-sub">{{ __('Libur, cuti rekan, dan ulang tahun akan tampil di sini.') }}</div></div>
    @endforelse
  </div>
</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('[data-cal-toggle]').forEach(function (cb) {
  cb.addEventListener('change', function () {
    var t = cb.getAttribute('data-cal-toggle');
    document.querySelectorAll('.pp-cal-ev[data-type="' + t + '"], .pp-ag-item[data-type="' + t + '"]').forEach(function (el) { el.style.display = cb.checked ? '' : 'none'; });
    document.querySelectorAll('[data-ag]').forEach(function (r) { r.style.display = r.querySelector('.pp-ag-item:not([style*="none"])') ? '' : 'none'; });
  });
});
</script>
@endsection
