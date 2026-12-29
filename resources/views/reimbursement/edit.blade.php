@extends('layouts.grain')
@section('title', __('Edit Pengajuan Reimbursement'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <a href="{{ route('reimbursement.show', $reimbursement) }}" class="btn btn-outline-secondary btn-sm">
    <i class="gd-angle-left mr-1"></i> {{ __('Kembali') }}
  </a>
</div>

@if($balance)
<div class="alert alert-info mb-3 py-2">
  {{ __('Sisa saldo medical :period_year:', ['period_year' => $balance->period_year]) }} <strong>Rp {{ number_format($balance->remaining_balance, 0, ',', '.') }}</strong>
</div>
@endif

<form method="POST" action="{{ route('reimbursement.update', $reimbursement) }}" enctype="multipart/form-data" id="reimb-form">
@csrf @method('PUT')
@include('reimbursement._form', ['editing' => true])
</form>
@endsection

@section('scripts')
@include('reimbursement._form_scripts')
@endsection
