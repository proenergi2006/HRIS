@extends('layouts.grain')
@section('title', __('Profil Saya'))

@section('content')
@include('components.notification')

@php $ppEmp = auth()->user()->employee; $ppComp = $ppEmp ? app(\App\Services\ProfileCompleteness::class)->for($ppEmp) : null; @endphp
@if($ppComp)
<div class="card mb-3 mb-md-4 pp-complete">
    <div class="card-body">
        <div class="d-flex align-items-center mb-2">
            <strong class="mr-3">{{ __('Kelengkapan profil') }}</strong>
            <div class="pp-bar flex-grow-1"><span style="width:{{ $ppComp['pct'] }}%"></span></div>
            <strong class="ml-3">{{ $ppComp['pct'] }}%</strong>
        </div>
        @if($ppComp['missing'])
            <div class="small text-muted mb-1">{{ __('Belum lengkap:') }}</div>
            <div>@foreach($ppComp['missing'] as $m)<span class="pp-miss">{{ __($m) }}</span>@endforeach</div>
            <div class="small text-muted mt-2">{{ __('Hubungi HR untuk melengkapi data Anda.') }}</div>
        @else
            <div class="small text-success">{{ __('Data Anda sudah lengkap. Terima kasih!') }}</div>
        @endif
    </div>
</div>
@endif

<div class="card mb-3 mb-md-4">
    <div class="card-body">
        <nav class="d-none d-md-block" aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Profil Saya') }}</li>
            </ol>
        </nav>

        <div class="mb-4 d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center font-weight-bold"
                 style="width:52px;height:52px;font-size:1.3rem;flex-shrink:0;">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div>
                <div class="h4 mb-0">{{ auth()->user()->name }}</div>
                <small class="text-muted">{{ auth()->user()->email }}
                    @foreach(auth()->user()->getRoleNames() as $role)
                        <span class="badge badge-secondary ml-1">{{ $role }}</span>
                    @endforeach
                </small>
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST">
            @csrf

            {{-- Info dasar --}}
            <div class="font-weight-bold text-uppercase small text-muted mb-3" style="letter-spacing:.6px;">{{ __('Informasi Akun') }}</div>
            <div class="form-row">
                <div class="form-group col-12 col-md-6">
                    <label for="name">{{ __('Nama Lengkap') }}</label>
                    <input type="text" id="name" name="name"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', auth()->user()->name) }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-12 col-md-6">
                    <label for="email">{{ __('Alamat Email') }}</label>
                    <input type="email" id="email" name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email', auth()->user()->email) }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <hr class="my-4">

            {{-- Ganti password --}}
            <div class="font-weight-bold text-uppercase small text-muted mb-1" style="letter-spacing:.6px;">{{ __('Ganti Password') }}</div>
            <small class="text-muted d-block mb-3">{{ __('Kosongkan jika tidak ingin mengganti password.') }}</small>
            <div class="form-row">
                <div class="form-group col-12 col-md-4">
                    <label for="old_password">{{ __('Password Saat Ini') }}</label>
                    <input type="password" id="old_password" name="old_password"
                        class="form-control @error('old_password') is-invalid @enderror"
                        placeholder="{{ __('Password lama Anda') }}" autocomplete="current-password">
                    @error('old_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-12 col-md-4">
                    <label for="password">{{ __('Password Baru') }}</label>
                    <input type="password" id="password" name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="{{ __('Min. 6 karakter') }}" autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-12 col-md-4">
                    <label for="password_confirmation">{{ __('Konfirmasi Password Baru') }}</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        class="form-control"
                        placeholder="{{ __('Ulangi password baru') }}" autocomplete="new-password">
                </div>
            </div>

            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-primary px-4">{{ __('Simpan Perubahan') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
