@extends('layouts.grain')
@section('title', __('Tim Saya'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <div class="h3 mb-0">{{ __('Tim Saya') }}</div>
  <small class="text-muted">{{ __('Bawahan langsung Anda · status hari ini') }}</small>
</div>
@if($rows->isEmpty())
  <div class="card"><div class="pp-empty"><div class="pp-empty-title">{{ __('Anda belum memiliki bawahan langsung.') }}</div><div class="pp-empty-sub">{{ __('Halaman ini terisi bila ada karyawan aktif yang atasannya Anda.') }}</div></div></div>
@else
<div class="pp-kpis mb-3">
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Anggota tim') }}</span><span class="pp-kpi-v">{{ $sum['total'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Hadir hari ini') }}</span><span class="pp-kpi-v">{{ $sum['present'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Cuti/izin/sakit') }}</span><span class="pp-kpi-v">{{ $sum['leave'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Kontrak ≤ 60 hari') }}</span><span class="pp-kpi-v">{{ $sum['ending'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Apresiasi 30 hari') }}</span><span class="pp-kpi-v">{{ $sum['kudos'] }}</span></div>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
  <table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Nama') }}</th><th>{{ __('Jabatan') }}</th><th>{{ __('Hari ini') }}</th><th class="text-right">{{ __('Terlambat bulan ini') }}</th><th class="text-right">{{ __('Sisa cuti') }}</th><th>{{ __('Kontrak') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($rows as $r)
      @php $e = $r['e']; $cls = ['present' => 'success', 'late' => 'warning', 'leave' => 'info', 'absent' => 'danger', 'unknown' => 'light'][$r['state']]; @endphp
      <tr>
        <td class="align-middle"><span class="d-inline-flex align-items-center" style="gap:8px">@include('components.avatar', ['name' => $e->name, 'url' => $e->avatarUrl(), 'tone' => 'pp-av-navy'])<a href="{{ route('directory.show', $e) }}">{{ $e->name }}</a></span></td>
        <td class="align-middle small">{{ $e->position?->name ?? '—' }}
          @if($r['onb'])<div><span class="badge badge-info" title="{{ __('Onboarding belum selesai') }}">{{ __('Onboarding') }} {{ $r['onb'][0] }}/{{ $r['onb'][1] }}</span></div>@endif
          @if($r['offb'])<div><span class="badge badge-warning" title="{{ __('Clearance belum selesai') }}">{{ __('Clearance') }} {{ $r['offb'][0] }}/{{ $r['offb'][1] }}</span></div>@endif
          @if($r['cert'])<div><span class="badge badge-warning" title="{{ __('Sertifikasi segera habis / kedaluwarsa') }}">{{ __('Sertifikasi') }}: {{ $r['cert'] }}</span></div>@endif
        </td>
        <td class="align-middle"><span class="badge badge-{{ $cls }}">{{ $r['label'] ?? __('Belum ada data') }}</span></td>
        <td class="align-middle text-right">{{ $r['late_month'] ?: '–' }}</td>
        <td class="align-middle text-right">{{ $r['balance'] !== null ? rtrim(rtrim(number_format($r['balance'], 1, '.', ''), '0'), '.') : '–' }}</td>
        <td class="align-middle small">@if($r['ends_in'] !== null)<span class="text-{{ $r['ends_in'] <= 30 ? 'danger' : 'warning' }}">{{ __(':n hari lagi', ['n' => $r['ends_in']]) }}</span>@else – @endif</td>
        <td class="align-middle text-right"><a class="btn btn-xs btn-outline-secondary" href="{{ route('kudos.index') }}">{{ __('Apresiasi') }}</a></td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div></div></div>
@endif
@endsection
