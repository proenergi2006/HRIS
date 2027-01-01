@extends('layouts.grain')
@section('title', __('Keamanan Akun'))

@section('content')
@include('components.notification')
<div class="mb-3"><div class="h3 mb-0">{{ __('Keamanan Akun') }}</div><small class="text-muted">{{ __('Pantau aktivitas login dan kelola sesi Anda.') }}</small></div>

<div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Login terakhir Anda') }}</div><div class="card-body">
  @if($prev)
    <div class="pp-sec-big">{{ $prev['at']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('l, j F Y · H:i') }}</div>
    <div class="text-muted">{{ $prev['device'] }} @if($prev['ip']) · IP {{ $prev['ip'] }} @endif</div>
    <div class="small text-muted mt-2">{{ __('Bukan Anda? Segera ganti password di Profil Saya dan hubungi HR/IT.') }}</div>
  @else
    <div class="text-muted">{{ __('Belum ada catatan login sebelumnya.') }}</div>
  @endif
  @if($last)<div class="small text-muted mt-3">{{ __('Sesi ini dimulai') }}: {{ $last['at']->format('d/m/Y H:i') }} · {{ $last['device'] }}</div>@endif
</div></div>

<div class="card"><div class="card-header font-weight-bold">{{ __('Sesi aktif') }}</div><div class="card-body p-0">
  @if(! $dbSessions)
    <div class="p-3 small text-muted">{{ __('Daftar sesi tersedia bila server memakai penyimpanan sesi database (SESSION_DRIVER=database). Hubungi admin untuk mengaktifkannya.') }}</div>
  @else
    @foreach($sessions as $s)
      <div class="pp-sys-row"><span class="pp-sys-dot {{ $s['current'] ? 'pp-sys-ok' : 'pp-sys-warn' }}">{{ $s['current'] ? '✓' : '•' }}</span>
        <div><div class="font-weight-bold">{{ $s['device'] }} @if($s['current'])<span class="badge badge-success">{{ __('Perangkat ini') }}</span>@endif</div>
        <div class="small text-muted">IP {{ $s['ip'] ?: '—' }} · {{ __('aktif') }} {{ $s['at']->diffForHumans() }}</div></div></div>
    @endforeach
    @if($sessions->count() > 1)
    <div class="p-3 border-top">
      <form method="POST" action="{{ route('account.logout-others') }}" class="form-inline" style="gap:.5rem">@csrf
        <input type="password" name="password" class="form-control form-control-sm" placeholder="{{ __('Password Anda') }}" required autocomplete="current-password">
        <button class="btn btn-sm btn-danger">{{ __('Keluar dari perangkat lain') }}</button>
      </form>
      @error('password')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
    </div>
    @endif
  @endif
</div></div>
@endsection
