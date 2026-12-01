@extends('layouts.grain')
@section('title', 'Mesin Absensi')

@section('content')
@include('components.notification')

<nav class="d-none d-md-block" aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hr.attendance.index') }}">Rekap Absensi</a></li>
    <li class="breadcrumb-item active">Mesin Absensi</li>
  </ol>
</nav>

<div class="mb-3">
  <div class="h3 mb-0">Mesin Absensi (Fingerspot)</div>
  <small class="text-muted">Satu cabang boleh punya beberapa mesin. Pin (Finger ID) karyawan unik per <strong>cabang</strong>, jadi semua mesin di cabang yang sama memakai pin yang sama.</small>
</div>

<div class="card mb-3">
  <div class="card-header font-weight-bold">Tambah Mesin</div>
  <div class="card-body">
    <form method="POST" action="{{ route('hr.attendance.devices.store') }}">
      @csrf
      <div class="form-row">
        <div class="form-group col-md-3">
          <label class="font-weight-bold">Cloud ID <span class="text-danger">*</span></label>
          <input name="cloud_id" class="form-control @error('cloud_id') is-invalid @enderror" value="{{ old('cloud_id') }}" required>
          @error('cloud_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-3">
          <label class="font-weight-bold">Nama <span class="text-danger">*</span></label>
          <input name="name" class="form-control" value="{{ old('name') }}" placeholder="mis. Mesin Lobi Makassar" required>
        </div>
        <div class="form-group col-md-2">
          <label class="font-weight-bold">PT</label>
          <select name="company_id" class="form-control">
            <option value="">—</option>
            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <label class="font-weight-bold">Cabang</label>
          <select name="branch_id" class="form-control">
            <option value="">—</option>
            @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <label class="font-weight-bold">Zona waktu</label>
          <select name="timezone" class="form-control">
            @foreach(\App\Models\HR\AttendanceDevice::$timezones as $tz => $lbl)<option value="{{ $tz }}">{{ $lbl }}</option>@endforeach
          </select>
        </div>
      </div>
      <button class="btn btn-primary btn-sm">Tambah</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead class="thead-light"><tr><th>Cloud ID</th><th>Nama</th><th>PT</th><th>Cabang</th><th>Zona</th><th>Aktif</th><th></th></tr></thead>
      <tbody>
        @forelse($devices as $d)
        <tr>
          @php $f = 'upd' . $d->id; @endphp
          <td><input form="{{ $f }}" name="cloud_id" class="form-control form-control-sm" value="{{ $d->cloud_id }}" required></td>
          <td><input form="{{ $f }}" name="name" class="form-control form-control-sm" value="{{ $d->name }}" required></td>
          <td><select form="{{ $f }}" name="company_id" class="form-control form-control-sm"><option value="">—</option>
            @foreach($companies as $c)<option value="{{ $c->id }}" {{ $d->company_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></td>
          <td><select form="{{ $f }}" name="branch_id" class="form-control form-control-sm"><option value="">—</option>
            @foreach($branches as $b)<option value="{{ $b->id }}" {{ $d->branch_id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</select></td>
          <td><select form="{{ $f }}" name="timezone" class="form-control form-control-sm">
            @foreach(\App\Models\HR\AttendanceDevice::$timezones as $tz => $lbl)<option value="{{ $tz }}" {{ $d->timezone === $tz ? 'selected' : '' }}>{{ $lbl }}</option>@endforeach</select></td>
          <td><input form="{{ $f }}" type="checkbox" name="is_active" value="1" {{ $d->is_active ? 'checked' : '' }}></td>
          <td class="text-nowrap">
            <form id="{{ $f }}" method="POST" action="{{ route('hr.attendance.devices.update', $d) }}" class="d-inline">
              @csrf @method('PUT')
              <button class="btn btn-sm btn-outline-primary">Simpan</button>
            </form>
            <form method="POST" action="{{ route('hr.attendance.devices.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Hapus mesin ini?')">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada mesin. Scan dari mesin yang belum terdaftar ditolak.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="alert alert-info small mt-3 mb-0">
  <strong>Cara kerja:</strong> scan pertama di hari itu = jam masuk, scan terakhir = jam pulang (minimal {{ \App\Services\AttendanceScanRecorder::MIN_GAP_MINUTES }} menit setelah jam masuk).
  Jam dipakai apa adanya sesuai jam mesin, jadi pastikan jam tiap mesin sudah sesuai zona waktu cabangnya.
  Isi kolom <em>Cabang</em> supaya pin dicocokkan ke karyawan di cabang itu saja.
</div>
@endsection
