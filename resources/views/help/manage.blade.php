@extends('layouts.grain')
@section('title', __('Kelola Pusat Bantuan'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center">
  <div class="h3 mb-0">{{ __('Kelola Pusat Bantuan') }}</div>
  <a href="{{ route('help.index') }}" class="btn btn-sm btn-outline-secondary">&larr; {{ __('Kembali') }}</a>
</div>
@if($errors->any())<div class="alert alert-danger small">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<div class="card mb-3">
  <div class="card-header font-weight-bold">{{ __('Tambah artikel') }}</div>
  <div class="card-body">
    <form method="POST" action="{{ route('help.store') }}">@csrf
      <div class="form-row">
        <div class="form-group col-md-3"><label class="small">{{ __('Kategori') }}</label><input name="category" class="form-control form-control-sm" required maxlength="40" value="{{ old('category', 'Umum') }}" list="helpCats"></div>
        <div class="form-group col-md-7"><label class="small">{{ __('Pertanyaan / judul') }}</label><input name="title" class="form-control form-control-sm" required maxlength="200" value="{{ old('title') }}"></div>
        <div class="form-group col-md-2"><label class="small">{{ __('Urutan') }}</label><input name="sort" type="number" min="0" class="form-control form-control-sm" value="{{ old('sort', 0) }}"></div>
      </div>
      <div class="form-group"><label class="small">{{ __('Jawaban') }}</label><textarea name="body" rows="4" class="form-control form-control-sm" required maxlength="5000">{{ old('body') }}</textarea></div>
      <button class="btn btn-sm btn-primary">{{ __('Simpan') }}</button>
    </form>
    <datalist id="helpCats">@foreach($items->pluck('category')->unique() as $c)<option value="{{ $c }}">@endforeach</datalist>
  </div>
</div>
<div class="card"><div class="card-body p-0">
  @foreach($items as $a)
  <details class="pp-faq {{ $a->is_published ? '' : 'text-muted' }}"><summary>[{{ $a->category }}] {{ $a->title }} @unless($a->is_published)<span class="badge badge-secondary">{{ __('Draf') }}</span>@endunless</summary>
    <div class="pp-faq-body">
      <form method="POST" action="{{ route('help.update', $a) }}">@csrf @method('PUT')
        <div class="form-row">
          <div class="form-group col-md-3"><input name="category" class="form-control form-control-sm" value="{{ $a->category }}" required></div>
          <div class="form-group col-md-7"><input name="title" class="form-control form-control-sm" value="{{ $a->title }}" required></div>
          <div class="form-group col-md-2"><input name="sort" type="number" class="form-control form-control-sm" value="{{ $a->sort }}"></div>
        </div>
        <textarea name="body" rows="4" class="form-control form-control-sm mb-2" required>{{ $a->body }}</textarea>
        <label class="small mr-3"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked($a->is_published)> {{ __('Tampilkan') }}</label>
        <button class="btn btn-sm btn-primary">{{ __('Simpan') }}</button>
      </form>
      <form method="POST" action="{{ route('help.destroy', $a) }}" class="d-inline" data-pp-undo="{{ __('Artikel dihapus') }}" data-pp-undo-row=".pp-faq">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger mt-2">{{ __('Hapus') }}</button></form>
    </div>
  </details>
  @endforeach
</div></div>
@endsection
