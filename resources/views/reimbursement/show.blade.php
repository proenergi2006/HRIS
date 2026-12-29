@extends('layouts.grain')
@section('title', __('Detail Pengajuan Reimbursement'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center">
  <a href="{{ route('reimbursement.index') }}" class="btn btn-outline-secondary btn-sm">
    <i class="gd-angle-left mr-1"></i> {{ __('Kembali') }}
  </a>
  <div>
    @if($reimbursement->isDraft())
      <a href="{{ route('reimbursement.edit', $reimbursement) }}" class="btn btn-sm btn-outline-warning mr-1">
        <i class="gd-pencil mr-1"></i> {{ __('Edit') }}
      </a>
      <form method="POST" action="{{ route('reimbursement.submit', $reimbursement) }}" class="d-inline" id="form-submit-reimb">
        @csrf
        <button type="button" class="btn btn-sm btn-success"
                data-confirm="Pengajuan {{ $reimbursement->request_number }} (Rp {{ number_format($reimbursement->total_claim, 0, ',', '.') }}) akan dikirim untuk disetujui. Setelah disubmit tidak bisa diedit kembali."
                data-confirm-title="{{ __('Submit Pengajuan?') }}"
                data-confirm-type="primary"
                data-confirm-ok="Ya, Submit"
                data-form="form-submit-reimb">
          <i class="gd-arrow-up mr-1"></i> {{ __('Submit Pengajuan') }}
        </button>
      </form>
    @endif
    @if($reimbursement->isPending())
      <form method="POST" action="{{ route('reimbursement.cancel', $reimbursement) }}" class="d-inline" onsubmit="return confirm('{{ __('Batalkan pengajuan ini?') }}')">
        @csrf
        <button class="btn btn-sm btn-outline-danger mr-1"><i class="gd-close mr-1"></i>{{ __('Batalkan') }}</button>
      </form>
    @endif
    <a href="{{ route('reimbursement.pdf', $reimbursement) }}" target="_blank" class="btn btn-sm btn-outline-secondary ml-1">
      <i class="gd-export mr-1"></i> {{ __('Download PDF') }}
    </a>
  </div>
</div>

{{-- Status + Info --}}
<div class="card mb-3">
  <div class="card-body">
    <div class="row">
      <div class="col-sm-3">
        <div class="text-muted small">{{ __('No. Pengajuan') }}</div>
        <div class="font-weight-bold">{{ $reimbursement->request_number }}</div>
      </div>
      <div class="col-sm-2">
        <div class="text-muted small">{{ __('Tanggal') }}</div>
        <div>{{ $reimbursement->request_date->format('d M Y') }}</div>
      </div>
      <div class="col-sm-2">
        <div class="text-muted small">{{ __('Untuk') }}</div>
        <div>{{ \App\Models\Reimbursement\ReimbursementRequest::$medicalForLabels[$reimbursement->medical_for] }}</div>
      </div>
      <div class="col-sm-2">
        <div class="text-muted small">{{ __('Status') }}</div>
        <span class="badge badge-{{ \App\Models\Reimbursement\ReimbursementRequest::$statusBadges[$reimbursement->status] ?? 'secondary' }}">
          {{ \App\Models\Reimbursement\ReimbursementRequest::$statusLabels[$reimbursement->status] ?? ucfirst($reimbursement->status) }}
        </span>
      </div>
      <div class="col-sm-3 text-right">
        <div class="text-muted small">{{ __('Total Klaim') }}</div>
        <div class="h4 font-weight-bold text-primary mb-0">Rp {{ number_format($reimbursement->total_claim, 0, ',', '.') }}</div>
      </div>
    </div>
    @if($reimbursement->notes)
      <hr class="my-2">
      <small class="text-muted">{{ __('Catatan: :notes', ['notes' => $reimbursement->notes]) }}</small>
    @endif
    @if($reimbursement->isRejected() && $reimbursement->rejection_reason)
      <div class="alert alert-danger mt-2 mb-0 py-2">
        <strong>{{ __('Alasan penolakan:') }}</strong> {{ $reimbursement->rejection_reason }}
      </div>
    @endif
    @if($reimbursement->isApproved())
      <div class="alert alert-success mt-2 mb-0 py-2">
        {{ __('Disetujui') }}
        @if($reimbursement->approver) oleh <strong>{{ $reimbursement->approver->name }}</strong>@endif
        @if($reimbursement->approved_at) pada {{ $reimbursement->approved_at->format('d M Y, H:i') }}@endif
        @if($reimbursement->payment_period_label)
          <br>{{ __('Akan dibayarkan pada periode gaji') }} <strong>{{ $reimbursement->payment_period_label }}</strong>.
        @endif
      </div>
    @endif
  </div>
</div>

@if($reimbursement->isPending() && $reimbursement->approvalRequest)
<div class="card mb-3">
  <div class="card-header font-weight-bold">{{ __('Alur Persetujuan') }}</div>
  <div class="card-body py-2">
    <ol class="list-unstyled mb-0">
      @foreach($reimbursement->approvalRequest->steps as $s)
        <li class="d-flex mb-2">
          <span class="mr-3" style="width:20px">
            @if($s->status === 'approved')<i class="gd-check text-success"></i>
            @elseif($s->status === 'rejected')<i class="gd-close text-danger"></i>
            @elseif($s->status === 'skipped')<i class="gd-minus text-muted"></i>
            @else<i class="gd-time text-warning"></i>@endif
          </span>
          <div>
            <div class="font-weight-bold small">{{ __('Step :step_order — :approver_label', ['step_order' => $s->step_order, 'approver_label' => $s->approver_label]) }}</div>
            <small class="text-muted">{{ $s->approver?->name ?? ($s->approver_type === 'specific_role' ? 'berbasis role' : '—') }}
              @if($s->acted_at) · {{ ucfirst($s->status) }} {{ $s->acted_at->format('d/m/Y H:i') }}@endif</small>
          </div>
        </li>
      @endforeach
    </ol>
  </div>
</div>
@endif

{{-- Saldo --}}
@if($balance)
<div class="row mb-3">
  <div class="col-sm-4"><div class="card text-center py-2">
    <div class="text-muted small">{{ __('Saldo Awal :period_year', ['period_year' => $balance->period_year]) }}</div>
    <div class="font-weight-bold text-primary">Rp {{ number_format($balance->initial_balance, 0, ',', '.') }}</div>
  </div></div>
  <div class="col-sm-4"><div class="card text-center py-2">
    <div class="text-muted small">{{ __('Terpakai') }}</div>
    <div class="font-weight-bold text-danger">Rp {{ number_format($balance->used_balance, 0, ',', '.') }}</div>
  </div></div>
  <div class="col-sm-4"><div class="card text-center py-2">
    <div class="text-muted small">{{ __('Sisa Saldo') }}</div>
    <div class="font-weight-bold text-success">Rp {{ number_format($balance->remaining_balance, 0, ',', '.') }}</div>
  </div></div>
</div>
@endif

{{-- Items Table --}}
<div class="card mb-3">
  <div class="card-header font-weight-bold">{{ __('Rincian Biaya') }}</div>
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-bordered table-sm mb-0" style="min-width:1200px;font-size:.82rem">
      <thead class="thead-light">
        <tr>
          <th>{{ __('Nama Pasien') }}</th>
          <th>{{ __('Tgl Berobat') }}</th>
          <th>{{ __('Faskes / RS') }}</th>
          <th>{{ __('Diagnosa') }}</th>
          @foreach(\App\Models\Reimbursement\ReimbursementItem::AMOUNT_FIELDS as $key => $lbl)
            <th class="text-right">{{ $lbl }}</th>
          @endforeach
          <th class="text-right">{{ __('Total') }}</th>
        </tr>
      </thead>
      <tbody>
      @foreach($reimbursement->items as $item)
        <tr>
          <td>{{ $item->patient_name }}</td>
          <td>{{ $item->treatment_date->format('d/m/Y') }}</td>
          <td>{{ $item->institution }}</td>
          <td>{{ $item->diagnose ?? '-' }}</td>
          @foreach(array_keys(\App\Models\Reimbursement\ReimbursementItem::AMOUNT_FIELDS) as $field)
            <td class="text-right">{{ $item->$field > 0 ? number_format($item->$field, 0, ',', '.') : '-' }}</td>
          @endforeach
          <td class="text-right font-weight-bold">{{ number_format($item->total_claim, 0, ',', '.') }}</td>
        </tr>
      @endforeach
      </tbody>
      <tfoot class="table-light font-weight-bold">
        <tr>
          <td colspan="4" class="text-right">{{ __('Grand Total') }}</td>
          @foreach(array_keys(\App\Models\Reimbursement\ReimbursementItem::AMOUNT_FIELDS) as $field)
            @php $colSum = $reimbursement->items->sum($field) @endphp
            <td class="text-right">{{ $colSum > 0 ? number_format($colSum, 0, ',', '.') : '-' }}</td>
          @endforeach
          <td class="text-right">Rp {{ number_format($reimbursement->total_claim, 0, ',', '.') }}</td>
        </tr>
      </tfoot>
    </table>
    </div>
  </div>
</div>

{{-- Attachments --}}
@php
  $docTypes   = \App\Models\Reimbursement\ReimbursementAttachment::$docTypes;
  $attByType  = $reimbursement->attachments->keyBy('doc_type');
  $hasAtt     = $reimbursement->attachments->isNotEmpty();
@endphp
@if($hasAtt)
<div class="card">
  <div class="card-header font-weight-bold">{{ __('Dokumen Pendukung') }}</div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead class="thead-light">
        <tr>
          <th style="width:220px">{{ __('Jenis Dokumen') }}</th>
          <th>{{ __('File') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($docTypes as $type => $label)
          @if(isset($attByType[$type]))
          <tr>
            <td class="font-weight-bold" style="font-size:.88rem">{{ $label }}</td>
            <td>
              <a href="{{ route('reimbursement.attachment', [$reimbursement, $attByType[$type]]) }}"
                 target="_blank" class="btn btn-xs btn-outline-primary">
                <i class="gd-clip mr-1"></i>{{ $attByType[$type]->file_name }}
              </a>
            </td>
          </tr>
          @endif
        @endforeach
        {{-- Legacy attachments without doc_type --}}
        @foreach($reimbursement->attachments->whereNull('doc_type') as $att)
        <tr>
          <td class="text-muted" style="font-size:.88rem">{{ __('Lampiran') }}</td>
          <td>
            <a href="{{ route('reimbursement.attachment', [$reimbursement, $att]) }}"
               target="_blank" class="btn btn-xs btn-outline-secondary">
              <i class="gd-clip mr-1"></i>{{ $att->file_name }}
            </a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection
