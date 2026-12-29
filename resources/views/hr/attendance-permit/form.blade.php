@extends('layouts.grain')
@section('title', __('Ajukan Izin Datang / Pulang'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('hr.attendance-permits.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="h3 mb-4">{{ __('Ajukan Izin Datang / Pulang — :name', ['name' => $employee->name]) }}</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="{{ route('hr.attendance-permits.store') }}">
      @csrf

      @if($onBehalfOptions->isNotEmpty())
        <div class="form-group">
          <label>{{ __('Atas nama karyawan') }}</label>
          <select name="on_behalf_employee_id" class="form-control"
                  onchange="window.location='{{ route('hr.attendance-permits.create') }}?on_behalf_employee_id=' + this.value">
            @foreach($onBehalfOptions as $opt)
              <option value="{{ $opt->id }}" @selected($opt->id === $employee->id)>{{ $opt->name }}{{ $opt->nip ? ' — ' . $opt->nip : '' }}</option>
            @endforeach
          </select>
        </div>
      @endif

      <div class="form-group">
        <label>{{ __('Jenis izin') }} <span class="text-danger">*</span></label>
        <select name="type" id="permit-type" class="form-control @error('type') is-invalid @enderror" required>
          @foreach(\App\Models\AttendancePermit::$typeLabels as $k => $lbl)
            <option value="{{ $k }}" {{ old('type') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-row">
        <div class="form-group col-md-4">
          <label>{{ __('Tanggal') }} <span class="text-danger">*</span></label>
          <input type="date" name="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', now()->format('Y-m-d')) }}" required>
          @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-4">
          <label id="permit-time-label">{{ __('Datang paling lambat jam') }} <span class="text-danger">*</span></label>
          <input type="time" name="permit_time" class="form-control @error('permit_time') is-invalid @enderror" value="{{ old('permit_time', '12:00') }}" required>
          @error('permit_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <small class="text-muted" id="permit-time-hint">{{ __('Scan setelah jam ini dihitung terlambat.') }}</small>
        </div>
      </div>

      <div class="form-group">
        <label>{{ __('Alasan') }} <span class="text-danger">*</span></label>
        <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" required>{{ old('reason') }}</textarea>
        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>

      <div class="d-flex justify-content-between mt-3">
        <a href="{{ route('hr.attendance-permits.index') }}" class="btn btn-secondary">{{ __('Batal') }}</a>
        <button type="submit" class="btn btn-primary">{{ __('Simpan Draft') }}</button>
      </div>
    </form>
  </div>
</div>
<script>
(function () {
  var sel = document.getElementById('permit-type');
  function sync() {
    var pulang = sel.value === 'pulang_cepat';
    document.getElementById('permit-time-label').innerHTML = (pulang ? 'Pulang paling cepat jam' : 'Datang paling lambat jam') + ' <span class="text-danger">*</span>';
    document.getElementById('permit-time-hint').textContent = pulang ? 'Pulang sebelum jam ini dihitung pulang cepat.' : 'Scan setelah jam ini dihitung terlambat.';
  }
  sel.addEventListener('change', sync); sync();
})();
</script>
@endsection
