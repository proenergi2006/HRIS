@extends('layouts.grain')
@section('title', __('Pusat Kerja HR'))

@section('content')
@include('components.notification')
@php $todo = collect($items)->where('count', '>', 0)->count(); @endphp
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Pusat Kerja HR') }}</div>
    <small class="text-muted">{{ $todo ? __(':n hal menunggu tindakan Anda hari ini', ['n' => $todo]) : __('Semua beres. Tidak ada yang menunggu.') }}</small>
  </div>
  <div class="d-flex" style="gap:.5rem">
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('hr.nudges.index') }}">{{ __('Pengingat massal') }}</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('hr.reports.index') }}">{{ __('Laporan terjadwal') }}</a>
  </div>
</div>

<div class="pp-ws-grid mb-3">
@foreach($items as $i)
  <a href="{{ $i['url'] }}" class="pp-ws-card {{ $i['count'] ? 'is-' . $i['tone'] : 'is-zero' }}">
    <span class="pp-ws-n">{{ $i['count'] }}</span>
    <span class="pp-ws-l">{{ $i['label'] }}</span>
    @if($i['hint'] && $i['count'])<span class="pp-ws-h">{{ $i['hint'] }}</span>@endif
  </a>
@endforeach
</div>

<div class="row">
  <div class="col-lg-7 mb-3" id="kontrak">
    <div class="card h-100"><div class="card-header font-weight-bold">{{ __('Kontrak & probation segera berakhir') }}</div>
      <div class="card-body p-0">
      @if($details['contracts']->isEmpty())
        <div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada kontrak yang segera berakhir.') }}</div></div>
      @else
        <div class="table-responsive"><table class="table table-sm mb-0">
          <thead class="thead-light"><tr><th>{{ __('Nama') }}</th><th>{{ __('Status') }}</th><th>{{ __('Berakhir') }}</th><th></th></tr></thead>
          <tbody>
          @foreach($details['contracts'] as $e)
            @php $d = (int) today()->diffInDays($e->contract_end_date, false); @endphp
            <tr>
              <td class="align-middle"><a href="{{ route('appraisal.employees.show', $e) }}">{{ $e->name }}</a><div class="small text-muted">{{ $e->position?->name }} · {{ $e->company?->name }}</div></td>
              <td class="align-middle small">{{ $e->employment_status === 'probation' ? __('Probation') : __('Kontrak') }}</td>
              <td class="align-middle small {{ $d < 0 ? 'text-danger font-weight-bold' : ($d <= 7 ? 'text-danger' : 'text-warning') }}">{{ $e->contract_end_date->format('d/m/Y') }}<div>{{ $d < 0 ? __('lewat :n hari', ['n' => abs($d)]) : __(':n hari lagi', ['n' => $d]) }}</div></td>
              <td class="align-middle text-right"><a class="btn btn-xs btn-primary" href="{{ route('hr.contract-renewal.form', $e) }}">{{ __('Putuskan') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table></div>
      @endif
      </div></div>
  </div>
  <div class="col-lg-5 mb-3">
    <div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Tiket HR terdekat') }}</div>
      <div class="list-group list-group-flush">
      @forelse($details['tickets'] as $t)
        <a href="{{ route('tickets.show', $t) }}" class="list-group-item list-group-item-action py-2">
          <div class="font-weight-bold small">{{ $t->subject }}</div>
          <div class="small text-muted">{{ $t->employee?->name }} · <span class="{{ $t->isOverdue() ? 'text-danger' : '' }}">{{ __('batas') }} {{ $t->due_at?->format('d/m') }}</span></div>
        </a>
      @empty
        <div class="list-group-item small text-muted">{{ __('Tidak ada tiket aktif.') }}</div>
      @endforelse
      </div></div>
    <div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Permintaan surat') }}</div>
      <div class="list-group list-group-flush">
      @forelse($details['letters'] as $l)
        <a href="{{ route('appraisal.letter-requests.index') }}" class="list-group-item list-group-item-action py-2 small"><strong>{{ $l->employee?->name }}</strong> · {{ $l->template?->title }}</a>
      @empty
        <div class="list-group-item small text-muted">{{ __('Tidak ada permintaan.') }}</div>
      @endforelse
      </div></div>
    <div class="card"><div class="card-header font-weight-bold">{{ __('Sertifikasi perlu perhatian') }}</div>
      <div class="list-group list-group-flush">
      @forelse($details['certs'] as $c)
        <a href="{{ route('certifications.overview') }}" class="list-group-item list-group-item-action py-2 small"><strong>{{ $c->employee?->name }}</strong> · {{ $c->name }} <span class="{{ $c->state() === 'expired' ? 'text-danger' : 'text-warning' }}">({{ $c->expires_at->format('d/m/Y') }})</span></a>
      @empty
        <div class="list-group-item small text-muted">{{ __('Semua sertifikasi aman.') }}</div>
      @endforelse
      </div></div>
  </div>
</div>
@endsection
