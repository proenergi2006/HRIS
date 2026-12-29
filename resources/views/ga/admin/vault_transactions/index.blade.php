@extends('layouts.grain')
@section('title', __('Riwayat Transaksi Brankas'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center">
  <div class="h3 mb-0">{{ __('Riwayat Transaksi Brankas') }}</div>
</div>

{{-- Filter --}}
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" class="form-row align-items-end mb-0">
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Dokumen') }}</label>
        <select name="document_id" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          @foreach($documents as $d)
            <option value="{{ $d->id }}" {{ request('document_id') == $d->id ? 'selected' : '' }}>{{ $d->barcode }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold">{{ __('Status') }}</label>
        <select name="status" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          <option value="pengambilan" {{ request('status') == 'pengambilan' ? 'selected' : '' }}>{{ __('Pengambilan') }}</option>
          <option value="pengembalian" {{ request('status') == 'pengembalian' ? 'selected' : '' }}>{{ __('Pengembalian') }}</option>
        </select>
      </div>
      <div class="form-group col-md-3 mb-0">
        <label class="small font-weight-bold">{{ __('Keperluan') }}</label>
        <select name="keperluan" class="form-control form-control-sm">
          <option value="">{{ __('Semua') }}</option>
          <option value="pinjam" {{ request('keperluan') == 'pinjam' ? 'selected' : '' }}>{{ __('Pinjam') }}</option>
          <option value="jual" {{ request('keperluan') == 'jual' ? 'selected' : '' }}>{{ __('Jual') }}</option>
          <option value="pengembalian_jaminan" {{ request('keperluan') == 'pengembalian_jaminan' ? 'selected' : '' }}>{{ __('Pengembalian Jaminan') }}</option>
          <option value="pengambilan_dokumen" {{ request('keperluan') == 'pengambilan_dokumen' ? 'selected' : '' }}>{{ __('Pengambilan Dokumen') }}</option>
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <label class="small font-weight-bold">{{ __('Tanggal') }}</label>
        <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}">
      </div>
      <div class="form-group col-auto mb-0">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Filter') }}</button>
        <a href="{{ route('ga.admin.vault-transactions.index') }}" class="btn btn-outline-secondary btn-sm ml-1">{{ __('Reset') }}</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-responsive">
    <table id="dt-vault-transactions" class="table table-hover mb-0" style="width:100%">
      <thead class="thead-light">
        <tr>
          <th class="text-center" style="width:50px">{{ __('No') }}</th>
          <th>{{ __('Tanggal') }}</th>
          <th>{{ __('Barcode') }}</th>
          <th>{{ __('Berangkas') }}</th>
          <th class="text-center">{{ __('Status') }}</th>
          <th>{{ __('Nama') }}</th>
          <th>{{ __('Keperluan') }}</th>
          <th>{{ __('Dicatat Oleh') }}</th>
          <th class="text-center">{{ __('Foto') }}</th>
        </tr>
      </thead>
      <tbody>
      @foreach($transactions as $t)
        <tr>
          <td class="text-center">{{ $loop->iteration }}</td>
          <td><small>{{ $t->transaction_date->format('d/m/Y') }}</small></td>
          <td>
            <a href="{{ route('ga.admin.vault-documents.show', $t->document) }}">
              <span class="badge badge-dark">{{ $t->document->barcode }}</span>
            </a>
          </td>
          <td><small>{{ $t->document->vault->name ?? '-' }}</small></td>
          <td class="text-center">
            @if($t->status === 'pengambilan')
              <span class="badge badge-warning">{{ __('Pengambilan') }}</span>
            @else
              <span class="badge badge-success">{{ __('Pengembalian') }}</span>
            @endif
          </td>
          <td>{{ $t->nama }}</td>
          <td><small>{{ ucwords(str_replace('_', ' ', $t->keperluan)) }}</small></td>
          <td><small>{{ $t->creator->name ?? '-' }}</small></td>
          <td class="text-center">
            <a href="{{ route('ga.admin.vault-transactions.photo', $t) }}" target="_blank" class="btn btn-xs btn-outline-info">
              <i class="gd-eye icon-text"></i>
            </a>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
$('#dt-vault-transactions').DataTable({
  language: window.siproDtLang,
  order: [[1,'desc']],
  columnDefs: [{ orderable: false, targets: [0, -1] }],
  drawCallback: function () {
    var start = this.api().page.info().start;
    this.api().column(0, { page: 'current' }).nodes().each(function (cell, i) {
      cell.innerHTML = start + i + 1;
    });
  }
});
</script>
@endsection
