@extends('layouts.grain')
@section('title', __('Kelola tiket (HR)'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <a class="small" href="{{ route('tickets.index') }}">&lsaquo; {{ __('Tiket HR') }}</a>
    <div class="h3 mb-0">{{ __('Kelola tiket (HR)') }}</div>
  </div>
  <a class="btn btn-sm btn-outline-secondary" href="{{ route('tickets.settings') }}">{{ __('Pengaturan (balasan cepat & penetapan otomatis)') }}</a>
</div>

<div class="pp-kpis mb-3">
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Baru') }}</span><span class="pp-kpi-v">{{ $counts['open'] ?? 0 }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Diproses') }}</span><span class="pp-kpi-v">{{ $counts['in_progress'] ?? 0 }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Lewat batas jawab') }}</span><span class="pp-kpi-v {{ $overdue ? 'text-danger' : '' }}">{{ $overdue }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Selesai') }}</span><span class="pp-kpi-v">{{ ($counts['resolved'] ?? 0) + ($counts['closed'] ?? 0) }}</span></div>
</div>

<form method="GET" class="d-flex flex-wrap mb-2" style="gap:.5rem">
  <select name="status" class="form-control form-control-sm" style="width:auto" onchange="this.form.submit()">
    <option value="active" @selected($status === 'active')>{{ __('Aktif (baru + diproses)') }}</option>
    @foreach(\App\Models\HrTicket::$statuses as $k => $lbl)<option value="{{ $k }}" @selected($status === $k)>{{ __($lbl) }}</option>@endforeach
    <option value="all" @selected($status === 'all')>{{ __('Semua') }}</option>
  </select>
  <select name="kategori" class="form-control form-control-sm" style="width:auto" onchange="this.form.submit()">
    <option value="">{{ __('Semua kategori') }}</option>
    @foreach(\App\Models\HrTicket::$categories as $k => $lbl)<option value="{{ $k }}" @selected($kategori === $k)>{{ __($lbl) }}</option>@endforeach
  </select>
  <input name="q" value="{{ $q }}" class="form-control form-control-sm" style="width:220px" placeholder="{{ __('Cari subjek / nama…') }}">
  <button class="btn btn-sm btn-outline-secondary">{{ __('Cari') }}</button>
</form>

<div class="card"><div class="card-body p-0">
@if($tickets->isEmpty())
  <div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada tiket.') }}</div></div>
@else
  <div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Subjek') }}</th><th>{{ __('Pemohon') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Status') }}</th><th>{{ __('Penanggung jawab') }}</th><th>{{ __('Batas jawab') }}</th></tr></thead>
    <tbody>
    @foreach($tickets as $t)
      <tr>
        <td class="align-middle"><a class="font-weight-bold" href="{{ route('tickets.show', $t) }}">{{ $t->subject }}</a><div class="small text-muted">{{ $t->created_at->format('d/m/Y H:i') }} · {{ $t->replies_count }} {{ __('balasan') }}</div></td>
        <td class="align-middle small">{{ $t->employee?->name }}</td>
        <td class="align-middle small">{{ $t->categoryLabel() }}</td>
        <td class="align-middle"><span class="badge badge-{{ \App\Models\HrTicket::$badges[$t->status] ?? 'secondary' }}">{{ $t->statusLabel() }}</span></td>
        <td class="align-middle small">{{ $t->assignee?->name ?? '–' }}</td>
        <td class="align-middle small {{ $t->isOverdue() ? 'text-danger font-weight-bold' : '' }}">{{ $t->isActive() && $t->due_at ? $t->due_at->format('d/m/Y') : '–' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
</div></div>
@endsection
