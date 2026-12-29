@extends('layouts.grain')
@section('title', __('Semua Pengajuan Reimbursement'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Semua Pengajuan Reimbursement') }}</div>
  <div class="d-flex" style="gap:.5rem">
    <a href="{{ route('laporan.export.reimb', array_filter(request()->only(['status','year','month']))) }}"
       class="btn btn-outline-success btn-sm">
      <i class="gd-download mr-1"></i> {{ __('Export Excel') }}
    </a>
    <a href="{{ route('reimbursement.admin.balances') }}" class="btn btn-outline-primary btn-sm">
      <i class="gd-wallet mr-1"></i> {{ __('Kelola Saldo') }}
    </a>
  </div>
</div>

{{-- Filter --}}
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Karyawan') }}</label>
        <select name="user_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($users as $u)
            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold">{{ __('Status') }}</label>
        <select name="status" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach(['draft'=>'Draft','pending'=>'Menunggu Persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'] as $val => $lbl)
            <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold">{{ __('Tahun') }}</label>
        <select name="year" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @for($y = now()->year; $y >= 2024; $y--)
            <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endfor
        </select>
      </div>
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Cari') }}</label>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="{{ __('No. pengajuan / nama...') }}" value="{{ request('search') }}">
      </div>
      <div class="form-group col-auto mb-0">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Filter') }}</button>
        <a href="{{ route('reimbursement.admin.index') }}" class="btn btn-outline-secondary btn-sm ml-1">{{ __('Reset') }}</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover mb-0" style="width:100%">
      <thead class="thead-light">
        <tr>
          <th>{{ __('No. Pengajuan') }}</th>
          <th>{{ __('Karyawan') }}</th>
          <th>{{ __('Tanggal') }}</th>
          <th>{{ __('Untuk') }}</th>
          <th class="text-right">{{ __('Total Klaim') }}</th>
          <th class="text-center">{{ __('Status') }}</th>
          <th class="text-center">{{ __('Periode Bayar') }}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      @forelse($requests as $r)
        <tr @if($r->isSubmitted()) style="background:#e3e6eb" @endif>
          <td class="font-weight-bold">{{ $r->request_number }}</td>
          <td>{{ $r->user?->name ?? '-' }}</td>
          <td>{{ $r->request_date->format('d/m/Y') }}</td>
          <td>{{ \App\Models\Reimbursement\ReimbursementRequest::$medicalForLabels[$r->medical_for] }}</td>
          <td class="text-right">Rp {{ number_format($r->total_claim, 0, ',', '.') }}</td>
          <td class="text-center">
            <span class="badge badge-{{ \App\Models\Reimbursement\ReimbursementRequest::$statusBadges[$r->status] ?? 'secondary' }}">
              {{ \App\Models\Reimbursement\ReimbursementRequest::$statusLabels[$r->status] ?? ucfirst($r->status) }}
            </span>
          </td>
          <td class="text-center small">{{ $r->payment_period_label ?? '-' }}</td>
          <td class="text-right">
            <a href="{{ route('reimbursement.admin.show', $r) }}" class="btn btn-xs btn-outline-info">
              <i class="gd-eye icon-text"></i>
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Tidak ada data.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
    </div>

    @if($requests->hasPages())
    <div class="mt-3 d-flex justify-content-between align-items-center">
      <small class="text-muted">
        Menampilkan {{ $requests->firstItem() }}–{{ $requests->lastItem() }} dari {{ $requests->total() }} pengajuan
      </small>
      {{ $requests->links() }}
    </div>
    @endif
  </div>
</div>
@endsection
