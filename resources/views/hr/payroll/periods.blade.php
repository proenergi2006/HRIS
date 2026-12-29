@extends('layouts.grain')
@section('title', __('Periode Penggajian'))

@section('content')
@include('components.notification')

<nav class="d-none d-md-block" aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Penggajian') }}</li>
  </ol>
</nav>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Penggajian') }}</div>
  <div class="d-flex" style="gap:.5rem">
    <a href="{{ route('hr.payroll.components', ['company_id' => $companyId]) }}" class="btn btn-outline-secondary btn-sm">{{ __('Komponen Gaji') }}</a>
    <a href="{{ route('hr.payroll.salary.index', ['company_id' => $companyId]) }}" class="btn btn-outline-secondary btn-sm">{{ __('Struktur Gaji') }}</a>
    <a href="{{ route('hr.payroll.bukti-potong', ['company_id' => $companyId]) }}" class="btn btn-outline-secondary btn-sm">{{ __('Bukti Potong PPh21') }}</a>
    <a href="{{ route('hr.payroll.create') }}" class="btn btn-primary btn-sm">
      <i class="gd-plus mr-1"></i> {{ __('Buat Periode') }}
    </a>
  </div>
</div>

<div class="alert alert-warning d-flex align-items-start" style="gap:.5rem">
  <i class="gd-alert mt-1"></i>
  <div>
    <strong>{!! __('PPh21 &amp; BPJS dihitung otomatis (metode TER).') !!}</strong>
    {{ __('Tabel tarif masih perkiraan/ilustratif —') }} <strong>{{ __('wajib divalidasi paralel dengan jPayroll') }}</strong>
    {{ __('sebelum dipakai untuk penggajian resmi.') }}
    @can('master-data.edit')
      <a href="{{ route('master.ter-brackets.index') }}">{{ __('Cek/ubah tabel tarif →') }}</a>
    @endcan
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Perusahaan') }}</label>
        <select name="company_id" class="form-control form-control-sm" onchange="this.form.submit()">
          @foreach($companies as $c)
            <option value="{{ $c->id }}" {{ $companyId == $c->id ? 'selected' : '' }}>{{ $c->short_name ?? $c->name }}</option>
          @endforeach
        </select>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="thead-light">
        <tr>
          <th>{{ __('Periode') }}</th>
          <th>{{ __('Perusahaan') }}</th>
          <th class="text-center">{{ __('Jumlah Slip') }}</th>
          <th class="text-center">{{ __('Status') }}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($periods as $p)
        <tr>
          <td class="font-weight-bold">{{ $p->period_label }}</td>
          <td>{{ $p->company?->short_name }}</td>
          <td class="text-center">{{ $p->slips_count ?? $p->slips()->count() }}</td>
          <td class="text-center">
            <span class="badge badge-{{ $p->status === 'closed' ? 'success' : 'warning' }}">
              {{ $p->status === 'closed' ? 'Ditutup' : 'Terbuka' }}
            </span>
          </td>
          <td>
            <a href="{{ route('hr.payroll.show', $p) }}" class="btn btn-xs btn-outline-primary">
              <i class="gd-eye mr-1"></i> {{ __('Kelola') }}
            </a>
          </td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Belum ada periode penggajian.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
    <div class="px-3 py-2">{{ $periods->links() }}</div>
  </div>
</div>
@endsection
