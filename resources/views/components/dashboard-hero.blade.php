@php
    $w = app(\App\Services\DashboardWidgets::class)->build(auth()->user());
    $mine = $w['mine'];
    $cel  = $w['celebrations'];
    $when = fn ($d) => $d === 0 ? __('Hari ini') : ($d === 1 ? __('Besok') : __(':n hari lagi', ['n' => $d]));
    $attStatus = \App\Models\HR\AttendanceRecord::$statusLabels;
@endphp

<div class="pp-dash" id="ppDash">
<div class="pp-hero card mb-3 mb-md-4"@if(!empty($w['moment']['keys'])) data-confetti='@json($w['moment']['keys'])'@endif>
    @if(!empty($w['moment']['season']))
        <div class="pp-moment pp-moment-season">{{ $w['moment']['season']['text'] }}</div>
    @endif
    @if($w['moment']['birthday'])
        <div class="pp-moment">{{ __('Selamat ulang tahun, :name! Semoga sehat dan sukses selalu.', ['name' => $w['firstName']]) }}</div>
    @elseif($w['moment']['anniversary'])
        <div class="pp-moment">{{ __('Selamat hari jadi kerja ke-:n, :name! Terima kasih sudah bersama kami.', ['n' => $w['moment']['anniversary'], 'name' => $w['firstName']]) }}</div>
    @elseif($w['moment']['milestone'])
        <div class="pp-moment">{{ __('Selamat! :n tahun bersama ProPeople. Terima kasih atas dedikasi Anda, :name.', ['n' => $w['moment']['milestone'], 'name' => $w['firstName']]) }}</div>
    @elseif($w['moment']['welcome'])
        <div class="pp-moment">{{ __('Selamat bergabung, :name! Mulai dari onboarding dan kenali rekan-rekan di direktori.', ['name' => $w['firstName']]) }}
            @if(\Illuminate\Support\Facades\Route::has('directory.index'))<a href="{{ route('directory.index') }}" class="pp-moment-link">{{ __('Buka direktori') }} &rarr;</a>@endif</div>
    @elseif(!empty($w['moment']['leaveApproved']))
        <div class="pp-moment">{{ __('Kabar baik: pengajuan cuti Anda sudah disetujui.') }}</div>
    @endif
    @if(!empty($w['moment']['wishes']) && $w['moment']['wishes']->count())
        <div class="pp-wishes">
            <div class="pp-wishes-title">{{ __('Ucapan untuk Anda') }}</div>
            @foreach($w['moment']['wishes'] as $wish)
                <div class="pp-wish-item"><strong>{{ $wish['name'] }}</strong> — {{ $wish['message'] }}</div>
            @endforeach
        </div>
    @endif
    <div class="pp-hero-main">
        <div>
            <div class="pp-hero-hello">{{ __($w['greeting']) }}{{ $w['firstName'] !== '' ? ', ' . $w['firstName'] : '' }}</div>
            <div class="pp-hero-date">{{ \Carbon\Carbon::now()->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('l, j F Y') }}</div>
        </div>
        <div class="pp-hero-actions">
            <a href="{{ route('kudos.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Kirim apresiasi') }}</a>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-pp-dash-cfg>{{ __('Atur tampilan') }}</button>
        </div>
    </div>

    @if($w['shortcuts']->count())
    <div class="pp-shortcuts">
        <span class="pp-shortcuts-label">{{ __('Pintasan saya') }}</span>
        @foreach($w['shortcuts'] as $sc)
            <span class="pp-chip"><a href="{{ $sc->url }}">{{ $sc->title }}</a><button type="button" data-pp-unpin data-url="{{ $sc->url }}" data-title="{{ $sc->title }}" aria-label="{{ __('Lepas pintasan') }}">&times;</button></span>
        @endforeach
    </div>
    @endif

    <div class="pp-shortcuts pp-recentbar" data-pp-recent hidden></div>

    @if($mine && $mine['onboarding'])
    @php $ob = $mine['onboarding']; $obPct = (int) round($ob['done'] / max(1, $ob['total']) * 100); @endphp
    <a class="pp-onb" href="{{ route('onboarding.mine') }}">
        <span class="pp-onb-text"><strong>{{ __('Onboarding Anda') }}</strong> · {{ __(':a dari :b langkah selesai', ['a' => $ob['done'], 'b' => $ob['total']]) }}</span>
        <span class="pp-onb-bar"><span style="width:{{ $obPct }}%"></span></span>
        <span class="pp-onb-go">{{ __('Lanjutkan') }} &rarr;</span>
    </a>
    @endif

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
        @if(!empty($mine['payday']))
        @php $pdv = $mine['payday']; @endphp
        <a class="pp-tile" href="{{ route('payroll.my.index') }}">
            <span class="pp-tile-label">{{ __('Gajian') }}</span>
            @if($pdv['slip_ready'])
                <span class="pp-tile-value">{{ __('Slip terbit') }}</span>
                <span class="pp-tile-sub">{{ __('Klik untuk melihat') }}</span>
            @elseif($pdv['days'] === 0)
                <span class="pp-tile-value">{{ __('Hari ini!') }}</span>
                <span class="pp-tile-sub">{{ $pdv['date']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F Y') }}</span>
            @else
                <span class="pp-tile-value"><span data-countup="{{ $pdv['days'] }}">{{ $pdv['days'] }}</span> <small>{{ __('hari lagi') }}</small></span>
                <span class="pp-tile-sub">{{ $pdv['date']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F Y') }}</span>
            @endif
        </a>
        @endif
    </div>
    @endif
</div>

@if($mine && ($mine['leave'] || $mine['medical'] || $mine['complete']))
@php
    $ring = fn ($rem, $tot) => $tot > 0 ? max(0, min(100, (int) round($rem / $tot * 100))) : 0;
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.') ?: '0';
@endphp
<div class="row mb-3 mb-md-4" data-pp-card="balances" data-pp-title="{{ __('Saldo & kelengkapan profil') }}">
  @if($mine['leave'] || $mine['medical'])
  <div class="{{ $mine['complete'] ? 'col-lg-8' : 'col-12' }} mb-3 mb-lg-0">
    <div class="card h-100 pp-rings">
      <div class="card-header font-weight-bold">{{ __('Saldo saya') }}</div>
      <div class="card-body d-flex flex-wrap align-items-center" style="gap:1.5rem">
        @if($mine['leave'])
        <div class="pp-ring-item">
          <div class="pp-ring" style="--p: {{ $ring($mine['leave']['remaining'], $mine['leave']['allocated']) }}"><div class="pp-ring-in"><strong>{{ $fmt($mine['leave']['remaining']) }}</strong><small>{{ __('hari') }}</small></div></div>
          <div class="pp-ring-txt"><div class="font-weight-bold">{{ $mine['leave']['name'] }}</div><div class="small text-muted">{{ __('dari :n hari', ['n' => $fmt($mine['leave']['allocated'])]) }}</div>
            <a href="{{ route('leave.mine.create') }}" class="btn btn-sm btn-outline-primary mt-2">{{ __('Ajukan cuti') }}</a></div>
        </div>
        @endif
        @if($mine['medical'])
        <div class="pp-ring-item">
          <div class="pp-ring pp-ring-b" style="--p: {{ $ring($mine['medical']['remaining'], $mine['medical']['initial']) }}"><div class="pp-ring-in"><strong>{{ $ring($mine['medical']['remaining'], $mine['medical']['initial']) }}%</strong><small>{{ __('sisa') }}</small></div></div>
          <div class="pp-ring-txt"><div class="font-weight-bold">{{ __('Plafon medical') }}</div><div class="small text-muted">Rp {{ number_format($mine['medical']['remaining'], 0, ',', '.') }} / {{ number_format($mine['medical']['initial'], 0, ',', '.') }}</div>
            <a href="{{ route('reimbursement.create') }}" class="btn btn-sm btn-outline-primary mt-2">{{ __('Ajukan klaim') }}</a></div>
        </div>
        @endif
      </div>
    </div>
  </div>
  @endif
  @if($mine['complete'])
  <div class="{{ ($mine['leave'] || $mine['medical']) ? 'col-lg-4' : 'col-12' }}">
    <div class="card h-100 pp-complete">
      <div class="card-header font-weight-bold">{{ __('Kelengkapan profil') }}</div>
      <div class="card-body">
        <div class="d-flex align-items-center mb-2"><div class="pp-bar flex-grow-1"><span style="width:{{ $mine['complete']['pct'] }}%"></span></div><strong class="ml-2">{{ $mine['complete']['pct'] }}%</strong></div>
        <div class="small text-muted mb-1">{{ __('Belum lengkap:') }}</div>
        <div>@foreach(array_slice($mine['complete']['missing'], 0, 5) as $m)<span class="pp-miss">{{ __($m) }}</span>@endforeach @if(count($mine['complete']['missing']) > 5)<span class="pp-miss">+{{ count($mine['complete']['missing']) - 5 }}</span>@endif</div>
        <div class="small text-muted mt-2">{{ __('Hubungi HR untuk melengkapi data Anda.') }}</div>
      </div>
    </div>
  </div>
  @endif
</div>
@endif

@if($mine && now()->month === 1)
<div class="card mb-3 mb-md-4 pp-yir-prompt" data-pp-card="yir" data-pp-title="{{ __('Ringkasan tahunan') }}" data-pp-yir="{{ now()->year - 1 }}">
    <div class="card-body d-flex align-items-center flex-wrap" style="gap:.75rem">
        <div class="flex-grow-1"><strong>{{ __('Ringkasan tahun :y Anda sudah siap', ['y' => now()->year - 1]) }}</strong><div class="small text-muted">{{ __('Kehadiran, cuti, apresiasi, dan masa kerja Anda dalam satu halaman.') }}</div></div>
        <a href="{{ route('year-review.show') }}" class="btn btn-sm btn-primary">{{ __('Lihat ringkasan') }}</a>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-pp-yir-close>{{ __('Nanti') }}</button>
    </div>
</div>
@endif

@php $out = $w['outToday'] ?? null; $pulse = $w['pulse'] ?? null; @endphp
@if(($out && ($out['today']->count())) || $pulse)
<div class="row mb-3 mb-md-4" data-pp-card="outpulse" data-pp-title="{{ __('Tim tidak masuk & denyut') }}">
  @if($out && $out['today']->count())
  <div class="{{ $pulse ? 'col-lg-7' : 'col-12' }} mb-3 mb-lg-0">
    <div class="card h-100 pp-out">
      <div class="card-header font-weight-bold d-flex justify-content-between"><span>{{ $out['hr'] ? __('Tidak masuk hari ini') : __('Tim yang tidak masuk hari ini') }}</span><span class="badge badge-light">{{ $out['today']->count() }}</span></div>
      <div class="card-body py-2">
        @foreach($out['today']->take(8) as $o)
          <div class="pp-out-row">@include('components.avatar', ['name' => $o['name'], 'url' => null, 'tone' => 'pp-av-navy'])<span class="pp-out-name">{{ $o['name'] }}</span><span class="pp-out-type">{{ $o['type'] }}</span><span class="pp-out-until">{{ __('s/d') }} {{ $o['until']->format('d/m') }}</span></div>
        @endforeach
        @if($out['today']->count() > 8)<div class="small text-muted mt-1">+{{ $out['today']->count() - 8 }} {{ __('lainnya') }}</div>@endif
        @if($out['back']->count())<div class="small text-muted mt-2">{{ __('Kembali besok') }}: {{ $out['back']->pluck('name')->take(4)->implode(', ') }}</div>@endif
      </div>
    </div>
  </div>
  @endif
  @if($pulse)
  <div class="{{ ($out && $out['today']->count()) ? 'col-lg-5' : 'col-12' }}">
    <div class="card h-100 pp-pulse">
      <div class="card-header font-weight-bold">{{ __('Bagaimana minggu ini?') }}</div>
      <div class="card-body">
        <form method="POST" action="{{ route('pulse.store') }}" class="pp-pulse-faces">@csrf
          @foreach($pulse['faces'] as $sc => $face)<button name="score" value="{{ $sc }}" type="submit" class="pp-face" aria-label="{{ $sc }}/5">{{ $face }}</button>@endforeach
        </form>
        <div class="small text-muted mt-2">{{ __('Satu klik, anonim. HR hanya melihat rata-rata tim.') }}</div>
      </div>
    </div>
  </div>
  @endif
</div>
@endif

@php
    $ppHrU = auth()->user();
    $ppHrItems = ($ppHrU && $ppHrU->can('employee-master.edit'))
        ? \Illuminate\Support\Facades\Cache::remember('hrws:' . $ppHrU->id, 120, fn () => collect(app(\App\Services\HrWorkspace::class)->actionable($ppHrU))->all())
        : [];
@endphp
@if(count($ppHrItems))
<div class="card mb-3 mb-md-4" data-pp-card="hrws" data-pp-title="{{ __('Pusat Kerja HR') }}">
    <div class="card-header d-flex justify-content-between align-items-center"><span class="font-weight-bold">{{ __('Pusat Kerja HR') }}</span><a href="{{ route('hr.workspace') }}" class="small">{{ __('Buka semua') }} &rsaquo;</a></div>
    <div class="card-body py-2 d-flex flex-wrap" style="gap:.5rem">
        @foreach($ppHrItems as $it)
        <a href="{{ $it['url'] }}" class="pp-ws-chip is-{{ $it['tone'] }}"><b>{{ $it['count'] }}</b> {{ $it['label'] }}</a>
        @endforeach
    </div>
</div>
@endif

@if(count($w['actions']))
<div class="card mb-3 mb-md-4 pp-actions" data-pp-card="actions" data-pp-title="{{ __('Perlu tindakan saya') }}">
    <div class="card-header font-weight-bold">{{ __('Perlu tindakan saya') }}</div>
    <div class="card-body p-0">
        @foreach($w['actions'] as $act)
        <div class="pp-act">
            <span class="pp-act-n pp-act-{{ $act['tone'] }}">{{ $act['n'] }}</span>
            <span class="pp-act-label">{{ $act['label'] }}</span>
            <a href="{{ $act['url'] }}" class="btn btn-sm btn-outline-primary">{{ $act['cta'] }}</a>
        </div>
        @endforeach
    </div>
</div>
@endif

<div class="row mb-3 mb-md-4" data-pp-card="feed" data-pp-title="{{ __('Pengumuman & perayaan') }}">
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
                        @include('components.avatar', ['name' => $b['name'], 'url' => $b['avatar'], 'tone' => ''])
                        <span class="pp-cel-body"><span class="pp-cel-name">{{ $b['name'] }}</span>
                            <span class="pp-cel-sub">{{ __('Ulang tahun') }} · {{ $b['date']->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F') }}</span></span>
                        @if($b['can_wish'] && ! $b['wished'])
                            <form method="POST" action="{{ route('kudos.birthday') }}" class="m-0" data-no-loading>@csrf
                                <input type="hidden" name="to_employee_id" value="{{ $b['id'] }}">
                                <button class="btn btn-sm btn-outline-primary pp-wish">{{ __('Beri ucapan') }}</button>
                            </form>
                        @elseif($b['wished'])
                            <span class="pp-cel-when">{{ __('Terkirim') }}</span>
                        @else
                            <span class="pp-cel-when {{ $b['in'] === 0 ? 'is-today' : '' }}">{{ $when($b['in']) }}</span>
                        @endif
                    </div>
                @endforeach
                @foreach($cel['anniversaries'] as $b)
                    <div class="pp-cel">
                        @include('components.avatar', ['name' => $b['name'], 'url' => $b['avatar'], 'tone' => 'pp-av-navy'])
                        <span class="pp-cel-body"><span class="pp-cel-name">{{ $b['name'] }}</span>
                            <span class="pp-cel-sub">{{ __(':n tahun bersama kami', ['n' => $b['years']]) }}</span></span>
                        <span class="pp-cel-when {{ $b['in'] === 0 ? 'is-today' : '' }}">{{ $when($b['in']) }}</span>
                    </div>
                @endforeach
                @foreach($cel['newcomers'] as $b)
                    <div class="pp-cel">
                        @include('components.avatar', ['name' => $b['name'], 'url' => $b['avatar'], 'tone' => 'pp-av-green'])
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
</div>
