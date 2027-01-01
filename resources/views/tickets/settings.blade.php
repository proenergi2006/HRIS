@extends('layouts.grain')
@section('title', __('Pengaturan Tiket'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <a class="small" href="{{ route('tickets.manage') }}">&lsaquo; {{ __('Kelola tiket (HR)') }}</a>
  <div class="h3 mb-0">{{ __('Pengaturan Tiket') }}</div>
</div>
<div class="row">
  <div class="col-lg-5 mb-3">
    <div class="card"><div class="card-header font-weight-bold">{{ __('Penetapan otomatis per kategori') }}</div>
      <form method="POST" action="{{ route('tickets.rules.save') }}" class="card-body">
        @csrf
        <p class="small text-muted">{{ __('Tiket baru pada kategori ini langsung ditugaskan ke staf HR yang dipilih, dan hanya dia yang dikabari.') }}</p>
        @foreach($categories as $k => $lbl)
          <div class="form-group mb-2"><label class="small mb-0">{{ __($lbl) }}</label>
            <select name="rules[{{ $k }}]" class="form-control form-control-sm"><option value="">— {{ __('tidak otomatis (kabari semua HR)') }} —</option>
              @foreach($hr as $u)<option value="{{ $u->id }}" @selected(($rules[$k] ?? null) == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        @endforeach
        <button class="btn btn-primary btn-sm mt-2">{{ __('Simpan aturan') }}</button>
      </form></div>
  </div>
  <div class="col-lg-7 mb-3">
    <div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Balasan cepat') }}</div>
      <div class="card-body">
        <p class="small text-muted">{{ __('Gunakan {nama} untuk nama depan pemohon. Balasan muncul sebagai pilihan saat HR membalas tiket.') }}</p>
        <form method="POST" action="{{ route('tickets.macros.store') }}">
          @csrf
          <div class="form-row"><div class="form-group col-md-7"><input name="title" class="form-control form-control-sm" maxlength="120" required placeholder="{{ __('Judul (mis. Cara ubah rekening bank)') }}"></div>
            <div class="form-group col-md-5"><select name="category" class="form-control form-control-sm"><option value="">{{ __('Semua kategori') }}</option>@foreach($categories as $k => $lbl)<option value="{{ $k }}">{{ __($lbl) }}</option>@endforeach</select></div></div>
          <div class="form-group"><textarea name="body" rows="3" class="form-control form-control-sm" maxlength="4000" required placeholder="{{ __('Halo {nama}, …') }}"></textarea></div>
          <button class="btn btn-primary btn-sm">{{ __('Tambah balasan cepat') }}</button>
        </form>
      </div>
      <ul class="list-group list-group-flush">
      @forelse($macros as $m)
        <li class="list-group-item d-flex justify-content-between align-items-start" style="gap:.5rem">
          <div><div class="font-weight-bold small">{{ $m->title }} @if($m->category)<span class="badge badge-light border">{{ __($categories[$m->category] ?? $m->category) }}</span>@endif</div><div class="small text-muted" style="white-space:pre-wrap">{{ \Illuminate\Support\Str::limit($m->body, 160) }}</div></div>
          <form method="POST" action="{{ route('tickets.macros.destroy', $m) }}" onsubmit="return confirm('{{ __('Hapus balasan cepat ini?') }}')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">{{ __('Hapus') }}</button></form>
        </li>
      @empty
        <li class="list-group-item small text-muted">{{ __('Belum ada balasan cepat.') }}</li>
      @endforelse
      </ul>
    </div>
  </div>
</div>
@endsection
