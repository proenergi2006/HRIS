@extends('layouts.grain')
@section('title', __('Preferensi Notifikasi'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center"><div class="h3 mb-0">{{ __('Preferensi Notifikasi') }}</div><a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary">&larr; {{ __('Kembali') }}</a></div>
<div class="card"><div class="card-body">
  @if(! $ready)
    <div class="text-muted small">{{ __('Fitur ini aktif setelah migrasi dijalankan.') }}</div>
  @else
  <p class="small text-muted">{{ __('Pilih notifikasi yang ingin Anda terima. Notifikasi penting seperti persetujuan, slip gaji, dan hasil pengajuan selalu dikirim.') }}</p>
  <form method="POST" action="{{ route('account.notifications.save') }}">@csrf
    @foreach($cats as $k => [$label, $desc])
      <label class="pp-pref"><input type="checkbox" name="cat[]" value="{{ $k }}" @checked(! in_array($k, $off, true))>
        <span><strong>{{ __($label) }}</strong><small class="d-block text-muted">{{ __($desc) }}</small></span></label>
    @endforeach
    <button class="btn btn-sm btn-primary mt-2">{{ __('Simpan') }}</button>
  </form>
  @endif
</div></div>
@endsection
