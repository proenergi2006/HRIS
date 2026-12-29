@extends('layouts.grain')
@section('title', __('Riwayat Persetujuan'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('approval.inbox.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>
<div class="h3 mb-4">{{ __('Riwayat Persetujuan') }}</div>

<div class="row">
  <div class="col-lg-6">
    <div class="card mb-4">
      <div class="card-header font-weight-bold">{{ __('Pengajuan Saya') }}</div>
      <div class="card-body">
        <table class="table table-sm mb-0">
          <thead class="thead-light"><tr><th>{{ __('Jenis') }}</th><th>{{ __('Ringkasan') }}</th><th>{{ __('Status') }}</th></tr></thead>
          <tbody>
          @forelse($submitted as $r)
            <tr>
              <td class="small">{{ $r->type_label }}</td>
              <td class="small">{{ $r->summary }}</td>
              <td><span class="badge badge-{{ \App\Models\Approval\ApprovalRequest::$statusBadges[$r->status] ?? 'secondary' }}">{{ \App\Models\Approval\ApprovalRequest::$statusLabels[$r->status] ?? $r->status }}</span></td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-muted small py-2">{{ __('Belum ada.') }}</td></tr>
          @endforelse
          </tbody>
        </table>
        {{ $submitted->links() }}
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card mb-4">
      <div class="card-header font-weight-bold">{{ __('Yang Saya Tindak') }}</div>
      <div class="card-body">
        <table class="table table-sm mb-0">
          <thead class="thead-light"><tr><th>{{ __('Jenis') }}</th><th>{{ __('Ringkasan') }}</th><th>{{ __('Aksi') }}</th><th>{{ __('Waktu') }}</th></tr></thead>
          <tbody>
          @forelse($acted as $s)
            <tr>
              <td class="small">{{ $s->request->type_label }}</td>
              <td class="small">{{ $s->request->summary }}</td>
              <td><span class="badge badge-{{ $s->status === 'approved' ? 'success' : 'danger' }}">{{ ucfirst($s->status) }}</span></td>
              <td class="small">{{ $s->acted_at?->format('d/m/Y H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted small py-2">{{ __('Belum ada.') }}</td></tr>
          @endforelse
          </tbody>
        </table>
        {{ $acted->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
