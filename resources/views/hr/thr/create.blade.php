@extends('layouts.grain')
@section('title', __('Periode THR Baru'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('hr.thr.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="h3 mb-4">{{ __('Periode THR Baru') }}</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="{{ route('hr.thr.store') }}">
      @csrf
      <div class="form-row">
        <div class="form-group col-md-4">
          <label>{{ __('Perusahaan') }} <span class="text-danger">*</span></label>
          <select name="company_id" class="form-control @error('company_id') is-invalid @enderror" required>
            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->short_name ?? $c->name }}</option>@endforeach
          </select>
          @error('company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('Tahun') }} <span class="text-danger">*</span></label>
          <input type="number" name="year" class="form-control @error('year') is-invalid @enderror" value="{{ old('year', now()->year) }}" required>
          @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Hari Raya') }} <span class="text-danger">*</span></label>
          <input type="text" name="holiday_name" class="form-control @error('holiday_name') is-invalid @enderror" placeholder="{{ __('mis. Idul Fitri 1447H') }}" value="{{ old('holiday_name') }}" required>
          @error('holiday_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Tanggal Pembayaran') }} <span class="text-danger">*</span></label>
          <input type="date" name="payment_date" class="form-control @error('payment_date') is-invalid @enderror" value="{{ old('payment_date') }}" required>
          @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="d-flex justify-content-between mt-3">
        <a href="{{ route('hr.thr.index') }}" class="btn btn-secondary">{{ __('Batal') }}</a>
        <button type="submit" class="btn btn-primary">{{ __('Buat Periode') }}</button>
      </div>
    </form>
  </div>
</div>
@endsection
