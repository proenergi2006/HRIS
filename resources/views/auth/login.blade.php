@extends('layouts.grain-auth')
@section('title', __('Masuk'))

@section('content')
<style>
    :root { --pe-dark: #0F2A4A; }
    html, body { height: 100%; }
    body { margin: 0; background: var(--pe-dark); }

    .login-page {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 24px;
        padding: 32px 20px;
        position: relative;
        overflow: hidden;
        background: var(--pe-dark);
    }
    /* Latar: foto yang sama di-blur memenuhi layar (tanpa sisi kosong di layar sempit). */
    .login-page::before {
        content: '';
        position: absolute;
        inset: -40px;
        background: url('{{ asset('img/login-bg.jpg') }}') center / cover no-repeat;
        filter: blur(28px) brightness(.5) saturate(1.05);
        pointer-events: none;
    }
    .login-visual {
        position: relative; z-index: 1; flex: 1 1 auto; min-width: 0;
        display: flex; align-items: center; justify-content: center;
    }
    .login-visual img {
        display: block; width: auto; height: auto;
        max-width: 100%; max-height: calc(100vh - 64px);
        border-radius: 12px;
        box-shadow: 0 24px 60px rgba(4, 12, 26, .45);
    }
    /* Desktop: foto penuh layar, kartu di kanan. Peredam gelap rata (bukan gradient) supaya kartu terbaca. */
    @media (min-width: 992px) {
        .login-page { flex-direction: row; justify-content: flex-end; padding: 32px 7vw; }
        .login-page::before { inset: 0; filter: none; background-position: left center; }
        .login-page::after { content: ''; position: absolute; inset: 0; background: rgba(8, 14, 26, .28); pointer-events: none; }
        .login-visual { display: none; }
        .login-card { flex: none; }
    }
    @media (max-width: 575.98px) { .login-visual { display: none; } }

    /* ── Kartu masuk ── */
    .login-card {
        position: relative; z-index: 1;
        width: min(400px, 92vw);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 20px 50px rgba(4, 12, 26, .30);
        padding: 40px 34px 32px;
        animation: pp-in .5s cubic-bezier(.22, .61, .36, 1) both;
    }
    .card-logo { display: block; height: 52px; margin: 0 auto 22px; object-fit: contain; }
    .login-card h2 {
        font-family: "Source Serif 4", Georgia, serif !important;
        font-size: 1.5rem; font-weight: 600; letter-spacing: -.01em;
        color: var(--pe-dark); margin-bottom: 6px; text-align: center;
    }
    .login-card .subtitle { font-size: .84rem; color: #5B6577; margin-bottom: 26px; text-align: center; }
    .login-card .form-label { font-size: .8rem; font-weight: 500; color: #1B2433; margin-bottom: 5px; display: block; }
    .input-icon-wrap { position: relative; }
    .input-icon-wrap svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #8A94A6; pointer-events: none; }
    .login-card .form-control {
        border: 1px solid #CBD3E0; border-radius: 6px;
        padding: 10px 14px 10px 38px; font-size: .92rem; width: 100%;
        transition: border-color .15s, box-shadow .15s;
    }
    .login-card .form-control:focus { border-color: #1E4FA3; box-shadow: 0 0 0 3px rgba(30, 79, 163, .15); outline: none; }
    .btn-signin {
        background: var(--pe-dark); color: #fff; border: 0; border-radius: 6px;
        padding: 12px; width: 100%; font-size: .95rem; font-weight: 600; cursor: pointer;
        margin-top: 10px; transition: background-color .15s, transform .1s;
    }
    .btn-signin:hover { background: #183A63; }
    .btn-signin:active { transform: translateY(1px); }
    .login-card a { color: #5B6577; }
    .login-card a:hover { color: var(--pe-dark); }

    @keyframes pp-in { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .login-card { animation: none; } }
</style>

<div class="login-page">
    <div class="login-visual">
        <img src="{{ asset('img/login-bg.jpg') }}" alt="{{ __('PT Pro Trans Internasional dan anak perusahaan') }}">
    </div>

    <div class="login-card">
        <img src="{{ asset('img/logo-pe.png') }}" class="card-logo" alt="{{ __('ProPeople') }}">
        <h2>{{ __('common.login_welcome') }}</h2>
        <p class="subtitle">{{ __('common.login_subtitle') }}</p>

        @if(session('status'))
            <div class="alert alert-warning py-2 mb-3" style="font-size:0.85rem;">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger py-2 mb-3" style="font-size:0.85rem;">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" onsubmit="try{sessionStorage.setItem('pp-intro','1')}catch(e){}">
            @csrf

            <div class="form-group mb-3">
                <label class="form-label" for="email">{{ __('common.login_email') }}</label>
                <div class="input-icon-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z" opacity="0"/><path d="M22 6l-10 7L2 6"/><path d="M2 6h20v12H2z"/></svg>
                    <input id="email" type="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           placeholder="nama@proenergi.co.id"
                           required autofocus>
                </div>
                @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group mb-3">
                <div class="d-flex justify-content-between">
                    <label class="form-label" for="password">{{ __('common.login_password') }}</label>
                    @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                           style="font-size:0.76rem; color:#6b7280;">{{ __('common.login_forgot') }}</a>
                    @endif
                </div>
                <div class="input-icon-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input id="password" type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="••••••••"
                           required>
                </div>
                @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group mb-1">
                <label style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:#4b5563;cursor:pointer;">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    {{ __('common.login_remember') }}
                </label>
            </div>

            <button type="submit" class="btn-signin">{{ __('common.login_btn') }}</button>
        </form>
        <script>try{sessionStorage.removeItem('pp-intro')}catch(e){}</script>
    </div>

</div>
@endsection
