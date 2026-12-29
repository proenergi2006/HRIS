@extends('layouts.grain')
@section('title', __('Detail Surat'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('appraisal.employee-letters.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="card">
  <div class="card-header font-weight-bold d-flex justify-content-between align-items-center">
    <span>{{ $letter->title }}</span>
    <a href="{{ route('appraisal.employee-letters.pdf', $letter) }}" class="btn btn-sm btn-outline-info"><i class="gd-download mr-1"></i> {{ __('Unduh PDF') }}</a>
  </div>
  <div class="card-body">
    <dl class="row mb-3">
      <dt class="col-sm-3 text-muted">{{ __('No. Surat') }}</dt><dd class="col-sm-9">{{ $letter->letter_number }}</dd>
      <dt class="col-sm-3 text-muted">{{ __('Karyawan') }}</dt><dd class="col-sm-9">{{ $letter->employee?->name }}</dd>
      <dt class="col-sm-3 text-muted">{{ __('Kategori') }}</dt><dd class="col-sm-9">{{ $letter->categoryLabel() }}</dd>
      <dt class="col-sm-3 text-muted">{{ __('Tanggal Terbit') }}</dt><dd class="col-sm-9">{{ $letter->issued_date?->format('d/m/Y') }}</dd>
      <dt class="col-sm-3 text-muted">{{ __('Diterbitkan Oleh') }}</dt><dd class="col-sm-9">{{ $letter->issuedBy?->name ?? '—' }}</dd>
    </dl>
    <hr>
    <div style="white-space:pre-wrap">{{ $letter->body }}</div>

    <form method="POST" action="{{ route('appraisal.employee-letters.destroy', $letter) }}" class="mt-3" onsubmit="return confirm('{{ __('Hapus surat ini?') }}')">
      @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">{{ __('Hapus') }}</button>
    </form>
  </div>
</div>
@endsection
