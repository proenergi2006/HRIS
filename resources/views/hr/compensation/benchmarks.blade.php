@extends('layouts.grain')
@section('title', __('Benchmark Gaji'))

@section('content')
@include('components.notification')

<div class="h3 mb-0">{{ __('Kompensasi') }}</div>
@include('hr.compensation._nav', ['active' => 'benchmarks'])

<div class="alert alert-info small mb-4">
  {{ __('Benchmark') }} <strong>eksternal</strong> {{ __('ditetapkan per') }} <strong>{{ __('Level') }}</strong> {{ __('(berlaku lintas 3 PT — Level adalah golongan jabatan yang sama di seluruh grup). Isi kisaran gaji pasar (Min / Tengah / Maks) hasil survei gaji/referensi eksternal, lalu bandingkan dengan gaji aktual karyawan di menu Perbandingan Pasar. Untuk kontrol kenaikan gaji internal (bukan acuan pasar), pakai menu Struktur Gaji Internal.') }}
</div>

<div class="card">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead class="thead-light">
          <tr>
            <th>{{ __('Level') }}</th>
            <th style="width:160px">{{ __('Min (Rp)') }}</th>
            <th style="width:160px">{{ __('Tengah (Rp)') }}</th>
            <th style="width:160px">{{ __('Maks (Rp)') }}</th>
            <th style="width:180px">{{ __('Sumber') }}</th>
            <th>{{ __('Catatan') }}</th>
            <th style="width:70px"></th>
          </tr>
        </thead>
        <tbody>
        @foreach($levels as $level)
          @php $f = 'bench-form-' . $level->id; $b = $level->benchmark; @endphp
          <tr>
            <td class="align-middle font-weight-bold">{{ $level->name }}</td>
            <td><input type="number" data-rupiah name="market_min" form="{{ $f }}" value="{{ $b->market_min ?? '' }}" class="form-control form-control-sm" min="0" required></td>
            <td><input type="number" data-rupiah name="market_mid" form="{{ $f }}" value="{{ $b->market_mid ?? '' }}" class="form-control form-control-sm" min="0" required></td>
            <td><input type="number" data-rupiah name="market_max" form="{{ $f }}" value="{{ $b->market_max ?? '' }}" class="form-control form-control-sm" min="0" required></td>
            <td><input type="text" name="source" form="{{ $f }}" value="{{ $b->source ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('mis. Survei Mercer 2026') }}"></td>
            <td><input type="text" name="notes" form="{{ $f }}" value="{{ $b->notes ?? '' }}" class="form-control form-control-sm"></td>
            <td class="text-right">
              <button type="submit" form="{{ $f }}" class="btn btn-xs btn-outline-primary">{{ __('Simpan') }}</button>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @if($levels->isEmpty())
    <div class="card-body text-muted small">{{ __('Belum ada data Level.') }}</div>
  @endif
</div>

@foreach($levels as $level)
  <form id="bench-form-{{ $level->id }}" method="POST" action="{{ route('hr.compensation.benchmarks.update', $level) }}" class="d-none">@csrf @method('PUT')</form>
@endforeach

@endsection
