@extends('layouts.grain')
@section('title', __('Izin Datang / Pulang'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Izin Datang / Pulang') }}</div>
    <small class="text-muted">{{ __('Setelah disetujui atasan, jam izin dipakai sebagai batas terlambat (datang siang) atau pulang cepat pada absensi hari itu.') }}</small>
  </div>
  <a href="{{ route('hr.attendance-permits.create') }}" class="btn btn-primary btn-sm">
    <i class="gd-plus mr-1"></i> {{ __('Ajukan Izin') }}
  </a>
</div>

<div class="card">
  <div class="card-body">
    @if($requests->isEmpty())
      <p class="text-muted small mb-0">{{ __('Belum ada pengajuan.') }}</p>
    @else
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr>
              @if($isHr)<th>{{ __('Karyawan') }}</th>@endif
              <th>{{ __('Tanggal') }}</th><th>{{ __('Jenis') }}</th><th class="text-center">{{ __('Jam') }}</th><th>{{ __('Alasan') }}</th><th>{{ __('Status') }}</th><th></th>
            </tr>
          </thead>
          <tbody>
          @foreach($requests as $r)
            <tr>
              @if($isHr)<td>{{ $r->employee?->name }}</td>@endif
              <td>{{ $r->date?->format('d/m/Y') }}</td>
              <td>{{ $r->typeLabel() }}</td>
              <td class="text-center">{{ $r->timeLabel() }}</td>
              <td class="small text-muted">{{ \Illuminate\Support\Str::limit($r->reason, 40) ?: '—' }}</td>
              <td><span class="badge badge-{{ \App\Models\AttendancePermit::$statusBadges[$r->status] ?? 'secondary' }}">{{ \App\Models\AttendancePermit::$statusLabels[$r->status] ?? $r->status }}</span></td>
              <td><a href="{{ route('hr.attendance-permits.show', $r) }}" class="btn btn-xs btn-outline-secondary">{{ __('Detail') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
