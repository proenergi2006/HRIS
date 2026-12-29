@extends('layouts.grain')
@section('title', __('Detail Izin Datang / Pulang'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('hr.attendance-permits.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="row">
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="card-header font-weight-bold d-flex justify-content-between">
        <span>{{ $permit->typeLabel() }} {{ $permit->date?->format('d/m/Y') }}</span>
        <span class="badge badge-{{ \App\Models\AttendancePermit::$statusBadges[$permit->status] ?? 'secondary' }}">
          {{ \App\Models\AttendancePermit::$statusLabels[$permit->status] ?? $permit->status }}
        </span>
      </div>
      <div class="card-body">
        <dl class="row mb-3">
          <dt class="col-sm-4 text-muted">{{ __('Karyawan') }}</dt><dd class="col-sm-8">{{ $permit->employee?->name }}</dd>
          <dt class="col-sm-4 text-muted">{{ $permit->type === 'pulang_cepat' ? 'Pulang paling cepat' : 'Datang paling lambat' }}</dt><dd class="col-sm-8">{{ $permit->timeLabel() }}</dd>
          @if($permit->reason)
            <dt class="col-sm-4 text-muted">{{ __('Alasan') }}</dt><dd class="col-sm-8">{{ $permit->reason }}</dd>
          @endif
          @if($permit->status === 'rejected' && $permit->notes)
            <dt class="col-sm-4 text-muted">{{ __('Catatan Penolakan') }}</dt><dd class="col-sm-8 text-danger">{{ $permit->notes }}</dd>
          @endif
        </dl>

        @if($permit->isDraft())
          <hr>
          <form method="POST" action="{{ route('hr.attendance-permits.submit', $permit) }}">@csrf
            <button class="btn btn-success">{{ __('Ajukan untuk Persetujuan') }}</button>
          </form>
        @endif
        @if(in_array($permit->status, ['draft','rejected','cancelled']))
          <form method="POST" action="{{ route('hr.attendance-permits.destroy', $permit) }}" class="mt-2" onsubmit="return confirm('{{ __('Hapus pengajuan ini?') }}')">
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
        @php $ar = $permit->approvalRequest; @endphp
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
