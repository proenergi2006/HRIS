<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'ProPeople') }} - @yield('title')</title>
    <link rel="icon" type="image/png" href="{{ asset('img/propeople-icon.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="#0F2A4A">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ProPeople">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">

    <!-- Styles -->
    <link href="{{ asset('graindashboard/css/graindashboard.css') }}" rel="stylesheet">
    <script src="{{ asset('js/propeople-theme-boot.js') }}?v={{ @filemtime(public_path('js/propeople-theme-boot.js')) }}"></script>
    <link href="{{ asset('css/propeople-blue.css') }}?v={{ @filemtime(public_path('css/propeople-blue.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/propeople-theme.css') }}?v={{ @filemtime(public_path('css/propeople-theme.css')) }}" rel="stylesheet">
    <link href="{{ asset('vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}" rel="stylesheet">
    <link rel="preload" href="{{ asset('fonts/ibm-plex-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/source-serif-4-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/propeople-charts.js') }}?v={{ @filemtime(public_path('js/propeople-charts.js')) }}"></script>
    <style>
      /* graindashboard.css menyembunyikan semua badge di sidebar (opacity:0) tanpa
         ada aturan yang menampilkannya lagi — override supaya badge notifikasi
         (appraisal, reimbursement, perdin, whistleblower, dst) selalu terlihat. */
      .side-nav-menu-link [class*="badge"] { opacity: 1; }

      /* Badge kecil di icon sidebar — selalu terlihat walaupun sidebar compact/mini */
      .sidebar-icon-badge {
        position: absolute;
        top: -5px;
        right: -7px;
        min-width: 16px;
        height: 16px;
        padding: 0 4px;
        border-radius: 8px;
        font-size: 0.6rem;
        font-weight: 700;
        line-height: 16px;
        text-align: center;
        color: #fff;
        pointer-events: none;
      }
      .sidebar-icon-badge.badge-danger  { background: #dc3545; }
      .sidebar-icon-badge.badge-warning { background: #f59e0b; color: #1a1a1a; }

      /* ── Indikator loading pindah halaman ── */
      #nprog { position: fixed; top: 0; left: 0; right: 0; height: 3px; z-index: 3000;
               pointer-events: none; opacity: 0; transition: opacity .25s ease; }
      #nprog.active { opacity: 1; }
      #nprog .bar {
        height: 100%; width: 0;
        background: #E46A1F;
        transition: width .35s cubic-bezier(.1,.85,.25,1);
      }

      #nav-spinner {
        position: fixed; right: 20px; bottom: 20px; z-index: 3000;
        display: flex; align-items: center; gap: 10px;
        background: #0F2A4A; color: #fff; font-size: .82rem; font-weight: 600;
        padding: 9px 15px; border-radius: 10px;
        box-shadow: 0 10px 30px rgba(4,12,26,.32);
        opacity: 0; transform: translateY(12px); pointer-events: none;
        transition: opacity .25s ease, transform .25s ease;
      }
      #nav-spinner.show { opacity: 1; transform: translateY(0); }
      #nav-spinner .ring {
        width: 16px; height: 16px; border-radius: 50%;
        border: 2px solid rgba(255,255,255,.28); border-top-color: #E46A1F;
        animation: nprog-spin .7s linear infinite;
      }
      @keyframes nprog-spin { to { transform: rotate(360deg); } }
      @media (prefers-reduced-motion: reduce) {
        #nav-spinner .ring { animation: none; }
      }
    </style>
    @yield('styles')
<script>try{if(localStorage.getItem('pp-layout')==='horizontal')document.documentElement.classList.add('pp-h')}catch(e){}</script>
</head>

  <body class="has-sidebar has-fixed-sidebar-and-header">
    <script>
    /* Efek "pintu terbuka" sekali setelah login berhasil (flag dari halaman login) */
    (function(){
      try {
        if (!sessionStorage.getItem('pp-intro')) return;
        sessionStorage.removeItem('pp-intro');
        if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var d = document.createElement('div');
        d.id = 'pp-intro';
        d.innerHTML = '<i class="pp-door pp-door-l"></i><i class="pp-door pp-door-r"></i>'
          + '<img class="pp-intro-logo" src="{{ asset('img/logo-pe.png') }}" alt="">';
        document.body.appendChild(d);
        setTimeout(function(){ d.classList.add('open'); }, 650);
        setTimeout(function(){ d.remove(); }, 1750);
      } catch(e) {}
    })();
    /* Logout: pintu menutup dulu, baru form dikirim */
    window.ppLogout = function(form){
      var go = function(){ form.submit(); };
      try {
        if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return go();
        if (document.getElementById('pp-intro')) return go();
        var d = document.createElement('div');
        d.id = 'pp-intro';
        d.className = 'open';
        d.innerHTML = '<i class="pp-door pp-door-l"></i><i class="pp-door pp-door-r"></i>'
          + '<img class="pp-intro-logo" style="animation:none;opacity:0" src="{{ asset('img/logo-pe.png') }}" alt="">';
        document.body.appendChild(d);
        void d.offsetWidth;
        d.classList.remove('open');
        d.querySelector('.pp-intro-logo').style.opacity = '1';
        setTimeout(go, 1100);
      } catch(e) { go(); }
    };
    </script>
    <div id="nprog"><div class="bar"></div></div>
    <div id="nav-spinner"><span class="ring"></span> {{ __('Memuat halaman…') }}</div>
	@include('components.header')

    {{-- Backdrop di belakang sidebar mobile (off-canvas). Tema sudah punya toggle
         body.side-nav-hidden (dilepas saat sidebar dibuka di layar <992px) dan
         atribut data-close-invoker="#sidebarClose" di tombol hamburger, tapi elemen
         #sidebarClose-nya sendiri tidak pernah dibuat — jadi menu tidak bisa ditutup
         dengan tap di luar, dan konten di belakangnya tetap kelihatan terang & bisa
         dipencet tembus. id="sidebarClose" dipertahankan (dipakai tema), class kita
         sendiri yang atur tampilan gelapnya. --}}
    <div id="sidebarClose" class="mobile-nav-backdrop" onclick="document.querySelector('.js-side-nav')?.click()"></div>
    <style>
      .mobile-nav-backdrop{display:none}
      @media (max-width:991.98px){
        body:not(.side-nav-hidden) .mobile-nav-backdrop{
          display:block;position:fixed;inset:0;background:rgba(20,24,40,.45);z-index:98;
        }
      }
    </style>

    <main class="main">
	  @include('components.sidebar')

      <div class="content">
        <div class="py-4 px-3 px-md-4">

			@yield('content')

        </div>

		@include('components.footer')

      </div>
    </main>

	<script src="{{ asset('graindashboard/js/graindashboard.js') }}"></script>
	<script src="{{ asset('graindashboard/js/graindashboard.vendor.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
    window.siproDtLang = {
        lengthMenu: @json(__('Tampilkan _MENU_ data')),
        zeroRecords: @json(__('Tidak ada data yang ditemukan')),
        info: @json(__('Menampilkan _START_ - _END_ dari _TOTAL_ data')),
        infoEmpty: @json(__('Tidak ada data')),
        infoFiltered: @json(__('(difilter dari _MAX_ total data)')),
        search: @json(__('Cari:')),
        paginate: { first: @json(__('Pertama')), last: @json(__('Terakhir')), next:'&rsaquo;', previous:'&lsaquo;' },
        emptyTable: @json(__('Tidak ada data tersedia'))
    };
    </script>
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    @if(app()->getLocale() === 'id')
    <script src="{{ asset('vendor/flatpickr/l10n-id.js') }}"></script>
    @endif
    <script src="{{ asset('js/date-inputs.js') }}?v={{ @filemtime(public_path('js/date-inputs.js')) }}"></script>
    @yield('scripts')
    @php
      $ppI18n = ['menu' => __('Menu'), 'settings' => __('Pengaturan tampilan'), 'layout' => __('Tata letak menu'),
                 'vertical' => __('Vertikal (samping)'), 'horizontal' => __('Horizontal (atas)'), 'note' => __('Pilihan tersimpan di browser ini.'),
                 'appearance' => __('Tema'), 'light' => __('Terang'), 'dark' => __('Gelap'), 'system' => __('Sistem'),
                 'density' => __('Kepadatan tabel'), 'comfortable' => __('Lega'), 'compact' => __('Rapat'),
                 'color' => __('Warna utama'), 'custom' => __('Warna sendiri'), 'reset' => __('Kembalikan ke bawaan'),
                 'searchTitle' => __('Pencarian cepat'), 'searchPlaceholder' => __('Cari halaman atau karyawan…'), 'searchRecent' => __('Terakhir dibuka'),
                 'searchPages' => __('Halaman'), 'searchEmployees' => __('Karyawan'), 'searchEmpty' => __('Tidak ada hasil untuk'), 'searchInactive' => __('nonaktif'),
                 'searchMove' => __('pilih'), 'searchOpen' => __('buka'), 'searchClose' => __('tutup'),
                 'kbTitle' => __('Pintasan keyboard'), 'kbSearch' => __('Pencarian cepat'), 'kbHelp' => __('Bantuan pintasan ini'), 'kbDashboard' => __('Dashboard'),
                 'kbLeave' => __('Cuti saya'), 'kbPayslip' => __('Slip gaji saya'), 'kbAnnouncements' => __('Pengumuman'), 'kbCalendar' => __('Kalender tim'),
                 'kbDirectory' => __('Direktori karyawan'), 'kbProfile' => __('Profil saya'), 'kbPending' => __('Tekan huruf berikutnya…'), 'kbHelpShort' => __('bantuan'),
                 'tourReplay' => __('Ulangi tur singkat'), 'tourSkip' => __('Lewati'), 'tourPrev' => __('Kembali'), 'tourNext' => __('Lanjut'), 'tourDone' => __('Selesai'),
                 'tourMenuTitle' => __('Menu utama'), 'tourMenu' => __('Semua modul ada di sini sesuai hak akses Anda. Bisa diganti ke tata letak horizontal lewat tombol pengaturan.'),
                 'tourSearchTitle' => __('Pencarian cepat'), 'tourSearch' => __('Tekan Ctrl+K (atau /) untuk loncat ke halaman mana pun, atau mencari karyawan.'),
                 'tourPinTitle' => __('Sematkan halaman'), 'tourPin' => __('Klik bintang untuk menyematkan halaman favorit. Muncul sebagai pintasan di dashboard.'),
                 'tourBellTitle' => __('Notifikasi'), 'tourBell' => __('Persetujuan, slip gaji terbit, hasil cuti, dan pengumuman muncul di sini.'),
                 'searchContent' => __('Konten'), 'fbBtn' => __('Kirim masukan'), 'fbTitle' => __('Kirim masukan'), 'fbType' => __('Jenis'), 'fbBug' => __('Ada yang error'), 'fbIdea' => __('Saran'), 'fbOther' => __('Lainnya'),
                 'fbMsg' => __('Ceritakan singkat apa yang terjadi atau yang Anda inginkan…'), 'fbSend' => __('Kirim'), 'fbCancel' => __('Batal'), 'fbThanks' => __('Terima kasih, masukan Anda terkirim.'), 'fbFail' => __('Gagal mengirim masukan.'), 'fbShort' => __('Tulis minimal 5 karakter.'),
                 'actionLabel' => __('Aksi'), 'actionsTitle' => __('Aksi cepat'), 'actLeave' => __('Ajukan cuti'), 'peekBtn' => __('Intip ringkasan'), 'peekLoading' => __('Memuat…'), 'peekErr' => __('Gagal memuat ringkasan.'), 'peekClose' => __('Tutup'), 'actWorkspace' => __('Buka Pusat Kerja HR'), 'actTicket' => __('Buat tiket HR'), 'actCert' => __('Sertifikasi saya'), 'actKudos' => __('Kirim apresiasi'), 'actPayslip' => __('Lihat slip gaji saya'), 'actSim' => __('Buka simulator take-home'), 'actHelp' => __('Buka Pusat Bantuan'),
                 'actTheme' => __('Ganti tema terang/gelap'), 'actFocus' => __('Mode fokus (sembunyikan menu)'), 'actFeedback' => __('Kirim masukan'), 'actTour' => __('Ulangi tur singkat'), 'actWn' => __('Apa yang baru'),
                 'a11y' => __('Aksesibilitas'), 'fsText' => __('Ukuran teks'), 'fsSm' => __('Kecil'), 'fsMd' => __('Normal'), 'fsLg' => __('Besar'), 'fsXl' => __('Sangat besar'), 'rm' => __('Kurangi animasi'), 'hc' => __('Kontras tinggi'),
                 'dashCfg' => __('Atur tampilan'), 'dashCfgTitle' => __('Kartu dashboard'), 'dashUp' => __('Naik'), 'dashDown' => __('Turun'), 'dashReset' => __('Kembalikan urutan'), 'hintOk' => __('Mengerti'),
                 'hintTools' => __('Alat tabel: pilih baris, unduh CSV, dan sembunyikan kolom. Pilihan kolom diingat untuk halaman ini.'), 'hintFilter' => __('Simpan kombinasi filter yang sering dipakai, lalu buka lagi dengan satu klik.'),
                 'hintQr' => __('Tampilkan kode QR agar kontak ini bisa dipindai dari HP.'), 'hintFab' => __('Ada masalah atau saran? Kirim masukan dari sini. Tombol satunya menyembunyikan menu untuk mode fokus.'), 'hintDash' => __('Sembunyikan atau urutkan kartu dashboard sesuai kebutuhan Anda.'),
                 'selPick' => __('Pilih'), 'selSelected' => __('dipilih'), 'selCopy' => __('Salin'), 'selCsv' => __('CSV terpilih'), 'selCancel' => __('Batal'), 'selAll' => __('Pilih semua'), 'selCopied' => __('Baris terpilih tersalin'), 'selCopyFail' => __('Gagal menyalin'),
                 'draftFound' => __('Draf tersimpan :t'), 'draftRestore' => __('Pulihkan'), 'draftDiscard' => __('Buang'), 'draftRestored' => __('Draf dipulihkan'),
                 'qrHint' => __('Arahkan kamera HP ke kode ini untuk menyimpan kontak.'),
                 'focusOn' => __('Mode fokus'), 'focusOff' => __('Keluar mode fokus (Esc)'), 'csv' => __('CSV'),
                 'undo' => __('Urungkan'), 'undoDone' => __('Dibatalkan'), 'recent' => __('Terakhir dibuka'),
                 'filterSave' => __('Simpan filter'), 'filterSaved' => __('Filter tersimpan'), 'filterNone' => __('Belum ada filter tersimpan'), 'filterName' => __('Nama filter ini?'),
                 'filterOk' => __('Filter disimpan'), 'filterDel' => __('Hapus'), 'cols' => __('Kolom'), 'colsAll' => __('Tampilkan semua'),
                 'dropTitle' => __('Seret file ke sini atau klik untuk memilih'), 'dropTooBig' => __('Ukuran file melebihi batas :n MB'), 'dropRemove' => __('Hapus file'),
                 'wnTitle' => __('Apa yang baru'), 'wnClose' => __('Mengerti'), 'wnTour' => __('Lihat tur'),
                 'tourCfgTitle' => __('Tampilan'), 'tourCfg' => __('Ganti tema terang/gelap, warna utama, tata letak menu, dan kepadatan tabel. Tekan ? kapan saja untuk daftar pintasan keyboard.')];
      $ppRoutes = array_filter([
          'dashboard' => route('dashboard'),
          'leave' => \Illuminate\Support\Facades\Route::has('leave.mine.index') ? route('leave.mine.index') : null,
          'payslip' => \Illuminate\Support\Facades\Route::has('payroll.my.index') ? route('payroll.my.index') : null,
          'announcements' => route('announcements.index'),
          'calendar' => \Illuminate\Support\Facades\Route::has('team-calendar.index') ? route('team-calendar.index') : null,
          'directory' => \Illuminate\Support\Facades\Route::has('directory.index') ? route('directory.index') : null,
          'profile' => route('profile.edit'),
          'leaveCreate' => \Illuminate\Support\Facades\Route::has('leave.mine.create') ? route('leave.mine.create') : null,
          'kudos' => route('kudos.index'),
          'simulator' => \Illuminate\Support\Facades\Route::has('simulator.index') ? route('simulator.index') : null,
          'ticketCreate' => route('tickets.create'),
          'hrWorkspace' => auth()->user()?->can('employee-master.edit') ? route('hr.workspace') : null,
          'certs' => route('certifications.mine'),
          'help' => \Illuminate\Support\Facades\Route::has('help.index') ? route('help.index') : null,
      ]);
    @endphp
    <script>window.PP_I18N = {!! json_encode($ppI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
    <script>window.PP_CONTENT_URL = @json(route('search.content')); window.PP_FEEDBACK_URL = @json(route('feedback.store'));</script>
    @can('employee-master.view')<script>window.PP_SEARCH_URL = @json(route('search.employees')); window.PP_PEEK = @json(url('/karyawan/__H__/ringkas'));</script>@endcan
    <script>if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) { window.addEventListener('load', function () { navigator.serviceWorker.register(@json(asset('sw.js'))).catch(function () {}); }); }</script>
    <script>window.PP_ROUTES = {!! json_encode($ppRoutes, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
    @php $ppWn = config('whatsnew'); @endphp
    <script>window.PP_WN = {!! json_encode(['v' => $ppWn['version'] ?? '', 'items' => array_map(fn ($t) => __($t), $ppWn['items'] ?? [])], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
    <script src="{{ asset('js/propeople-more.js') }}?v={{ @filemtime(public_path('js/propeople-more.js')) }}" defer></script>
    <script>window.PP_RX_URL = @json(route('reactions.toggle'));</script>
    <script src="{{ asset('js/propeople-extras.js') }}?v={{ @filemtime(public_path('js/propeople-extras.js')) }}" defer></script>
    <script src="{{ asset('js/propeople-search.js') }}?v={{ @filemtime(public_path('js/propeople-search.js')) }}" defer></script>
    <script src="{{ asset('js/propeople-polish.js') }}?v={{ @filemtime(public_path('js/propeople-polish.js')) }}" defer></script>
    <script src="{{ asset('js/propeople-hnav.js') }}?v={{ @filemtime(public_path('js/propeople-hnav.js')) }}" defer></script>
    <script src="{{ asset('js/propeople-motion.js') }}?v={{ @filemtime(public_path('js/propeople-motion.js')) }}" defer></script>

    {{-- Indikator loading saat pindah halaman (bar atas + spinner pojok) --}}
    <script>
    (function () {
        var prog = document.getElementById('nprog'),
            bar  = prog.querySelector('.bar'),
            spin = document.getElementById('nav-spinner'),
            tick, spinT, safety, w = 0, running = false;

        function setW(v) { w = v; bar.style.width = v + '%'; }

        function start() {
            if (running) return;
            running = true;
            prog.classList.add('active');
            setW(18);
            tick = setInterval(function () {
                // merangkak cepat mendekati 96% (tidak pernah 100 sebelum halaman benar-benar ganti)
                setW(Math.min(96, w + (96 - w) * 0.10 + 1));
            }, 200);
            spinT  = setTimeout(function () { spin.classList.add('show'); }, 450);
            safety = setTimeout(done, 20000); // jaga-jaga kalau navigasi batal
        }
        // Dipanggil tepat sebelum halaman lama ditinggalkan → bar diisi penuh
        function finish() {
            if (!running) start();
            clearInterval(tick); clearTimeout(spinT); clearTimeout(safety);
            bar.style.transition = 'width .18s ease';
            setW(100);
        }
        function done() {
            if (!running) return;
            clearInterval(tick); clearTimeout(spinT); clearTimeout(safety);
            setW(100);
            spin.classList.remove('show');
            setTimeout(function () {
                prog.classList.remove('active');
                setTimeout(function () { bar.style.transition = ''; setW(0); running = false; }, 260);
            }, 300);
        }

        // Navigasi apa pun yang benar-benar meninggalkan halaman → isi bar sampai penuh
        window.addEventListener('beforeunload', finish);
        // Kembali via tombol Back (bfcache) — reset indikator
        window.addEventListener('pageshow', function (e) { if (e.persisted) done(); });

        // Klik link internal → mulai lebih awal supaya terasa responsif
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var a = e.target.closest('a');
            if (!a) return;
            var href = a.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || a.target === '_blank'
                || a.hasAttribute('download') || a.hasAttribute('data-toggle')
                || a.hasAttribute('data-confirm') || a.hasAttribute('data-form')
                || a.hasAttribute('data-no-progress')
                || /^(javascript:|mailto:|tel:)/i.test(href)) return;
            if (a.origin && a.origin !== location.origin) return;
            start();
        }, true);

        // Submit form (kecuali yang ditandai / buka tab baru)
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (f.hasAttribute('data-no-progress') || f.target === '_blank') return;
            start();
        }, true);
    })();
    </script>

    {{-- Custom SIPRO modals — di level body, di luar semua stacking context --}}
    @stack('modals')

    {{-- Confirm modal (reusable, diisi via JS) --}}
    <div class="sipro-overlay" id="sipro-confirm-overlay" role="dialog" aria-modal="true" aria-labelledby="sipro-confirm-title">
      <div class="sipro-backdrop" onclick="closeSiproModal('sipro-confirm-overlay')"></div>
      <div class="sipro-dialog" style="max-width:420px;">
        <div class="sipro-header">
          <h5 id="sipro-confirm-title" style="display:flex;align-items:center;gap:8px;">
            <span id="sipro-confirm-icon"></span>
            <span id="sipro-confirm-title-text">{{ __('Konfirmasi') }}</span>
          </h5>
          <button class="sipro-close" onclick="closeSiproModal('sipro-confirm-overlay')" aria-label="{{ __('Tutup') }}">{!! __('&times;') !!}</button>
        </div>
        <div class="sipro-body">
          <p id="sipro-confirm-message" style="margin:0;color:#374151;line-height:1.6;"></p>
        </div>
        <div class="sipro-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeSiproModal('sipro-confirm-overlay')">{{ __('Batal') }}</button>
          <button type="button" class="btn btn-sm" id="sipro-confirm-btn">{{ __('Konfirmasi') }}</button>
        </div>
      </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════
         SIPRO UI SYSTEM — Toast + Loading + Modal
    ════════════════════════════════════════════════════════════ --}}

    {{-- Loading overlay --}}
    <div id="sipro-loading" aria-hidden="true">
      <div class="sipro-loading-box">
        <div class="sipro-spinner">
          <div></div><div></div><div></div><div></div>
          <div></div><div></div><div></div><div></div>
        </div>
        <div class="sipro-loading-text">{{ __('Memproses...') }}</div>
      </div>
    </div>

    {{-- Toast container --}}
    <div id="sipro-toasts" aria-live="polite"></div>

    <style>
      /* ── Timeline ── */
      .sipro-timeline{padding-left:8px;}
      .sipro-tl-item{display:flex;gap:16px;padding-bottom:20px;position:relative;}
      .sipro-tl-item:not(:last-child)::before{content:'';position:absolute;left:7px;top:16px;bottom:0;width:2px;background:#e2e8f0;}
      .sipro-tl-dot{width:16px;height:16px;border-radius:50%;flex-shrink:0;margin-top:2px;border:2px solid #fff;box-shadow:0 0 0 2px currentColor;}
      .sipro-tl-success{background:#22c55e;color:#22c55e;}
      .sipro-tl-danger {background:#ef4444;color:#ef4444;}
      .sipro-tl-primary{background:#3b82f6;color:#3b82f6;}
      .sipro-tl-info   {background:#0ea5e9;color:#0ea5e9;}
      .sipro-tl-muted  {background:#94a3b8;color:#94a3b8;}
      .sipro-tl-body{flex:1;padding-top:0;}
      .sipro-tl-title{font-size:.875rem;font-weight:600;color:#1e293b;line-height:1.3;}
      .sipro-tl-meta{font-size:.775rem;color:#64748b;margin-top:2px;}
      .sipro-tl-note{font-size:.8rem;color:#475569;background:#f8fafc;border-left:3px solid #e2e8f0;padding:6px 10px;margin-top:6px;border-radius:0 4px 4px 0;font-style:italic;}

      /* ── Modal ── */
      .sipro-overlay{position:fixed;inset:0;z-index:9990;display:none;align-items:center;justify-content:center;}
      .sipro-overlay.is-open{display:flex;}
      .sipro-backdrop{position:absolute;inset:0;background:rgba(0,0,0,.45);}
      .sipro-dialog{position:relative;z-index:1;background:#fff;border-radius:8px;width:520px;max-width:calc(100vw - 32px);max-height:90vh;overflow-y:auto;box-shadow:0 12px 40px rgba(0,0,0,.18);}
      .sipro-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e9ecef;}
      .sipro-header h5{margin:0;font-size:1rem;font-weight:700;}
      .sipro-body{padding:20px;}
      .sipro-footer{padding:12px 20px;border-top:1px solid #e9ecef;display:flex;justify-content:flex-end;gap:8px;}
      .sipro-close{background:none;border:none;font-size:1.4rem;line-height:1;cursor:pointer;color:#6c757d;padding:0;}
      .sipro-close:hover{color:#000;}

      /* ── Client-side validation ── */
    .was-validated .form-control:invalid,.form-control.is-invalid{border-color:#ef4444!important;}
    .was-validated .form-control:valid{border-color:#22c55e!important;}
    .field-hint{font-size:.775rem;color:#64748b;margin-top:4px;}

    /* ── Loading overlay ── */
      #sipro-loading{
        position:fixed;inset:0;z-index:99999;
        background:rgba(255,255,255,.72);
        backdrop-filter:blur(3px);
        display:flex;align-items:center;justify-content:center;
        opacity:0;pointer-events:none;
        transition:opacity .2s;
      }
      #sipro-loading.is-active{opacity:1;pointer-events:all;}
      .sipro-loading-box{text-align:center;}
      .sipro-loading-text{font-size:.8rem;font-weight:600;color:#64748b;margin-top:14px;letter-spacing:.5px;text-transform:uppercase;}
      /* 8-dot spinner */
      .sipro-spinner{position:relative;width:44px;height:44px;margin:0 auto;}
      .sipro-spinner div{
        position:absolute;width:8px;height:8px;border-radius:50%;
        background:#1a3f6f;animation:sipro-spin 1.2s linear infinite;
      }
      .sipro-spinner div:nth-child(1){top:0;left:18px;animation-delay:0s;}
      .sipro-spinner div:nth-child(2){top:5px;left:33px;animation-delay:-.15s;}
      .sipro-spinner div:nth-child(3){top:18px;left:37px;animation-delay:-.3s;}
      .sipro-spinner div:nth-child(4){top:33px;left:33px;animation-delay:-.45s;}
      .sipro-spinner div:nth-child(5){top:37px;left:18px;animation-delay:-.6s;}
      .sipro-spinner div:nth-child(6){top:33px;left:4px;animation-delay:-.75s;}
      .sipro-spinner div:nth-child(7){top:18px;left:0;animation-delay:-.9s;}
      .sipro-spinner div:nth-child(8){top:5px;left:4px;animation-delay:-1.05s;}
      @keyframes sipro-spin{
        0%,80%,100%{opacity:.15;transform:scale(.75);}
        40%{opacity:1;transform:scale(1);}
      }

      /* ── Toast container ── */
      #sipro-toasts{
        position:fixed;top:20px;right:20px;z-index:99998;
        display:flex;flex-direction:column;gap:10px;
        width:320px;max-width:calc(100vw - 32px);
        pointer-events:none;
      }
      /* ── Single toast ── */
      .sipro-toast{
        background:#fff;
        border-radius:10px;
        box-shadow:0 8px 28px rgba(0,0,0,.14);
        padding:14px 16px;
        display:flex;align-items:flex-start;gap:12px;
        pointer-events:all;
        position:relative;overflow:hidden;
        transform:translateX(120%);opacity:0;
        transition:transform .3s cubic-bezier(.175,.885,.32,1.2),opacity .3s;
        border-left:4px solid transparent;
      }
      .sipro-toast.show{transform:translateX(0);opacity:1;}
      .sipro-toast.hide{transform:translateX(120%);opacity:0;transition:transform .25s ease-in,opacity .25s;}
      .sipro-toast-icon{width:20px;height:20px;flex-shrink:0;margin-top:1px;}
      .sipro-toast-body{flex:1;min-width:0;}
      .sipro-toast-title{font-size:.8rem;font-weight:700;margin-bottom:2px;text-transform:uppercase;letter-spacing:.4px;}
      .sipro-toast-msg{font-size:.875rem;color:#374151;line-height:1.45;word-break:break-word;}
      .sipro-toast-close{background:none;border:none;cursor:pointer;color:#9ca3af;font-size:1rem;line-height:1;padding:0;flex-shrink:0;margin-top:1px;}
      .sipro-toast-close:hover{color:#374151;}
      /* progress bar */
      .sipro-toast-bar{
        position:absolute;bottom:0;left:0;height:3px;width:100%;
        transform-origin:left;animation:sipro-bar var(--dur,4s) linear forwards;
      }
      @keyframes sipro-bar{from{transform:scaleX(1);}to{transform:scaleX(0);}}
      /* types */
      .sipro-toast.t-success{border-color:#22c55e;}
      .sipro-toast.t-success .sipro-toast-title{color:#16a34a;}
      .sipro-toast.t-success .sipro-toast-bar{background:#22c55e;}
      .sipro-toast.t-error{border-color:#ef4444;}
      .sipro-toast.t-error .sipro-toast-title{color:#dc2626;}
      .sipro-toast.t-error .sipro-toast-bar{background:#ef4444;}
      .sipro-toast.t-warning{border-color:#f59e0b;}
      .sipro-toast.t-warning .sipro-toast-title{color:#d97706;}
      .sipro-toast.t-warning .sipro-toast-bar{background:#f59e0b;}
      .sipro-toast.t-info{border-color:#3b82f6;}
      .sipro-toast.t-info .sipro-toast-title{color:#2563eb;}
      .sipro-toast.t-info .sipro-toast-bar{background:#3b82f6;}
    </style>

    <script>
    /* ── Modal ── */
    function openSiproModal(id){document.getElementById(id).classList.add('is-open');}
    function closeSiproModal(id){document.getElementById(id).classList.remove('is-open');}
    document.addEventListener('keydown',function(e){
      if(e.key==='Escape'){
        document.querySelectorAll('.sipro-overlay.is-open').forEach(function(m){m.classList.remove('is-open');});
      }
    });

    /* ── Confirm dialog ──
       Pakai: <button data-confirm="Pesan?" data-form="form-id" data-confirm-type="danger" data-confirm-title="Judul">
       atau JS: siproConfirm({ message, formId, type, title })
    ── */
    var _confirmCallback = null;
    function siproConfirm(opts){
      var type    = opts.type    || 'danger';
      var title   = opts.title   || (type === 'danger' ? @json(__('Hapus Data')) : @json(__('Konfirmasi')));
      var message = opts.message || @json(__('Apakah Anda yakin?'));
      var icons   = {
        danger:  '<svg style="width:18px;height:18px;fill:#ef4444" viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>',
        warning: '<svg style="width:18px;height:18px;fill:#f59e0b" viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>',
        primary: '<svg style="width:18px;height:18px;fill:#3b82f6" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>',
      };
      var btnColors = { danger:'btn-danger', warning:'btn-warning', primary:'btn-primary' };
      var btnLabels = { danger:@json(__('Ya, Hapus')), warning:@json(__('Ya, Lanjutkan')), primary:@json(__('Ya, Kirim')) };

      document.getElementById('sipro-confirm-icon').innerHTML        = icons[type]  || icons.primary;
      document.getElementById('sipro-confirm-title-text').textContent = title;
      document.getElementById('sipro-confirm-message').textContent    = message;

      var btn = document.getElementById('sipro-confirm-btn');
      btn.className = 'btn btn-sm ' + (btnColors[type] || 'btn-primary');
      btn.textContent = opts.confirmText || btnLabels[type] || @json(__('Konfirmasi'));

      _confirmCallback = opts.onConfirm || null;
      openSiproModal('sipro-confirm-overlay');
    }

    document.getElementById('sipro-confirm-btn').addEventListener('click', function(){
      closeSiproModal('sipro-confirm-overlay');
      if(_confirmCallback){ _confirmCallback(); _confirmCallback = null; }
    });

    /* Global listener: tombol dengan data-confirm akan otomatis pakai confirm modal */
    document.addEventListener('click', function(e){
      var btn = e.target.closest('[data-confirm]');
      if(!btn) return;
      e.preventDefault();
      var formId = btn.getAttribute('data-form');
      siproConfirm({
        message:     btn.getAttribute('data-confirm'),
        title:       btn.getAttribute('data-confirm-title') || undefined,
        type:        btn.getAttribute('data-confirm-type')  || 'danger',
        confirmText: btn.getAttribute('data-confirm-ok')    || undefined,
        onConfirm:   function(){
          if(formId) document.getElementById(formId).submit();
        }
      });
    });

    /* ── Client-side validation bootstrap integration ── */
    (function(){
      document.addEventListener('submit', function(e){
        var form = e.target;
        if(form.hasAttribute('data-no-validate')) return;
        if(!form.checkValidity()){
          e.preventDefault();
          e.stopPropagation();
          siproLoading.hide();
          form.querySelectorAll(':invalid').forEach(function(el){
            el.classList.add('is-invalid');
            el.addEventListener('input', function(){ el.classList.remove('is-invalid'); }, {once:true});
          });
          var first = form.querySelector(':invalid');
          if(first) first.focus();
        }
        form.classList.add('was-validated');
      }, true);
    })();

    /* ── Loading ── */
    var siproLoading = {
      el: null,
      init: function(){ this.el = document.getElementById('sipro-loading'); },
      show: function(msg){
        if(!this.el) this.init();
        var t = this.el.querySelector('.sipro-loading-text');
        if(t) t.textContent = msg || 'Memproses...';
        this.el.classList.add('is-active');
      },
      hide: function(){
        if(!this.el) this.init();
        this.el.classList.remove('is-active');
      }
    };
    siproLoading.init();

    /* Auto-trigger loading on all form submits (skip GET forms & forms with data-no-loading) */
    document.addEventListener('submit', function(e){
      var form = e.target;
      if(form.method && form.method.toLowerCase() === 'get') return;
      if(form.hasAttribute('data-no-loading')) return;
      var msg = form.getAttribute('data-loading-msg') || 'Menyimpan...';
      siproLoading.show(msg);
    });

    /* ── Toast ── */
    var siproToast = (function(){
      var ICONS = {
        success: '<svg viewBox="0 0 24 24" fill="#22c55e"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>',
        error:   '<svg viewBox="0 0 24 24" fill="#ef4444"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>',
        warning: '<svg viewBox="0 0 24 24" fill="#f59e0b"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>',
        info:    '<svg viewBox="0 0 24 24" fill="#3b82f6"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>',
      };
      var TITLES = { success:'Berhasil', error:'Gagal', warning:'Perhatian', info:'Info' };
      var container;

      function show(msg, type, dur){
        if(!container) container = document.getElementById('sipro-toasts');
        type = type || 'info';
        dur  = (dur || 4) * 1000;

        var el = document.createElement('div');
        el.className = 'sipro-toast t-' + type;
        el.style.setProperty('--dur', (dur/1000) + 's');
        el.innerHTML =
          '<span class="sipro-toast-icon">' + (ICONS[type]||ICONS.info) + '</span>' +
          '<div class="sipro-toast-body">' +
            '<div class="sipro-toast-title">' + TITLES[type] + '</div>' +
            '<div class="sipro-toast-msg">' + msg + '</div>' +
          '</div>' +
          '<button class="sipro-toast-close" aria-label="Tutup">&times;</button>' +
          '<div class="sipro-toast-bar"></div>';

        container.appendChild(el);
        requestAnimationFrame(function(){ requestAnimationFrame(function(){ el.classList.add('show'); }); });

        var timer = setTimeout(function(){ dismiss(el); }, dur);

        el.querySelector('.sipro-toast-close').addEventListener('click', function(){
          clearTimeout(timer);
          dismiss(el);
        });
      }

      function dismiss(el){
        el.classList.add('hide');
        el.addEventListener('transitionend', function(){ el.remove(); }, {once:true});
      }

      return show;
    })();
    </script>

    {{-- Format Rupiah otomatis saat diketik: input manapun ber-atribut data-rupiah
         menampilkan pemisah ribuan ("1.000.000") sambil diketik, dan dikembalikan ke
         angka polos tepat sebelum form di-submit (server tetap terima integer biasa). --}}
    <script>
    (function () {
      function formatRupiah(raw) {
        var digits = String(raw || '').replace(/[^\d]/g, '');
        if (!digits) return '';
        digits = digits.replace(/^0+(?=\d)/, '');
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      }

      function initField(el) {
        if (el.dataset.rupiahInit) return;
        el.dataset.rupiahInit = '1';
        el.type = 'text';
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');
        if (el.value) el.value = formatRupiah(el.value);

        el.addEventListener('input', function () {
          var cursorFromEnd = el.value.length - (el.selectionStart || el.value.length);
          el.value = formatRupiah(el.value);
          var pos = Math.max(0, el.value.length - cursorFromEnd);
          try { el.setSelectionRange(pos, pos); } catch (e) {}
        });

        // el.form (bukan closest) supaya field yang ditautkan lewat atribut
        // form="..." (mis. tabel edit Jabatan) tetap ikut dibersihkan titiknya.
        var form = el.form || el.closest('form');
        if (form && !form.dataset.rupiahSubmitBound) {
          form.dataset.rupiahSubmitBound = '1';
          form.addEventListener('submit', function () {
            document.querySelectorAll('input[data-rupiah]').forEach(function (f) {
              if (f.form === form) f.value = f.value.replace(/\./g, '');
            });
          });
        }
      }

      function initAll(root) {
        (root || document).querySelectorAll('input[data-rupiah]').forEach(initField);
      }

      document.addEventListener('DOMContentLoaded', function () { initAll(document); });
      window.initRupiahFields = initAll; // dipanggil ulang kalau ada baris ditambah lewat JS
    })();
    </script>

    {{-- Flash session → toast (fired after DOM + scripts ready) --}}
    @if(session('status'))
    <script>document.addEventListener('DOMContentLoaded',function(){siproToast(@json(session('status')),'success');});</script>
    @endif
    @if(session('success'))
    <script>document.addEventListener('DOMContentLoaded',function(){siproToast(@json(session('success')),'success');});</script>
    @endif
    @if(session('error'))
    <script>document.addEventListener('DOMContentLoaded',function(){siproToast(@json(session('error')),'error');});</script>
    @endif
    @if(session('warning'))
    <script>document.addEventListener('DOMContentLoaded',function(){siproToast(@json(session('warning')),'warning');});</script>
    @endif
    @if(session('info'))
    <script>document.addEventListener('DOMContentLoaded',function(){siproToast(@json(session('info')),'info');});</script>
    @endif

  </body>
</html>
