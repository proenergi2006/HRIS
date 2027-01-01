@extends('layouts.grain')
@section('title', __('BPJS & Pengaturan Payroll'))

@section('content')
@include('components.notification')
<div class="h3 mb-3">{{ __('BPJS & Pengaturan Payroll') }}</div>

<div class="alert alert-warning py-2 px-3" style="font-size:.85rem">
  <i class="gd-alert mr-1"></i>
  {{ __('Nilai bawaan mengikuti ketentuan yang berlaku saat dibuat (JHT 2%/3,7%, JP 1%/2%, Kesehatan 1%/4% batas Rp 12 juta, JKK sesuai kelas risiko, JKM 0,3%). Batas upah JP naik tiap Maret — cocokkan dengan pengumuman BPJS Ketenagakerjaan sebelum dipakai.') }}
</div>

<div class="row">
  <div class="col-lg-7 mb-3">
    <div class="card">
      <div class="card-header">{{ __('Tarif BPJS') }}</div>
      <div class="card-body">
        <form method="GET" class="form-row mb-3">
          <div class="col-6"><label class="small">{{ __('Perusahaan') }}</label>
            <select name="company_id" class="form-control form-control-sm" onchange="this.form.submit()">
              <option value="">{{ __('Semua PT (umum)') }}</option>
              @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId == $c->id)>{{ $c->short_name ?? $c->name }}</option>@endforeach
            </select></div>
          <div class="col-6"><label class="small">{{ __('Tahun') }}</label>
            <select name="year" class="form-control form-control-sm" onchange="this.form.submit()">
              @foreach(range(now()->year + 1, now()->year - 2) as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
            </select></div>
        </form>
        <form method="POST" action="{{ route('hr.bpjs.save') }}">@csrf
          <input type="hidden" name="company_id" value="{{ $companyId }}"><input type="hidden" name="year" value="{{ $year }}">
          <table class="table table-sm">
            <thead><tr><th>{{ __('Program') }}</th><th class="text-right">{{ __('Karyawan %') }}</th><th class="text-right">{{ __('Perusahaan %') }}</th></tr></thead>
            <tbody>
              <tr><td>{{ __('JHT (Jaminan Hari Tua)') }}</td><td><input name="jht_employee" class="form-control form-control-sm text-right" value="{{ old('jht_employee', $rate->jht_employee) }}"></td><td><input name="jht_company" class="form-control form-control-sm text-right" value="{{ old('jht_company', $rate->jht_company) }}"></td></tr>
              <tr><td>{{ __('JP (Jaminan Pensiun)') }}</td><td><input name="jp_employee" class="form-control form-control-sm text-right" value="{{ old('jp_employee', $rate->jp_employee) }}"></td><td><input name="jp_company" class="form-control form-control-sm text-right" value="{{ old('jp_company', $rate->jp_company) }}"></td></tr>
              <tr><td>{{ __('JKK (sesuai kelas risiko: 0,24 / 0,54 / 0,89 / 1,27 / 1,74)') }}</td><td class="text-center text-muted">—</td><td><input name="jkk_company" class="form-control form-control-sm text-right" value="{{ old('jkk_company', $rate->jkk_company) }}"></td></tr>
              <tr><td>{{ __('JKM (Jaminan Kematian)') }}</td><td class="text-center text-muted">—</td><td><input name="jkm_company" class="form-control form-control-sm text-right" value="{{ old('jkm_company', $rate->jkm_company) }}"></td></tr>
              <tr><td>{{ __('BPJS Kesehatan') }}</td><td><input name="kes_employee" class="form-control form-control-sm text-right" value="{{ old('kes_employee', $rate->kes_employee) }}"></td><td><input name="kes_company" class="form-control form-control-sm text-right" value="{{ old('kes_company', $rate->kes_company) }}"></td></tr>
            </tbody>
          </table>
          <div class="form-row">
            <div class="form-group col-md-4"><label class="small">{{ __('Batas upah JP (Rp)') }}</label><input name="jp_wage_cap" data-rupiah class="form-control form-control-sm" value="{{ old('jp_wage_cap', $rate->jp_wage_cap) }}"></div>
            <div class="form-group col-md-4"><label class="small">{{ __('Batas upah Kesehatan (Rp)') }}</label><input name="kes_wage_cap" data-rupiah class="form-control form-control-sm" value="{{ old('kes_wage_cap', $rate->kes_wage_cap) }}"></div>
            <div class="form-group col-md-4"><label class="small">{{ __('UMK/UMP acuan (Rp)') }}</label><input name="min_wage" data-rupiah class="form-control form-control-sm" value="{{ old('min_wage', $rate->min_wage) }}" placeholder="{{ __('opsional') }}"></div>
          </div>
          @if($errors->any())<div class="text-danger small mb-2">{{ $errors->first() }}</div>@endif
          <button class="btn btn-sm btn-primary">{{ __('Simpan tarif') }}</button>
        </form>
        <form method="POST" action="{{ route('hr.bpjs.apply') }}" class="mt-2">@csrf
          <input type="hidden" name="company_id" value="{{ $companyId }}"><input type="hidden" name="year" value="{{ $year }}">
          <button class="btn btn-sm btn-outline-secondary" onclick="return confirm(@json(__('Ubah persentase & batas komponen potongan BPJS Kesehatan dan Jaminan Pensiun mengikuti tarif ini?')))">{{ __('Terapkan ke komponen gaji') }}</button>
          <span class="small text-muted ml-1">{{ __('Menyamakan potongan BPJS Kesehatan & Jaminan Pensiun di slip dengan tarif ini.') }}</span>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5 mb-3">
    <div class="card mb-3">
      <div class="card-header">{{ __('Rekap setoran BPJS per periode') }} {{ $year }}</div>
      <div class="list-group list-group-flush">
        @forelse($periods as $p)
          <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('hr.bpjs.recap', $p) }}">
            <span>{{ $p->company?->short_name ?? $p->company?->name }} — {{ $p->period_label }}</span><span class="text-muted">{{ __('Lihat') }} →</span>
          </a>
        @empty
          <div class="list-group-item text-muted">{{ __('Belum ada periode payroll tahun ini.') }}</div>
        @endforelse
      </div>
    </div>
    <div class="card">
      <div class="card-header">{{ __('Pengaturan lembur & hari kerja') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('hr.bpjs.settings') }}">@csrf
          <div class="form-group"><label class="small">{{ __('Hari kerja per minggu') }}</label>
            <select name="workweek_days" class="form-control form-control-sm">
              <option value="5" @selected($settings['workweek_days'] == 5)>{{ __('5 hari (Senin–Jumat)') }}</option>
              <option value="6" @selected($settings['workweek_days'] == 6)>{{ __('6 hari (Senin–Sabtu)') }}</option>
            </select></div>
          <div class="form-group"><label class="small">{{ __('Perhitungan lembur') }}</label>
            <select name="overtime_mode" class="form-control form-control-sm">
              <option value="legal" @selected($settings['overtime_mode'] == 'legal')>{{ __('Sesuai Kepmenakertrans 102/2004 (pengali bertingkat, upah sejam 1/173)') }}</option>
              <option value="flat" @selected($settings['overtime_mode'] == 'flat')>{{ __('Tarif per jam dari master Jabatan (cara lama)') }}</option>
            </select></div>
          <div class="form-group"><label class="small">{{ __('Tanggal gajian (tiap bulan)') }}</label>
            <input type="number" name="pay_day" min="1" max="31" class="form-control form-control-sm" value="{{ $settings['pay_day'] ?? '' }}" placeholder="{{ __('Mis. 25 — kosongkan untuk menyembunyikan hitung mundur') }}">
            <small class="text-muted">{{ __('Dipakai untuk hitung mundur gajian di dashboard karyawan. Bila lebih dari jumlah hari di bulan itu, dipakai hari terakhir bulan.') }}</small></div>
          <button class="btn btn-sm btn-primary">{{ __('Simpan') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
