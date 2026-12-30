@extends('layouts.grain')
@section('title', __('Kalender Libur Nasional'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Kalender Libur Nasional & Cuti Bersama') }}</div>
  <form method="GET" class="form-inline">
    <select name="year" class="form-control form-control-sm" onchange="this.form.submit()">
      @foreach(range(now()->year + 1, now()->year - 2) as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
    </select>
  </form>
</div>

<div class="alert alert-info py-2 px-3" style="font-size:.85rem">
  <i class="gd-info mr-1"></i>
  {{ __('Tanggal di sini otomatis dikecualikan dari hari kerja payroll, tidak memotong jatah cuti, dan lembur di hari ini dibayar dengan pengali hari libur. Isi tiap tahun sesuai SKB 3 Menteri.') }}
</div>

<div class="row">
  <div class="col-lg-8 mb-3">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Daftar libur') }} {{ $year }} ({{ $holidays->count() }})</span>
        <form method="POST" action="{{ route('hr.holidays.seed') }}">@csrf
          <input type="hidden" name="year" value="{{ $year }}">
          <button class="btn btn-sm btn-outline-secondary">{{ __('Isi libur bertanggal tetap') }}</button>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Hari') }}</th><th>{{ __('Keterangan') }}</th><th>{{ __('Jenis') }}</th><th></th></tr></thead>
          <tbody>
          @forelse($holidays as $h)
            <tr>
              <td>{{ $h->date->format('d/m/Y') }}</td>
              <td>{{ $h->date->translatedFormat('l') }}</td>
              <td>{{ $h->name }}</td>
              <td>{!! $h->type === 'national' ? '<span class="badge badge-primary">'.e(__('Libur nasional')).'</span>' : '<span class="badge badge-secondary">'.e(__('Cuti bersama')).'</span>' !!}</td>
              <td class="text-right">
                <form method="POST" action="{{ route('hr.holidays.destroy', $h) }}" onsubmit="return confirm(@json(__('Hapus hari libur ini?')))">
                  @csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">{{ __('Hapus') }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Belum ada data libur untuk tahun ini.') }}</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4 mb-3">
    <div class="card">
      <div class="card-header">{{ __('Tambah hari libur') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('hr.holidays.store') }}">@csrf
          <div class="form-group"><label class="small">{{ __('Tanggal') }}</label>
            <input type="date" name="date" class="form-control form-control-sm" required value="{{ old('date') }}"></div>
          <div class="form-group"><label class="small">{{ __('Keterangan') }}</label>
            <input type="text" name="name" class="form-control form-control-sm" required maxlength="150" value="{{ old('name') }}"></div>
          <div class="form-group"><label class="small">{{ __('Jenis') }}</label>
            <select name="type" class="form-control form-control-sm">
              <option value="national">{{ __('Libur nasional') }}</option>
              <option value="collective_leave">{{ __('Cuti bersama') }}</option>
            </select></div>
          @if($errors->any())<div class="text-danger small mb-2">{{ $errors->first() }}</div>@endif
          <button class="btn btn-sm btn-primary">{{ __('Tambah') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
