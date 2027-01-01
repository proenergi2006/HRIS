@extends('layouts.grain')
@section('title', __('Pengingat Massal'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <a class="small" href="{{ route('hr.workspace') }}">&lsaquo; {{ __('Pusat Kerja HR') }}</a>
  <div class="h3 mb-0">{{ __('Pengingat Massal') }}</div>
  <small class="text-muted">{{ __('Pilih kelompok, periksa daftar penerima, lalu kirim notifikasi sekaligus.') }}</small>
</div>

<form method="GET" class="card mb-3"><div class="card-body d-flex flex-wrap align-items-end" style="gap:.75rem">
  <div><label class="small mb-0">{{ __('Kelompok') }}</label>
    <select name="a" class="form-control form-control-sm" id="nudA" onchange="this.form.submit()"><option value="">— {{ __('pilih') }} —</option>@foreach($audiences as $k => $l)<option value="{{ $k }}" @selected($audience === $k)>{{ $l }}</option>@endforeach</select></div>
  @if($audience === 'policy')
  <div><label class="small mb-0">{{ __('Dokumen') }}</label>
    <select name="p" class="form-control form-control-sm" onchange="this.form.submit()"><option value="">— {{ __('pilih') }} —</option>@foreach($docs as $d)<option value="{{ $d->id }}" @selected((string) $param === (string) $d->id)>{{ $d->title }} (v{{ $d->version }})</option>@endforeach</select></div>
  @endif
</div></form>

@if($audience && $list->isNotEmpty())
<form method="POST" action="{{ route('hr.nudges.send') }}" class="card mb-3">
  @csrf
  <input type="hidden" name="audience" value="{{ $audience }}">
  <div class="card-header font-weight-bold">{{ __('Penerima') }} ({{ $list->count() }})</div>
  <div class="card-body">
    <div class="form-row">
      <div class="form-group col-md-4"><label class="small">{{ __('Judul') }}</label><input name="title" class="form-control form-control-sm" maxlength="160" required value="{{ old('title', $default['title']) }}"></div>
      <div class="form-group col-md-8"><label class="small">{{ __('Pesan') }}</label><input name="message" class="form-control form-control-sm" maxlength="1000" required value="{{ old('message', $default['message']) }}"></div>
    </div>
    <input type="hidden" name="url" value="{{ $default['url'] }}">
    <div class="mb-2"><label class="small"><input type="checkbox" id="nudAll" checked> {{ __('Pilih semua') }}</label></div>
    <div class="pp-nud-list">
      @foreach($list as $e)
        <label class="pp-nud-item"><input type="checkbox" name="employee_ids[]" value="{{ $e->id }}" checked> <span>{{ $e->name }} <small class="text-muted">{{ $e->position?->name }}</small></span></label>
      @endforeach
    </div>
    <button class="btn btn-primary mt-3" onclick="return confirm('{{ __('Kirim pengingat ke penerima terpilih?') }}')">{{ __('Kirim pengingat') }}</button>
  </div>
</form>
@elseif($audience)
  <div class="card mb-3"><div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada penerima pada kelompok ini.') }}</div></div></div>
@endif

<div class="card"><div class="card-header font-weight-bold">{{ __('Riwayat pengiriman') }}</div>
  <ul class="list-group list-group-flush">
  @forelse($history as $h)
    <li class="list-group-item small"><strong>{{ $h->title }}</strong> · {{ $h->recipient_count }} {{ __('penerima') }} · {{ $h->sender?->name }} · {{ $h->created_at->format('d/m/Y H:i') }}
      <details><summary class="text-muted" style="cursor:pointer">{{ __('Lihat penerima') }}</summary><div class="text-muted">{{ implode(', ', $h->recipient_names ?? []) }}</div></details></li>
  @empty
    <li class="list-group-item small text-muted">{{ __('Belum ada pengiriman.') }}</li>
  @endforelse
  </ul>
</div>
@endsection

@section('scripts')
<script>
var all = document.getElementById('nudAll');
if (all) all.addEventListener('change', function () { document.querySelectorAll('input[name="employee_ids[]"]').forEach(function (c) { c.checked = all.checked; }); });
</script>
@endsection
