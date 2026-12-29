@extends('layouts.grain')
@section('title', 'Dokumen Brankas — ' . $document->barcode)

@section('content')
@include('components.notification')

<div class="mb-3">
  <a href="{{ route('ga.admin.vault-documents.index') }}" class="text-muted small">
    <i class="gd-angle-left"></i> {{ __('Kembali') }}
  </a>
</div>

<div class="row">
  {{-- Detail dokumen --}}
  <div class="col-12 col-md-5 mb-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <h6 class="font-weight-bold mb-0">{{ __('Informasi Dokumen') }}</h6>
          @if($document->isOut())
            <span class="badge badge-warning">{{ __('Diambil') }}</span>
          @else
            <span class="badge badge-success">{{ __('Di Brankas') }}</span>
          @endif
        </div>
        <div class="table-responsive">
        <table class="table table-sm mb-0">
          <tr><td class="text-muted" style="width:40%">{{ __('Barcode') }}</td><td><span class="badge badge-dark">{{ $document->barcode }}</span></td></tr>
          <tr><td class="text-muted">{{ __('Berangkas') }}</td><td class="font-weight-bold">{{ $document->vault->name ?? '-' }}</td></tr>
          <tr><td class="text-muted">{{ __('Detail') }}</td><td>{{ $document->detail }}</td></tr>
          <tr><td class="text-muted">{{ __('Aktif') }}</td><td>{{ $document->is_active ? 'Ya' : 'Non-aktif' }}</td></tr>
        </table>
        </div>
        @if($document->vault)
        <a href="{{ route('ga.admin.vaults.qrcode', $document->vault) }}" class="btn btn-sm btn-outline-primary mt-3">
          <i class="gd-layers mr-1"></i> {{ __('Lihat Barcode Berangkas') }}
        </a>
        @else
        <a href="{{ route('ga.admin.vault-documents.edit', $document) }}" class="btn btn-sm btn-outline-warning mt-3">
          <i class="gd-pencil mr-1"></i> {{ __('Set Berangkas Dulu') }}
        </a>
        @endif
      </div>
    </div>
  </div>

  {{-- Tambah transaksi --}}
  <div class="col-12 col-md-7 mb-4">
    <div class="card">
      <div class="card-header font-weight-bold">{{ __('Tambah Transaksi') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('ga.admin.vault-documents.transactions.store', $document) }}" enctype="multipart/form-data">
          @csrf

          <div class="form-group">
            <label class="font-weight-bold">{{ __('Status') }} <span class="text-danger">*</span></label>
            <div>
              <div class="custom-control custom-radio custom-control-inline">
                <input type="radio" id="status-pengambilan" name="status" value="pengambilan" class="custom-control-input"
                       {{ old('status') == 'pengambilan' ? 'checked' : '' }}>
                <label class="custom-control-label" for="status-pengambilan">{{ __('Pengambilan') }}</label>
              </div>
              <div class="custom-control custom-radio custom-control-inline">
                <input type="radio" id="status-pengembalian" name="status" value="pengembalian" class="custom-control-input"
                       {{ old('status') == 'pengembalian' ? 'checked' : '' }}>
                <label class="custom-control-label" for="status-pengembalian">{{ __('Pengembalian') }}</label>
              </div>
            </div>
            @error('status') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label>{{ __('Tanggal') }} <span class="text-danger">*</span></label>
              <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror"
                     value="{{ old('transaction_date', date('Y-m-d')) }}">
              @error('transaction_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group col-md-6">
              <label>{{ __('Nama') }} <span class="text-danger">*</span></label>
              <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                     placeholder="{{ __('Nama yang mengambil/mengembalikan') }}" value="{{ old('nama') }}">
              @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
          </div>

          <div class="form-group">
            <label>{{ __('Keperluan') }} <span class="text-danger">*</span></label>
            <select name="keperluan" class="form-control @error('keperluan') is-invalid @enderror">
              <option value="">{{ __('-- Pilih Keperluan --') }}</option>
              <option value="pinjam" {{ old('keperluan') == 'pinjam' ? 'selected' : '' }}>{{ __('Pinjam') }}</option>
              <option value="jual" {{ old('keperluan') == 'jual' ? 'selected' : '' }}>{{ __('Jual') }}</option>
              <option value="pengembalian_jaminan" {{ old('keperluan') == 'pengembalian_jaminan' ? 'selected' : '' }}>{{ __('Pengembalian Jaminan') }}</option>
              <option value="pengambilan_dokumen" {{ old('keperluan') == 'pengambilan_dokumen' ? 'selected' : '' }}>{{ __('Pengambilan Dokumen') }}</option>
            </select>
            @error('keperluan') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          <div class="form-group mb-0">
            <label>{{ __('Foto Serah Terima') }} <span class="text-danger">*</span></label>
            <div class="border rounded p-2 text-center" style="cursor:pointer" onclick="document.getElementById('photo_handover').click()" id="photo-box">
              <img id="photo-preview" style="display:none;max-height:180px;max-width:100%;border-radius:6px;margin-bottom:8px">
              <div id="photo-placeholder" class="text-muted small py-4">
                <i class="gd-image" style="font-size:22px;display:block;margin-bottom:6px"></i>
                {{ __('Klik untuk ambil / pilih foto serah terima') }}
              </div>
            </div>
            <input type="file" id="photo_handover" name="photo_handover" accept="image/*" capture="environment"
                   class="d-none @error('photo_handover') is-invalid @enderror" onchange="vaultPreviewPhoto(this)">
            @error('photo_handover') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>

          <hr>
          <button type="submit" class="btn btn-primary btn-sm">{{ __('Simpan Transaksi') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- Riwayat transaksi --}}
<div class="card">
  <div class="card-header font-weight-bold">{{ __('Riwayat Transaksi') }}</div>
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="thead-light">
        <tr>
          <th>{{ __('Tanggal') }}</th>
          <th>{{ __('Status') }}</th>
          <th>{{ __('Nama') }}</th>
          <th>{{ __('Keperluan') }}</th>
          <th>{{ __('Dicatat Oleh') }}</th>
          <th class="text-center">{{ __('Foto') }}</th>
        </tr>
      </thead>
      <tbody>
      @forelse($transactions as $t)
        <tr>
          <td><small>{{ $t->transaction_date->format('d/m/Y') }}</small></td>
          <td>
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
      @empty
        <tr><td colspan="6" class="text-center text-muted small py-3">{{ __('Belum ada transaksi.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
function vaultPreviewPhoto(input) {
  var file = input.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var prev = document.getElementById('photo-preview');
    prev.src = e.target.result;
    prev.style.display = 'inline-block';
    document.getElementById('photo-placeholder').style.display = 'none';
  };
  reader.readAsDataURL(file);
}
</script>
@endsection
