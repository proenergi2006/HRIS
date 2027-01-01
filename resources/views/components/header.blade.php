@php
use App\Models\Appraisal\Appraisal;
use App\Models\Reimbursement\ReimbursementRequest;
use App\Models\WhistleblowerReport;

$currentLocale = app()->getLocale();
$authUser = auth()->user();

$notifItems   = collect();
$viewAllUrl   = route('dashboard');

try {
if ($authUser) {

    // ── ADMIN ─────────────────────────────────────────────────────────────────
    if ($authUser->hasRole('admin')) {

        // 1. Reimbursement pending (paling urgent — admin harus approve)
        $reimbPending = ReimbursementRequest::where('status', 'submitted')
            ->whereHas('user')
            ->with('user')
            ->latest('updated_at')
            ->take(3)
            ->get()
            ->map(fn($r) => [
                'icon'  => 'gd-wallet',
                'color' => 'text-danger',
                'title' => __('notifications.reimb_pending'),
                'body'  => __('notifications.reimb_pending_body', [
                    'name'   => $r->user?->name ?? '-',
                    'number' => $r->request_number,
                ]),
                'url'  => route('reimbursement.admin.show', $r),
                'time' => $r->updated_at->diffForHumans(),
            ]);

        // 2. Whistleblower baru (admin harus tindaklanjuti)
        $wbNew = WhistleblowerReport::where('status', 'new')
            ->latest('updated_at')
            ->take(2)
            ->get()
            ->map(fn($w) => [
                'icon'  => 'gd-alert',
                'color' => 'text-danger',
                'title' => __('notifications.whistleblower_new'),
                'body'  => __('notifications.whistleblower_new_body', [
                    'ticket' => $w->ticket_number,
                ]),
                'url'  => route('whistleblower.admin.show', $w),
                'time' => $w->updated_at->diffForHumans(),
            ]);

        // 3. Kontrak karyawan akan berakhir dalam 2 bulan
        $contractNotif = \App\Models\Employee::where('employment_status', 'contract')
            ->where('is_active', true)
            ->whereNotNull('contract_end_date')
            ->where('contract_end_date', '<=', now()->addMonths(2)->toDateString())
            ->orderBy('contract_end_date')
            ->take(5)
            ->get()
            ->map(fn($e) => [
                'icon'  => 'gd-calendar',
                'color' => now()->diffInDays($e->contract_end_date) <= 0 ? 'text-danger' : (now()->diffInDays($e->contract_end_date) <= 14 ? 'text-danger' : 'text-warning'),
                'title' => now()->diffInDays($e->contract_end_date) <= 0 ? 'Kontrak Sudah Berakhir' : 'Kontrak Akan Berakhir',
                'body'  => $e->name . ' — ' . ($e->position?->name ?? '-') . ' · ' . $e->contract_end_date->format('d/m/Y'),
                'url'   => route('appraisal.employees.edit', $e),
                'time'  => now()->diffInDays($e->contract_end_date) <= 0
                    ? 'Berakhir ' . $e->contract_end_date->diffForHumans()
                    : 'Berakhir ' . $e->contract_end_date->diffForHumans(),
            ]);

        // 4. Penilaian masih dalam proses (monitoring admin)
        $appraisalPending = Appraisal::where('status', 'pending')
            ->whereHas('employee')
            ->whereHas('period')
            ->with(['employee', 'period'])
            ->latest('updated_at')
            ->take(3)
            ->get()
            ->map(fn($a) => [
                'icon'  => 'gd-time',
                'color' => 'text-warning',
                'title' => __('notifications.appraisal_pending_admin'),
                'body'  => __('notifications.appraisal_pending_admin_body', [
                    'name'   => $a->employee?->name ?? '-',
                    'period' => $a->period?->name ?? '-',
                ]),
                'url'  => route('appraisal.appraisals.show', $a),
                'time' => $a->updated_at->diffForHumans(),
            ]);

        // collect() dulu (base Support Collection) sebelum merge — kalau operand
        // pertama kebetulan kosong, Eloquent\Collection::merge() tetap terpakai
        // (tidak turun ke base Collection) dan meledak begitu operand lain berisi
        // array biasa (bukan Model) karena manggil ->getKey() di array.
        $notifItems = collect()->merge($contractNotif)->merge($reimbPending)->merge($wbNew)->merge($appraisalPending)->take(8);
        $viewAllUrl = route('reimbursement.admin.index', ['status' => 'submitted']);

    // ── HR MANAGER ────────────────────────────────────────────────────────────
    } elseif ($authUser->hasRole('hr_manager')) {

        $contractNotifHr = \App\Models\Employee::where('employment_status', 'contract')
            ->where('is_active', true)
            ->whereNotNull('contract_end_date')
            ->where('contract_end_date', '<=', now()->addMonths(2)->toDateString())
            ->orderBy('contract_end_date')
            ->take(5)
            ->get()
            ->map(fn($e) => [
                'icon'  => 'gd-calendar',
                'color' => now()->diffInDays($e->contract_end_date, false) <= 0 ? 'text-danger' : (now()->diffInDays($e->contract_end_date) <= 14 ? 'text-danger' : 'text-warning'),
                'title' => now()->diffInDays($e->contract_end_date, false) <= 0 ? 'Kontrak Sudah Berakhir' : 'Kontrak Akan Berakhir',
                'body'  => $e->name . ' — ' . ($e->position?->name ?? '-') . ' · ' . $e->contract_end_date->format('d/m/Y'),
                'url'   => route('appraisal.employees.edit', $e),
                'time'  => 'Berakhir ' . $e->contract_end_date->diffForHumans(),
            ]);

        $wbNewHr = \App\Models\WhistleblowerReport::where('status', 'new')
            ->latest('updated_at')->take(3)->get()
            ->map(fn($w) => [
                'icon'  => 'gd-alert',
                'color' => 'text-danger',
                'title' => 'Laporan Pengaduan Baru',
                'body'  => 'Tiket ' . $w->ticket_number . ' — ' . $w->category,
                'url'   => route('whistleblower.admin.show', $w),
                'time'  => $w->created_at->diffForHumans(),
            ]);

        $engine = app(\App\Services\ApprovalEngine::class);
        $appraisalPendingHr = $engine->pendingStepsFor($authUser)
            ->whereHas('request', fn($q) => $q->where('transaction_type', 'appraisal'))
            ->with('request.approvable.employee', 'request.approvable.period')
            ->latest('updated_at')
            ->take(6)
            ->get()
            ->filter(fn($s) => $engine->canActOn($s, $authUser))
            ->map(fn($s) => $s->request->approvable)
            ->filter()
            ->map(fn($a) => [
                'icon'  => 'gd-time',
                'color' => 'text-warning',
                'title' => __('notifications.pending_approval'),
                'body'  => __('notifications.pending_approval_body', [
                    'name'   => $a->employee?->name ?? '-',
                    'period' => $a->period?->name ?? '-',
                ]),
                'url'  => route('appraisal.appraisals.show', $a),
                'time' => $a->updated_at->diffForHumans(),
            ]);

        // collect() dulu — lihat komentar di blok ADMIN soal jebakan Eloquent\Collection::merge().
        $notifItems = collect()->merge($contractNotifHr)->merge($wbNewHr)->merge($appraisalPendingHr)->take(8);
        $viewAllUrl = route('dashboard');

    // ── USER II ────────────────────────────────────────────────────────────────
    } elseif ($authUser->hasRole('user_ii')) {

        $engine = app(\App\Services\ApprovalEngine::class);
        $notifItems = $engine->pendingStepsFor($authUser)
            ->whereHas('request', fn($q) => $q->where('transaction_type', 'appraisal'))
            ->with('request.approvable.employee', 'request.approvable.period')
            ->latest('updated_at')
            ->take(6)
            ->get()
            ->filter(fn($s) => $engine->canActOn($s, $authUser))
            ->map(fn($s) => $s->request->approvable)
            ->filter()
            ->map(fn($a) => [
                'icon'  => 'gd-time',
                'color' => 'text-warning',
                'title' => __('notifications.pending_approval'),
                'body'  => __('notifications.pending_approval_body', [
                    'name'   => $a->employee?->name ?? '-',
                    'period' => $a->period?->name ?? '-',
                ]),
                'url'  => route('appraisal.appraisals.show', $a),
                'time' => $a->updated_at->diffForHumans(),
            ]);
        $viewAllUrl = route('appraisal.appraisals.index');

    // ── CFO / CEO ──────────────────────────────────────────────────────────────
    } elseif ($authUser->hasAnyRole(['cfo', 'ceo'])) {

        $engine = app(\App\Services\ApprovalEngine::class);
        $notifItems = $engine->pendingStepsFor($authUser)
            ->whereHas('request', fn($q) => $q->where('transaction_type', 'appraisal'))
            ->with('request.approvable.employee', 'request.approvable.period')
            ->latest('updated_at')
            ->take(6)
            ->get()
            ->filter(fn($s) => $engine->canActOn($s, $authUser))
            ->map(fn($s) => $s->request->approvable)
            ->filter()
            ->map(fn($a) => [
                'icon'  => 'gd-arrow-circle-right',
                'color' => 'text-info',
                'title' => __('notifications.pending_final'),
                'body'  => __('notifications.pending_final_body', [
                    'name'   => $a->employee?->name ?? '-',
                    'period' => $a->period?->name ?? '-',
                ]),
                'url'  => route('appraisal.appraisals.show', $a),
                'time' => $a->updated_at->diffForHumans(),
            ]);
        $viewAllUrl = route('appraisal.appraisals.index');

    // ── EVALUATOR ──────────────────────────────────────────────────────────────
    } elseif ($authUser->hasRole('evaluator')) {

        $notifItems = Appraisal::where('status', 'rejected')
            ->where('evaluator_id', $authUser->id)
            ->whereHas('employee')
            ->whereHas('period')
            ->with(['employee', 'period'])
            ->latest('updated_at')
            ->take(6)
            ->get()
            ->map(fn($a) => [
                'icon'  => 'gd-alert',
                'color' => 'text-danger',
                'title' => __('notifications.appraisal_rejected'),
                'body'  => __('notifications.appraisal_rejected_body', [
                    'name'   => $a->employee?->name ?? '-',
                    'period' => $a->period?->name ?? '-',
                ]),
                'url'  => route('appraisal.appraisals.show', $a),
                'time' => $a->updated_at->diffForHumans(),
            ]);
        $viewAllUrl = route('appraisal.appraisals.index');

    // ── KARYAWAN / USER BIASA ──────────────────────────────────────────────────
    } else {

        // Status reimbursement yang baru diproses (30 hari terakhir)
        $notifItems = ReimbursementRequest::where('user_id', $authUser->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', now()->subDays(30))
            ->latest('updated_at')
            ->take(6)
            ->get()
            ->map(fn($r) => [
                'icon'  => $r->status === 'approved' ? 'gd-check' : 'gd-close',
                'color' => $r->status === 'approved' ? 'text-success' : 'text-danger',
                'title' => $r->status === 'approved'
                    ? __('notifications.reimb_approved')
                    : __('notifications.reimb_rejected'),
                'body'  => $r->status === 'approved'
                    ? __('notifications.reimb_approved_body', ['number' => $r->request_number])
                    : __('notifications.reimb_rejected_body', ['number' => $r->request_number]),
                'url'  => route('reimbursement.show', $r),
                'time' => $r->updated_at->diffForHumans(),
            ]);
        $viewAllUrl = route('reimbursement.index');
    }

    // Notifikasi tersimpan (bel in-app) — dari command pengingat (kontrak/dokumen)
    // + Approval Engine (step pending/overdue/hasil) + Kudos, TIDAK gantikan item
    // "actionable" di atas, cuma ditambahkan di depan supaya kelihatan yang baru.
    $persistedNotifs = $authUser->unreadNotifications->take(5)->map(fn ($n) => [
        'icon'  => $n->data['icon'] ?? 'gd-bell',
        'color' => 'text-primary',
        'title' => $n->data['title'] ?? 'Notifikasi',
        'body'  => $n->data['message'] ?? '',
        'url'   => route('notifications.read', $n->id),
        'time'  => $n->created_at->diffForHumans(),
    ]);
    $personalNotifs = app(\App\Services\PersonalNotifications::class)->for($authUser);
    $notifItems = collect()->merge($persistedNotifs)->merge($personalNotifs)->merge($notifItems)->take(8);
    $persistedUnreadCount = $authUser->unreadNotifications()->count();
} // end if ($authUser)
} catch (\Throwable $e) {
    // Jika loading notifikasi gagal (data truncated, relasi rusak, dll),
    // halaman tetap tampil normal tanpa notifikasi.
    $notifItems = collect();
    $viewAllUrl = route('dashboard');
    $persistedUnreadCount = 0;
}
$notifCount = $notifItems->count();
@endphp

<!-- Header -->
<header class="header bg-body">
  <nav class="navbar flex-nowrap p-0">
    <div class="navbar-brand-wrapper d-flex align-items-center col-auto">
      <!-- Brand Mobile — logo-pe.png (lockup ikon+wordmark), lebar menyesuaikan
           proporsional (BUKAN kotak 38x38 dipaksa) supaya tidak gepeng. -->
      <a class="navbar-brand navbar-brand-mobile" href="{{ route('dashboard') }}" style="text-decoration:none;">
        <img src="{{ asset('img/logo-pe.png') }}" alt="{{ __('ProPeople') }}" style="height:30px;width:auto;object-fit:contain;">
      </a>

      <!-- Brand Desktop — logo-pe.png sudah memuat wordmark "ProPeople" di dalam
           gambar, jadi TIDAK perlu span teks terpisah lagi (beda dari versi lama
           yang pakai ikon persegi + teks manual).
           JANGAN taruh d-flex (atau display apa pun) langsung di .navbar-brand-desktop:
           class itu andalan tema buat sembunyi di mobile (display:none < 992px),
           dan Bootstrap .d-flex punya !important yang menang lawan itu, bikin
           logo mobile+desktop dobel tampil bareng di layar kecil. Flex-nya taruh
           di <span> pembungkus di dalam, bukan di elemen yang di-toggle. -->
      <a class="navbar-brand navbar-brand-desktop" href="{{ route('dashboard') }}" style="text-decoration:none;">
        <span class="side-nav-hide-on-closed" style="display:flex;align-items:center;line-height:1;">
          <img src="{{ asset('img/logo-pe.png') }}" alt="{{ __('ProPeople') }}" style="height:36px;width:auto;object-fit:contain;">
        </span>
      </a>
    </div>

    <div class="header-content col px-md-3">
      <div class="d-flex align-items-center">
        <!-- Side Nav Toggle -->
        <a class="js-side-nav header-invoker d-flex mr-md-2" href="#"
           data-close-invoker="#sidebarClose"
           data-target="#sidebar"
           data-target-wrapper="body">
          <i class="gd-align-left"></i>
        </a>

        <div class="d-flex align-items-center ml-auto" style="gap:4px;">

          {{-- ── Jam & tanggal WIB (jalan per detik, zona waktu dipaksa Asia/Jakarta) ── --}}
          <div class="d-flex align-items-center px-2 text-nowrap" style="font-size:0.8rem;line-height:1.2;color:var(--pp-navy);" title="{{ __('Waktu Indonesia Barat') }}">
            <i class="gd-time mr-2 d-none d-md-inline" style="font-size:0.95rem;color:var(--pp-navy);"></i>
            <div class="text-right" style="color:var(--pp-navy);">
              <div id="wibDate" class="d-none d-md-block" style="font-size:0.72rem;color:var(--pp-navy);">{!! __('&nbsp;') !!}</div>
              <div class="font-weight-bold"><span id="wibTime">--:--:--</span> {{ __('WIB') }}</div>
            </div>
          </div>
          <script>
            (function () {
              var d = document.getElementById('wibDate'), t = document.getElementById('wibTime');
              if (!d || !t) return;
              var tz = 'Asia/Jakarta';
              var fd = new Intl.DateTimeFormat(@json(app()->getLocale() === 'en' ? 'en-GB' : 'id-ID'), { timeZone: tz, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
              var ft = new Intl.DateTimeFormat('id-ID', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
              function tick() {
                var n = new Date();
                d.textContent = fd.format(n);
                t.textContent = ft.format(n).replace(/\./g, ':');
              }
              tick();
              setInterval(tick, 1000);
            })();
          </script>

          {{-- ── Pencarian cepat (Ctrl+K) ── --}}
          @php
            $ppCur = request()->getRequestUri();
            $ppPinnable = request()->isMethod('GET') && ! request()->routeIs('dashboard', 'login', 'logout');
            $ppPinned = $ppPinnable && Auth::check() && \App\Models\UserShortcut::where('user_id', Auth::id())->where('url', $ppCur)->exists();
          @endphp
          @if($ppPinnable)
          <button type="button" class="pp-pinbtn {{ $ppPinned ? 'is-on' : '' }}" data-pp-pin data-url="{{ $ppCur }}" data-title="{{ trim($__env->yieldContent('title')) ?: config('app.name') }}"
                  title="{{ __('Sematkan halaman ini ke dashboard') }}" aria-pressed="{{ $ppPinned ? 'true' : 'false' }}" aria-label="{{ __('Sematkan halaman ini ke dashboard') }}">
            <svg viewBox="0 0 24 24" width="17" height="17" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.9z"/></svg>
          </button>
          @endif
          <button type="button" class="pp-searchbtn d-none d-md-inline-flex" data-pp-search aria-label="{{ __('Pencarian cepat') }}">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <span>{{ __('Cari…') }}</span><kbd>Ctrl K</kbd>
          </button>

          {{-- ── Language Switcher ── --}}
          <div class="dropdown">
            <a class="header-invoker d-flex align-items-center px-2" href="#"
               aria-haspopup="true" aria-expanded="false"
               data-unfold-event="click"
               data-unfold-target="#langMenu"
               data-unfold-type="css-animation"
               data-unfold-duration="200"
               data-unfold-animation-in="fadeIn"
               data-unfold-animation-out="fadeOut"
               title="{{ __('common.language') }}"
               style="font-size:0.75rem;font-weight:700;letter-spacing:1px;color:inherit;">
              {{ strtoupper($currentLocale) }}
              <i class="gd-angle-down ml-1" style="font-size:0.65rem;"></i>
            </a>
            <ul id="langMenu"
                class="unfold unfold-light unfold-top unfold-centered position-absolute pt-1 pb-1 mt-4 unfold-css-animation unfold-hidden fadeOut"
                style="min-width:100px;animation-duration:200ms;">
              <li class="unfold-item {{ $currentLocale === 'id' ? 'active' : '' }}">
                <a class="unfold-link d-flex align-items-center" href="{{ route('locale.switch', 'id') }}">
                  <span style="font-size:1rem;margin-right:6px;">🇮🇩</span> {{ __('Indonesia') }}
                  @if($currentLocale === 'id') <i class="gd-check ml-auto text-success" style="font-size:0.7rem;"></i> @endif
                </a>
              </li>
              <li class="unfold-item {{ $currentLocale === 'en' ? 'active' : '' }}">
                <a class="unfold-link d-flex align-items-center" href="{{ route('locale.switch', 'en') }}">
                  <span style="font-size:1rem;margin-right:6px;">🇬🇧</span> {{ __('English') }}
                  @if($currentLocale === 'en') <i class="gd-check ml-auto text-success" style="font-size:0.7rem;"></i> @endif
                </a>
              </li>
            </ul>
          </div>

          {{-- ── Notification Bell ── --}}
          <div class="dropdown">
            <a id="notificationsInvoker" class="header-invoker position-relative" href="#"
               aria-controls="notifications" aria-haspopup="true" aria-expanded="false"
               data-unfold-event="click"
               data-unfold-target="#notifications"
               data-unfold-type="css-animation"
               data-unfold-duration="300"
               data-unfold-animation-in="fadeIn"
               data-unfold-animation-out="fadeOut">
              <i class="gd-bell"></i>
              @if($notifCount > 0)
                <span style="
                  position:absolute;top:2px;right:2px;
                  background:#ef5b5b;color:#fff;
                  border-radius:50%;width:16px;height:16px;
                  font-size:0.6rem;font-weight:700;
                  display:flex;align-items:center;justify-content:center;
                  line-height:1;">{{ $notifCount > 9 ? '9+' : $notifCount }}</span>
              @endif
            </a>

            <div id="notifications"
                 class="dropdown-menu dropdown-menu-right py-0 mt-4 unfold-css-animation unfold-hidden"
                 aria-labelledby="notificationsInvoker"
                 style="animation-duration:300ms;width:340px;max-width:90vw;">
              <div class="card shadow-sm">
                <div class="card-header d-flex align-items-center border-bottom py-3">
                  <h6 class="mb-0 font-weight-bold">{{ __('notifications.title') }}</h6>
                  @if($notifCount > 0)
                    <span class="badge badge-danger badge-pill ml-2">{{ $notifCount }}</span>
                  @endif
                </div>

                <div class="card-body p-0" style="max-height:320px;overflow-y:auto;">
                  @if($notifItems->isEmpty())
                    <div class="text-center text-muted py-4" style="font-size:0.85rem;">
                      <i class="gd-bell d-block mb-2" style="font-size:1.5rem;opacity:.3;"></i>
                      {{ __('notifications.no_notifications') }}
                    </div>
                  @else
                    <div class="list-group list-group-flush">
                      @foreach($notifItems as $notif)
                        <a href="{{ $notif['url'] }}"
                           class="list-group-item list-group-item-action py-3 px-3"
                           style="border-left:3px solid transparent;"
                           onmouseover="this.style.borderLeftColor='#265df1'"
                           onmouseout="this.style.borderLeftColor='transparent'">
                          <div class="d-flex align-items-start">
                            <div class="mr-3 mt-1">
                              <i class="{{ $notif['icon'] }} {{ $notif['color'] }}" style="font-size:1.1rem;"></i>
                            </div>
                            <div class="flex-grow-1" style="min-width:0;">
                              <div class="font-weight-bold" style="font-size:0.82rem;">{{ $notif['title'] }}</div>
                              <div class="text-muted" style="font-size:0.78rem;line-height:1.4;white-space:normal;">
                                {{ $notif['body'] }}
                              </div>
                              <div class="text-muted mt-1" style="font-size:0.72rem;">
                                <i class="gd-time mr-1"></i>{{ $notif['time'] }}
                              </div>
                            </div>
                          </div>
                        </a>
                      @endforeach
                    </div>
                  @endif
                </div>

                <div class="card-footer py-2 d-flex justify-content-between align-items-center" style="font-size:0.78rem;">
                  <a href="{{ $viewAllUrl }}" class="text-primary font-weight-bold">
                    {{ __('notifications.view_all') }} &rarr;
                  </a>
                  <span>
                    <a href="{{ route('notifications.index') }}" class="text-muted mr-2">{{ __('Riwayat') }}</a>
                    @if(($persistedUnreadCount ?? 0) > 0)
                      <form method="POST" action="{{ route('notifications.read-all') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 text-muted" style="font-size:0.78rem;vertical-align:baseline;">{{ __('Tandai dibaca') }}</button>
                      </form>
                    @endif
                  </span>
                </div>
              </div>
            </div>
          </div>

          {{-- ── User Avatar ── --}}
          <div class="dropdown mx-2">
            <a id="profileMenuInvoker" class="header-complex-invoker" href="#"
               aria-controls="profileMenu" aria-haspopup="true" aria-expanded="false"
               data-unfold-event="click"
               data-unfold-target="#profileMenu"
               data-unfold-type="css-animation"
               data-unfold-duration="300"
               data-unfold-animation-in="fadeIn"
               data-unfold-animation-out="fadeOut">
              @php $hdrAvatar = Auth::user()->employee?->avatarUrl(); @endphp
              <span class="mr-md-2 avatar-placeholder pp-hdr-av">@if($hdrAvatar)<img src="{{ $hdrAvatar }}" alt="" onerror="this.remove()">@endif<span>{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span></span>
              <span class="d-none d-md-block">{{ Auth::user()->name }}</span>
              <i class="gd-angle-down d-none d-md-block ml-2"></i>
            </a>

            <ul id="profileMenu"
                class="unfold unfold-user unfold-light unfold-top unfold-centered position-absolute pt-2 pb-1 mt-4 unfold-css-animation unfold-hidden fadeOut"
                aria-labelledby="profileMenuInvoker"
                style="animation-duration:300ms;">
              <li class="unfold-item">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="{{ route('profile.edit') }}">
                  <span class="unfold-item-icon mr-3"><i class="gd-user"></i></span>
                  {{ __('common.profile') }}
                </a>
              </li>
              <li class="unfold-item">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="{{ route('account.security') }}">
                  <span class="unfold-item-icon mr-3"><i class="gd-lock"></i></span>
                  {{ __('Keamanan akun') }}
                </a>
              </li>
              <li class="unfold-item">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="#" data-pp-tour>
                  <span class="unfold-item-icon mr-3"><i class="gd-light-bulb"></i></span>
                  {{ __('Tur singkat') }}
                </a>
              </li>
              @if(auth()->user()->employee)
              <li class="unfold-item">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="{{ route('year-review.show') }}">
                  <span class="unfold-item-icon mr-3"><i class="gd-bar-chart"></i></span>
                  {{ __('Ringkasan tahunan') }}
                </a>
              </li>
              @endif
              <li class="unfold-item">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="#" data-pp-wn>
                  <span class="unfold-item-icon mr-3"><i class="gd-gift"></i></span>
                  {{ __('Apa yang baru') }}
                </a>
              </li>
              <li class="unfold-item unfold-item-has-divider">
                <a class="unfold-link d-flex align-items-center text-nowrap" href="{{ route('logout') }}"
                   onclick="event.preventDefault();ppLogout(document.getElementById('logout-form'));">
                  <span class="unfold-item-icon mr-3"><i class="gd-power-off"></i></span>
                  {{ __('common.logout') }}
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">
                  @csrf
                </form>
              </li>
            </ul>
          </div>

        </div>{{-- /d-flex ml-auto --}}
      </div>
    </div>
  </nav>
</header>
<!-- End Header -->
