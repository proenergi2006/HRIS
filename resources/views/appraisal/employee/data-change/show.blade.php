@extends('layouts.grain')
@section('title', __('Detail Pengajuan Perubahan Data'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('appraisal.employee-data-changes.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="row">
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="card-header font-weight-bold d-flex justify-content-between">
        <span>{{ $changeRequest->fieldLabel() }}</span>
        <span class="badge badge-{{ \App\Models\EmployeeDataChangeRequest::$statusBadges[$changeRequest->status] ?? 'secondary' }}">
          {{ \App\Models\EmployeeDataChangeRequest::$statusLabels[$changeRequest->status] ?? $changeRequest->status }}
        </span>
      </div>
      <div class="card-body">
        <dl class="row mb-3">
          <dt class="col-sm-4 text-muted">{{ __('Karyawan') }}</dt><dd class="col-sm-8">{{ $changeRequest->employee?->name }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Nilai Sekarang') }}</dt><dd class="col-sm-8">{{ $changeRequest->old_value ?: '(kosong)' }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Nilai Baru') }}</dt><dd class="col-sm-8">{{ $changeRequest->new_value }}</dd>
          @if($changeRequest->reason)
            <dt class="col-sm-4 text-muted">{{ __('Alasan') }}</dt><dd class="col-sm-8">{{ $changeRequest->reason }}</dd>
          @endif
          @if($changeRequest->status === 'rejected' && $changeRequest->notes_rejection)
            <dt class="col-sm-4 text-muted">{{ __('Alasan Ditolak') }}</dt><dd class="col-sm-8 text-danger">{{ $changeRequest->notes_rejection }}</dd>
          @endif
        </dl>

        @if($changeRequest->isDraft())
          <hr>
          <form method="POST" action="{{ route('appraisal.employee-data-changes.submit', $changeRequest) }}">@csrf
            <button class="btn btn-success">{{ __('Ajukan untuk Persetujuan') }}</button>
          </form>
        @endif
        @if(in_array($changeRequest->status, ['draft','rejected','cancelled']))
          <form method="POST" action="{{ route('appraisal.employee-data-changes.destroy', $changeRequest) }}" class="mt-2" onsubmit="return confirm('{{ __('Hapus pengajuan ini?') }}')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">{{ __('Hapus') }}</button>
          </form>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header font-weight-bold">{{ __('Alur Persetujuan') }}</div>
      <div class="card-body">
        @php $ar = $changeRequest->approvalRequest; @endphp
        @if(!$ar)
          <p class="text-muted small mb-0">{{ __('Belum diajukan.') }}</p>
        @else
          <ol class="list-unstyled mb-0">
            @foreach($ar->steps as $s)
              <li class="d-flex mb-3">
                <span class="mr-3">
                  @if($s->status === 'approved')<i class="gd-check text-success"></i>
                  @elseif($s->status === 'rejected')<i class="gd-close text-danger"></i>
                  @elseif($s->status === 'skipped')<i class="gd-minus text-muted"></i>
                  @else<i class="gd-time text-warning"></i>@endif
                </span>
                <div>
                  <div class="font-weight-bold small">{{ __('Step :step_order — :approver_label', ['step_order' => $s->step_order, 'approver_label' => $s->approver_label]) }}</div>
                  <div class="small text-muted">{{ $s->approver?->name ?? '—' }}
                    @if($s->acted_at) · {{ ucfirst($s->status) }} {{ $s->acted_at->format('d/m/Y H:i') }}@endif</div>
                  @if($s->notes)<div class="small font-italic">"{{ $s->notes }}"</div>@endif
                </div>
              </li>
            @endforeach
          </ol>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
