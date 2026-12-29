@extends('layouts.grain')
@section('title', __('Detail THR'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('hr.thr.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ $period->holiday_name }} {{ $period->year }}</div>
    <div class="text-muted small">{{ $period->company?->name }} — Bayar {{ $period->payment_date?->format('d/m/Y') }}</div>
  </div>
  <div class="d-flex" style="gap:.5rem">
    @if(!$period->isClosed())
      <form method="POST" action="{{ route('hr.thr.generate', $period) }}" onsubmit="return confirm('{{ __('Hitung ulang THR semua karyawan aktif di perusahaan ini?') }}')">
        @csrf
        <button class="btn btn-outline-primary btn-sm"><i class="gd-reload mr-1"></i> {{ __('Hitung / Hitung Ulang') }}</button>
      </form>
      <form method="POST" action="{{ route('hr.thr.close', $period) }}" onsubmit="return confirm('{{ __('Tutup periode THR ini? Tidak bisa dihitung ulang setelah ditutup.') }}')">
        @csrf
        <button class="btn btn-success btn-sm"><i class="gd-check mr-1"></i> {{ __('Tutup Periode') }}</button>
      </form>
    @else
      <span class="badge badge-success align-self-center">Ditutup {{ $period->closed_at?->format('d/m/Y H:i') }} oleh {{ $period->closedBy?->name }}</span>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-body">
    @if($payments->isEmpty())
      <p class="text-muted small mb-0">{{ __('Belum dihitung. Klik "Hitung / Hitung Ulang".') }}</p>
    @else
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr><th>{{ __('Karyawan') }}</th><th class="text-right">{{ __('Gaji Pokok+Tunj. Jabatan') }}</th><th class="text-center">{{ __('Masa Kerja') }}</th><th class="text-center">{{ __('Rasio') }}</th><th class="text-right">{{ __('THR') }}</th><th></th></tr>
          </thead>
          <tbody>
          @foreach($employees as $emp)
            @php $pay = $payments->get($emp->id); @endphp
            <tr>
              <td>{{ $emp->name }}</td>
              @if($pay)
                <td class="text-right">Rp {{ number_format($pay->base_salary, 0, ',', '.') }}</td>
                <td class="text-center">{{ __(':months_worked bln', ['months_worked' => $pay->months_worked]) }}</td>
                <td class="text-center">{{ number_format($pay->proration_ratio * 100, 1) }}%</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($pay->thr_amount, 0, ',', '.') }}</td>
                <td><a href="{{ route('hr.thr.pdf', [$period, $pay]) }}" class="btn btn-xs btn-outline-info"><i class="gd-download"></i></a></td>
              @else
                <td colspan="5" class="text-muted small">{!! __('Belum dihitung / masa kerja &lt;1 bulan') !!}</td>
              @endif
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
