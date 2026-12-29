@extends('layouts.grain')
@section('title', $cfg['label'])

@section('content')
@include('components.notification')

<div class="card mb-3 mb-md-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div class="h3 mb-0">{{ __('Pengajuan :label', ['label' => $cfg['label']]) }}</div>
      <a href="{{ route('approval.hr-request.create', $kind) }}" class="btn btn-primary"><i class="gd-plus mr-1"></i>{{ __('Buat Pengajuan') }}</a>
    </div>

    <div class="table-responsive">
      <table class="table table-sm">
        <thead class="thead-light"><tr><th>{{ __('Karyawan') }}</th><th>{{ __('Ringkasan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Persetujuan') }}</th><th style="width:120px"></th></tr></thead>
        <tbody>
        @forelse($requests as $r)
          <tr>
            <td class="align-middle">{{ $r->employee?->name ?? '-' }}</td>
            <td class="align-middle small">{{ $r->approvalSummary() }}</td>
            <td class="align-middle"><span class="badge badge-{{ ['draft'=>'secondary','pending'=>'warning','approved'=>'success','rejected'=>'danger','cancelled'=>'secondary'][$r->status] ?? 'secondary' }}">{{ ucfirst($r->status) }}</span></td>
            <td class="align-middle small">
              @php $ar = $r->approvalRequest; @endphp
              @if($ar)
                Step {{ $ar->current_step_order }} / {{ $ar->steps->count() }}
              @else — @endif
            </td>
            <td class="align-middle">
              <a href="{{ route('approval.hr-request.show', [$kind, $r->id]) }}" class="btn btn-xs btn-outline-secondary">{{ __('Detail') }}</a>
              @if($r->status === 'draft')
                <a href="{{ route('approval.hr-request.edit', [$kind, $r->id]) }}" class="btn btn-xs btn-outline-warning">{{ __('Edit') }}</a>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-muted small py-3">{{ __('Belum ada pengajuan.') }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    {{ $requests->links() }}
  </div>
</div>
@endsection
