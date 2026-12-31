@php
    $w = app(\App\Services\DashboardWidgets::class)->build(auth()->user());
    $mine = $w['mine'];
    $cel  = $w['celebrations'];
    $initials = fn ($n) => mb_strtoupper(mb_substr(trim($n), 0, 1)) . mb_strtoupper(mb_substr((string) (preg_split('/\s+/', trim($n))[1] ?? ''), 0, 1));
    $when = fn ($d) => $d === 0 ? __('Hari ini') : ($d === 1 ? __('Besok') : __(':n hari lagi', ['n' => $d]));
    $attStatus = \App\Models\HR\AttendanceRecord::$statusLabels;
@endphp

<div class="pp-hero card mb-3 mb-md-4">
    <div class="pp-hero-main">
        <div>
            <div class="pp-hero-hello">{{ __($w['greeting']) }}{{ $w['firstName'] !== '' ? ', ' . $w['firstName'] : '' }}</div>
            <div class="pp-hero-date">{{ \Carbon\Carbon::now()->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('l, j F Y') }}</div>
        </div>
        <div class="pp-hero-actions">
            <a href="{{ route('kudos.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Kirim apresiasi') }}</a>
        </div>
    </div>

    @if($mine)
    <div class="pp-hero-tiles">
        <a class="pp-tile" href="{{ route('leave.mine.index') }}">
            <span class="pp-tile-label">{{ __('Sisa cuti') }}</span>
            @if($mine['leave'])
                <span class="pp-tile-value"><span data-countup="{{ rtrim(rtrim(number_format($mine['leave']['remaining'], 1, '.', ''), '0'), '.') ?: '0' }}">{{ $mine['leave']['remaining'] }}</span> <small>{{ __('hari') }}</small></span>
                <span class="pp-tile-sub">{{ __('dari :n hari', ['n' => rtrim(rtrim(number_format($mine['leave']['allocated'], 1, '.', ''), '0'), '.')]) }} · {{ now()->year }}</span>
            @else
                <span class="pp-tile-value">&ndash;</span>
                <span class="pp-tile-sub">{{ __('Belum ada saldo cuti') }}</span>
            @endif
        </a>
        <div class="pp-tile">
            <span class="pp-tile-label">{{ __('Absen hari ini') }}</span>
            @if($mine['attendance'])
                <span class="pp-tile-value">{{ __($attStatus[$mine['attendance']['status']] ?? ucfirst($mine['attendance']['status'])) }}</span>
                <span class="pp-tile-sub">
                    @if($mine['attendance']['check_in']) {{ __('Jam masuk') }} {{ \Illuminate\Support\Str::of((string) $mine['attendance']['check_in'])->substr(-8, 5) }} @endif
                    @if($mine['attendance']['check_out']) · {{ __('Jam pulang') }} {{ \Illuminate\Support\Str::of((string) $mine['attendance']['check_out'])->substr(-8, 5) }} @endif
                </span>
            @else
                <span class="pp-tile-value pp-muted">{{ __('Belum ada data') }}</span>
                <span class="pp-tile-sub">{{ __('Muncul setelah scan masuk') }}</span>
            @endif
        </div>
        <a class="pp-tile" href="{{ route('payroll.my.index') }}">
            <span class="pp-tile-label">{{ __('Slip gaji terbaru') }}</span>
            @if($mine['slip'] && $mine['slip']->period)
                <span class="pp-tile-value">{{ $mine['slip']->period->period_label }}</span>
                <span class="pp-tile-sub">{{ __('Klik untuk melihat') }}</span>
            @else
                <span class="pp-tile-value pp-muted">&ndash;</span>
                <span class="pp-tile-sub">{{ __('Belum ada slip terbit') }}</span>
            @endif
        </a>
    </div>
    @endif
</div>

<div class="row mb-3 mb-md-4">
    <div class="col-lg-7 mb-3 mb-lg-0">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="font-weight-bold">{{ __('Pengumuman') }}</span>
                <a href="{{ route('announcements.index') }}" class="small">{{ __('Lihat semua') }}</a>
            </div>
            <div class="card-body p-0">
                @forelse($w['announcements'] as $a)
                    <a href="{{ route('announcements.show', $a) }}" class="pp-ann">
                        <span class="badge badge-{{ $a->categoryBadge() }}">{{ __($a->categoryLabel()) }}</span>
                        <span class="pp-ann-body">
                            <span class="pp-ann-title">@if($a->is_pinned)<span class="pp-pin">{{ __('Disematkan') }}</span>@endif{{ $a->title }}</span>
                            <span class="pp-ann-meta">{{ optional($a->published_at ?? $a->created_at)->diffForHumans() }}</span>
                        </span>
                    </a>
                @empty
                    <div class="pp-empty">
                        <div class="pp-empty-ico"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/></svg></div>
                        <div class="pp-empty-title">{{ __('Belum ada pengumuman') }}</div>
                        <div class="pp-empty-sub">{{ __('Kabar terbaru dari HR akan muncul di sini.') }}</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header font-weight-bold">{{ __('Ulang tahun & hari jadi') }}</div>
            <div class="card-body p-0">
                @php $any = $cel['birthdays']->count() + $cel['anniversaries']->count() + $cel['newcomers']->count(); @endphp
                @foreach($cel['birthdays'] as $b)
                    <div class="pp-cel">
                        <span class="pp-av">{{ $initials($b['name']) }}</span>
                        <span class="pp-cel-body"><span class="pp-cel-name">{{ $b['name'] }}</span>
                            <span class="pp-cel-sub">{{ __('Ulang tahun') }} · {{ $b['date']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F') }}</span></span>
                        <span class="pp-cel-when {{ $b['in'] === 0 ? 'is-today' : '' }}">{{ $when($b['in']) }}</span>
                    </div>
                @endforeach
                @foreach($cel['anniversaries'] as $b)
                    <div class="pp-cel">
                        <span class="pp-av pp-av-navy">{{ $initials($b['name']) }}</span>
                        <span class="pp-cel-body"><span class="pp-cel-name">{{ $b['name'] }}</span>
                            <span class="pp-cel-sub">{{ __(':n tahun bersama kami', ['n' => $b['years']]) }}</span></span>
                        <span class="pp-cel-when {{ $b['in'] === 0 ? 'is-today' : '' }}">{{ $when($b['in']) }}</span>
                    </div>
                @endforeach
                @foreach($cel['newcomers'] as $b)
                    <div class="pp-cel">
                        <span class="pp-av pp-av-green">{{ $initials($b['name']) }}</span>
                        <span class="pp-cel-body"><span class="pp-cel-name">{{ $b['name'] }}</span>
                            <span class="pp-cel-sub">{{ __('Karyawan baru') }} · {{ $b['since']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F') }}</span></span>
                        <span class="pp-cel-when">{{ __('Selamat datang') }}</span>
                    </div>
                @endforeach
                @if(! $any)
                    <div class="pp-empty">
                        <div class="pp-empty-ico"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8c-1.5-4-5-4-5-1.5S10 8 12 8zm0 0c1.5-4 5-4 5-1.5S14 8 12 8z"/></svg></div>
                        <div class="pp-empty-title">{{ __('Belum ada perayaan minggu ini') }}</div>
                        <div class="pp-empty-sub">{{ __('Ulang tahun dan hari jadi 7 hari ke depan tampil di sini.') }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
