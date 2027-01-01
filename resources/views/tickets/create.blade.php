@extends('layouts.grain')
@section('title', __('Tiket baru'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <a class="small" href="{{ route('tickets.index') }}">&lsaquo; {{ __('Tiket HR') }}</a>
  <div class="h3 mb-0">{{ __('Tiket baru') }}</div>
  <small class="text-muted">{{ __('HR menargetkan jawaban dalam 3 hari kerja.') }}</small>
</div>
<div class="card" style="max-width:720px"><div class="card-body">
  <form method="POST" action="{{ route('tickets.store') }}">
    @csrf
    <div class="form-group">
      <label>{{ __('Kategori') }}</label>
      <select name="category" class="form-control" required>
        @foreach($categories as $k => $lbl)<option value="{{ $k }}" @selected(old('category', $preset) === $k)>{{ __($lbl) }}</option>@endforeach
      </select>
    </div>
    <div class="form-group">
      <label>{{ __('Subjek') }}</label>
      <input name="subject" class="form-control" maxlength="160" required value="{{ old('subject') }}" placeholder="{{ __('Ringkas dalam satu kalimat') }}">
      @error('subject')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-group">
      <label>{{ __('Penjelasan') }}</label>
      <textarea name="body" rows="6" class="form-control" maxlength="4000" required>{{ old('body') }}</textarea>
      @error('body')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <button class="btn btn-primary">{{ __('Kirim tiket') }}</button>
    <a class="btn btn-link" href="{{ route('tickets.index') }}">{{ __('Batal') }}</a>
  </form>
</div></div>
@endsection
