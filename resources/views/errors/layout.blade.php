<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2A4A">
    <title>@yield('code') — {{ config('app.name', 'ProPeople') }}</title>
    <link href="{{ asset('css/propeople-fonts.css') }}" rel="stylesheet">
    <script>try{var t=localStorage.getItem('pp-theme')||'light';if(t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
    <style>
        :root{--bg:#F6F7F9;--card:#fff;--line:#E3E7EE;--ink:#1B2433;--muted:#5B6577;--navy:#0F2A4A;--accent:#E46A1F}
        html[data-theme=dark]{--bg:#0E131B;--card:#161D29;--line:#273041;--ink:#E3E8F0;--muted:#97A3B6;--navy:#9DB9E8}
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'IBM Plex Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:18px;box-shadow:0 10px 34px rgba(16,28,52,.1);padding:44px 40px 32px;text-align:center;max-width:500px;width:100%}
        .logo{height:34px;width:auto;margin-bottom:26px}
        .ico{width:64px;height:64px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:rgba(228,106,31,.12);color:var(--accent)}
        .code{font-family:'Source Serif 4',Georgia,serif;font-size:4.2rem;font-weight:700;line-height:1;letter-spacing:-2px;color:var(--navy)}
        h1{font-size:1.25rem;font-weight:700;margin:10px 0 8px}
        p{font-size:.92rem;color:var(--muted);line-height:1.65;margin-bottom:26px}
        .acts{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
        .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border-radius:10px;font-size:.9rem;font-weight:600;text-decoration:none;cursor:pointer;border:2px solid var(--navy);background:var(--navy);color:#fff;transition:transform .15s}
        html[data-theme=dark] .btn{color:#0E131B}
        .btn:hover{transform:translateY(-1px)}
        .btn-ghost{background:transparent;color:var(--navy)}
        .meta{margin-top:26px;padding-top:18px;border-top:1px solid var(--line);font-size:.76rem;color:var(--muted)}
        @media(prefers-reduced-motion:reduce){.btn{transition:none}}
    </style>
</head>
<body>
<main class="card">
    <img class="logo" src="{{ asset('img/logo-pe.png') }}" alt="{{ config('app.name', 'ProPeople') }}">
    <div class="ico">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@yield('svg')</svg>
    </div>
    <div class="code">@yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('description')</p>
    <div class="acts">
        @hasSection('primary')
            @yield('primary')
        @else
            @auth
                <a href="{{ route('dashboard') }}" class="btn">{{ __('Ke Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn">{{ __('Masuk') }}</a>
            @endauth
        @endif
        <a href="#" class="btn btn-ghost" onclick="if(history.length>1){history.back()}else{location.href='{{ url('/') }}'}return false;">{{ __('Kembali') }}</a>
    </div>
    <div class="meta">{{ config('app.name', 'ProPeople') }} &bull; PT. Pro Energi</div>
</main>
</body>
</html>
