@extends('layouts.grain')
@section('title', __('Rekap BPJS'))

@section('content')
@include('components.notification')
<div class="mb-3"><a href="{{ route('hr.bpjs.index', ['year' => $period->year]) }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Rekap BPJS') }} — {{ $period->company?->short_name ?? $period->company?->name }} · {{ $period->period_label }}</div>
  <a href="{{ route('hr.bpjs.recap', [$period, 'format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary"><i class="gd-download mr-1"></i>{{ __('Unduh CSV') }}</a>
</div>

<div class="row mb-3">
  @foreach([['BPJS Ketenagakerjaan (JHT+JP+JKK+JKM)', $totals['jamsostek_total']], ['BPJS Kesehatan', ($totals['kes_employee'] ?? 0) + ($totals['kes_company'] ?? 0)], ['Ditanggung perusahaan', $totals['company_total']], ['Dipotong dari karyawan', $totals['employee_total']]] as [$l, $v])
    <div class="col-6 col-lg-3 mb-2"><div class="card"><div class="card-body py-3"><div class="small text-muted">{{ __($l) }}</div><div class="h5 mb-0">Rp {{ number_format($v, 0, ',', '.') }}</div></div></div></div>
  @endforeach
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0 text-nowrap">
      <thead><tr>
        <th>{{ __('Nama') }}</th><th class="text-right">{{ __('Upah') }}</th>
        <th class="text-right">JHT K</th><th class="text-right">JHT P</th><th class="text-right">JP K</th><th class="text-right">JP P</th>
        <th class="text-right">JKK</th><th class="text-right">JKM</th><th class="text-right">Kes K</th><th class="text-right">Kes P</th>
        <th class="text-right">{{ __('Potong karyawan') }}</th><th class="text-right">{{ __('Di slip') }}</th><th class="text-right">{{ __('Selisih') }}</th>
      </tr></thead>
      <tbody>
      @forelse($rows as $r) @php $c = $r['calc']; $diff = $r['deducted'] - $c['employee_total']; @endphp
        <tr>
          <td>{{ $r['name'] }} @if($r['below_min'])<span class="badge badge-warning" title="{{ __('Di bawah UMK/UMP acuan') }}">UMK</span>@endif</td>
          <td class="text-right">{{ number_format($r['wage'], 0, ',', '.') }}</td>
          @foreach(['jht_employee','jht_company','jp_employee','jp_company','jkk_company','jkm_company','kes_employee','kes_company','employee_total'] as $k)
            <td class="text-right">{{ number_format($c[$k], 0, ',', '.') }}</td>
          @endforeach
          <td class="text-right">{{ number_format($r['deducted'], 0, ',', '.') }}</td>
          <td class="text-right {{ $diff ? 'text-danger' : 'text-muted' }}">{{ $diff ? number_format($diff, 0, ',', '.') : '0' }}</td>
        </tr>
      @empty
        <tr><td colspan="13" class="text-center text-muted py-4">{{ __('Belum ada slip pada periode ini.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="small text-muted mt-2">{{ __('K = porsi karyawan, P = porsi perusahaan. Selisih ≠ 0 berarti potongan di slip belum sama dengan tarif BPJS — gunakan “Terapkan ke komponen gaji” atau periksa komponen BPJS Ketenagakerjaan (manual).') }}</div>
@endsection
