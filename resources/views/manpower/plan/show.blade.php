@extends('layouts.grain')
@section('title', __('Detail Rencana Manpower'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('manpower.plans.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="row">
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="card-header font-weight-bold d-flex justify-content-between">
        <span>{{ $plan->scopeLabel() }} — {{ $plan->periodLabel() }}</span>
        <span class="badge badge-{{ \App\Models\ManpowerPlan::$statusBadges[$plan->status] ?? 'secondary' }}">
          {{ \App\Models\ManpowerPlan::$statusLabels[$plan->status] ?? $plan->status }}
        </span>
      </div>
      <div class="card-body">
        <dl class="row mb-3">
          <dt class="col-sm-4 text-muted">{{ __('Perusahaan') }}</dt><dd class="col-sm-8">{{ $plan->company?->short_name ?? $plan->company?->name }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Departemen') }}</dt><dd class="col-sm-8">{{ $plan->department?->name ?? '—' }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Section') }}</dt><dd class="col-sm-8">{{ $plan->section?->name ?? '—' }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Jabatan') }}</dt><dd class="col-sm-8">{{ $plan->position?->name ?? '—' }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Rencana Headcount') }}</dt><dd class="col-sm-8">{{ $plan->planned_headcount }}</dd>
          <dt class="col-sm-4 text-muted">{{ __('Aktual Sekarang') }}</dt><dd class="col-sm-8">{{ $plan->actualHeadcount() }}</dd>
          @if($plan->isApproved())
            @php $committed = $plan->committedHeadcount(); $remaining = $plan->planned_headcount - $plan->actualHeadcount() - $committed; @endphp
            <dt class="col-sm-4 text-muted">{{ __('Sedang Direkrut') }}</dt><dd class="col-sm-8">{{ $committed }} <span class="small text-muted">{{ __('(requisition tambahan/posisi baru aktif)') }}</span></dd>
            <dt class="col-sm-4 text-muted">{{ __('Sisa Kuota') }}</dt>
            <dd class="col-sm-8 {{ $remaining < 0 ? 'text-danger font-weight-bold' : ($remaining === 0 ? 'text-warning' : 'text-success') }}">{{ $remaining }}</dd>
          @endif
          <dt class="col-sm-4 text-muted">{{ __('Diajukan Oleh') }}</dt><dd class="col-sm-8">{{ $plan->requestedBy?->name ?? '—' }}</dd>
          @if($plan->notes)
            <dt class="col-sm-4 text-muted">{{ __('Catatan') }}</dt><dd class="col-sm-8">{{ $plan->notes }}</dd>
          @endif
          @if($plan->status === 'rejected' && $plan->notes_rejection)
            <dt class="col-sm-4 text-muted">{{ __('Alasan Ditolak') }}</dt><dd class="col-sm-8 text-danger">{{ $plan->notes_rejection }}</dd>
          @endif
        </dl>

        @if($plan->isDraft())
          <hr>
          <form method="POST" action="{{ route('manpower.plans.submit', $plan) }}">@csrf
            <button class="btn btn-success">{{ __('Ajukan untuk Persetujuan') }}</button>
            <a href="{{ route('manpower.plans.edit', $plan) }}" class="btn btn-outline-secondary">{{ __('Edit') }}</a>
          </form>
        @endif

        @can('manpower-plan.create')
        @if($plan->isApproved())
          <hr>
          <div class="font-weight-bold small mb-2">{{ __('Revisi Kuota') }}</div>
          <p class="small text-muted mb-2">
            {{ __('Rencana yang sudah disetujui tidak lewat approval lagi kalau angkanya perlu diperbarui (mis. rencana lama ketinggalan dari kondisi riil). Unit/periode tidak bisa diubah di sini — buat rencana baru kalau itu yang salah.') }}
          </p>
          <form method="POST" action="{{ route('manpower.plans.revise', $plan) }}" class="form-row align-items-end">
            @csrf @method('PUT')
            <div class="form-group col-md-4">
              <label class="small">{{ __('Rencana Headcount Baru') }}</label>
              <input type="number" name="planned_headcount" min="0" class="form-control form-control-sm"
                     value="{{ $plan->planned_headcount }}" required>
            </div>
            <div class="form-group col-md-5">
              <label class="small">{{ __('Catatan Revisi') }}</label>
              <input type="text" name="notes" class="form-control form-control-sm" value="{{ $plan->notes }}" placeholder="{{ __('mis. disesuaikan dgn kondisi riil Agu 2026') }}">
            </div>
            <div class="form-group col-md-3">
              <button class="btn btn-sm btn-warning btn-block">{{ __('Simpan Revisi') }}</button>
            </div>
          </form>
        @endif
        @endcan

        @if(in_array($plan->status, ['draft','rejected','cancelled']))
          <form method="POST" action="{{ route('manpower.plans.destroy', $plan) }}" class="mt-2" onsubmit="return confirm('{{ __('Hapus rencana ini?') }}')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">{{ __('Hapus') }}</button>
          </form>
        @endif
      </div>
    </div>

    @if($plan->requisitions->isNotEmpty())
    <div class="card mb-4">
      <div class="card-header font-weight-bold">{{ __('Job Requisition Tertaut') }}</div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="thead-light"><tr><th class="pl-3">{{ __('Judul') }}</th><th>{{ __('Tipe') }}</th><th class="text-center">{{ __('Headcount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
          <tbody>
          @php $tt = ['replacement' => 'Pengganti', 'additional' => 'Tambahan', 'new_position' => 'Posisi Baru']; @endphp
          @foreach($plan->requisitions as $r)
            <tr>
              <td class="pl-3">{{ $r->title }}</td>
              <td class="small">{{ $tt[$r->request_type] ?? $r->request_type }}</td>
              <td class="text-center">{{ $r->headcount_requested }}</td>
              <td><span class="badge badge-{{ \App\Models\JobRequisition::$statusBadges[$r->status] ?? 'secondary' }}">{{ \App\Models\JobRequisition::$statusLabels[$r->status] ?? $r->status }}</span></td>
              <td class="pr-3 text-right"><a href="{{ route('recruitment.requisitions.show', $r) }}" class="btn btn-xs btn-outline-secondary">{{ __('Detail') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header font-weight-bold">{{ __('Alur Persetujuan') }}</div>
      <div class="card-body">
        @php $ar = $plan->approvalRequest; @endphp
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
