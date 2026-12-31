/* ProPeople — pintasan keyboard (g + huruf, ?) dan tur singkat untuk pengguna baru. */
(function () {
  'use strict';
  var T = window.PP_I18N || {}, R = window.PP_ROUTES || {};
  function typing(t) { var tag = (t && t.tagName || '').toLowerCase(); return tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* ── Pintasan keyboard ── */
  var MAP = [
    ['d', 'dashboard', T.kbDashboard || 'Dashboard'],
    ['c', 'leave', T.kbLeave || 'Cuti saya'],
    ['s', 'payslip', T.kbPayslip || 'Slip gaji saya'],
    ['a', 'announcements', T.kbAnnouncements || 'Pengumuman'],
    ['k', 'calendar', T.kbCalendar || 'Kalender tim'],
    ['o', 'directory', T.kbDirectory || 'Direktori karyawan'],
    ['p', 'profile', T.kbProfile || 'Profil saya']
  ].filter(function (m) { return R[m[1]]; });
  var pending = false, pendingTimer, sheet;

  function toast(msg) { if (window.siproToast) window.siproToast(msg, 'info', 2); }

  function showSheet() {
    if (sheet) { sheet.classList.add('is-open'); return; }
    sheet = document.createElement('div');
    sheet.className = 'pp-sr-overlay pp-help is-open';
    var rows = [['Ctrl K', T.kbSearch || 'Pencarian cepat'], ['/', T.kbSearch || 'Pencarian cepat'], ['?', T.kbHelp || 'Bantuan pintasan ini']]
      .concat(MAP.map(function (m) { return ['g ' + m[0], m[2]]; }));
    sheet.innerHTML = '<div class="pp-sr-box" role="dialog" aria-modal="true" aria-label="' + esc(T.kbTitle || 'Pintasan keyboard') + '">' +
      '<div class="pp-sr-bar"><strong class="pp-help-title">' + esc(T.kbTitle || 'Pintasan keyboard') + '</strong><kbd>Esc</kbd></div>' +
      '<div class="pp-help-body">' + rows.map(function (r) {
        return '<div class="pp-help-row"><span>' + esc(r[1]) + '</span><span>' + r[0].split(' ').map(function (k) { return '<kbd>' + esc(k) + '</kbd>'; }).join(' ') + '</span></div>';
      }).join('') + '</div>' +
      '<div class="pp-sr-foot"><button type="button" class="btn btn-sm btn-outline-primary" data-pp-tour>' + esc(T.tourReplay || 'Ulangi tur singkat') + '</button></div></div>';
    document.body.appendChild(sheet);
    sheet.addEventListener('mousedown', function (e) { if (e.target === sheet) sheet.classList.remove('is-open'); });
  }

  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey || typing(e.target)) return;
    var k = (e.key || '').toLowerCase();
    if (k === 'escape' && sheet && sheet.classList.contains('is-open')) { sheet.classList.remove('is-open'); return; }
    if (e.key === '?') { e.preventDefault(); showSheet(); return; }
    if (pending) {
      pending = false; clearTimeout(pendingTimer);
      var hit = MAP.filter(function (m) { return m[0] === k; })[0];
      if (hit) { e.preventDefault(); window.location.href = R[hit[1]]; }
      return;
    }
    if (k === 'g') { pending = true; pendingTimer = setTimeout(function () { pending = false; }, 1200); toast((T.kbPending || 'Tekan huruf berikutnya…') + ' (? = ' + (T.kbHelpShort || 'bantuan') + ')'); }
  });

  /* ── Tur singkat ── */
  var KEY = 'pp-tour-v1', step = 0, steps = [], layer, hole, card;
  function visible(el) { if (!el) return false; var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0; }
  function collect() {
    var defs = [
      ['#ppHnav, #sideNav', T.tourMenuTitle || 'Menu utama', T.tourMenu || 'Semua modul ada di sini sesuai hak akses Anda. Bisa diganti ke tata letak horizontal lewat tombol pengaturan.'],
      ['.pp-searchbtn', T.tourSearchTitle || 'Pencarian cepat', T.tourSearch || 'Tekan Ctrl+K (atau /) untuk loncat ke halaman mana pun, atau mencari karyawan.'],
      ['[data-pp-pin]', T.tourPinTitle || 'Sematkan halaman', T.tourPin || 'Klik bintang untuk menyematkan halaman favorit. Muncul sebagai pintasan di dashboard.'],
      ['#notificationsInvoker', T.tourBellTitle || 'Notifikasi', T.tourBell || 'Persetujuan, slip gaji terbit, hasil cuti, dan pengumuman muncul di sini.'],
      ['#ppCfg .pp-cfg-btn', T.tourCfgTitle || 'Tampilan', T.tourCfg || 'Ganti tema terang/gelap, warna utama, tata letak menu, dan kepadatan tabel. Tekan ? kapan saja untuk daftar pintasan keyboard.']
    ];
    return defs.map(function (d) { var el = document.querySelector(d[0]); return visible(el) ? { el: el, title: d[1], text: d[2] } : null; }).filter(Boolean);
  }
  function place() {
    var s = steps[step]; if (!s) return;
    s.el.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    var r = s.el.getBoundingClientRect(), pad = 6;
    hole.style.cssText = 'left:' + (r.left - pad) + 'px;top:' + (r.top - pad) + 'px;width:' + (r.width + pad * 2) + 'px;height:' + (r.height + pad * 2) + 'px';
    card.innerHTML = '<div class="pp-tour-n">' + (step + 1) + ' / ' + steps.length + '</div><div class="pp-tour-t">' + esc(s.title) + '</div><div class="pp-tour-x">' + esc(s.text) + '</div>' +
      '<div class="pp-tour-b"><button type="button" class="btn btn-sm btn-link" data-tour="skip">' + esc(T.tourSkip || 'Lewati') + '</button><span>' +
      (step > 0 ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-tour="prev">' + esc(T.tourPrev || 'Kembali') + '</button> ' : '') +
      '<button type="button" class="btn btn-sm btn-primary" data-tour="next">' + esc(step === steps.length - 1 ? (T.tourDone || 'Selesai') : (T.tourNext || 'Lanjut')) + '</button></span></div>';
    var cw = card.offsetWidth, ch = card.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
    var left = Math.max(12, Math.min(vw - cw - 12, r.left + r.width / 2 - cw / 2));
    var top = r.bottom + 14; if (top + ch > vh - 12) top = Math.max(12, r.top - ch - 14);
    if (r.height > vh * 0.6) { top = Math.min(vh - ch - 12, r.top + 20); left = Math.min(vw - cw - 12, r.right + 14); }
    card.style.left = left + 'px'; card.style.top = top + 'px';
  }
  function end(done) { if (layer) { layer.remove(); layer = null; } window.removeEventListener('resize', place); try { if (done) localStorage.setItem(KEY, '1'); } catch (e) {} }
  function start() {
    if (sheet) sheet.classList.remove('is-open');
    steps = collect(); if (!steps.length) return;
    step = 0; if (layer) layer.remove();
    layer = document.createElement('div'); layer.className = 'pp-tour';
    layer.innerHTML = '<div class="pp-tour-hole"></div><div class="pp-tour-card" role="dialog" aria-live="polite"></div>';
    document.body.appendChild(layer);
    hole = layer.querySelector('.pp-tour-hole'); card = layer.querySelector('.pp-tour-card');
    layer.addEventListener('click', function (e) {
      var b = e.target.closest('[data-tour]'); if (!b) return;
      var a = b.getAttribute('data-tour');
      if (a === 'skip') end(true);
      else if (a === 'prev') { step--; place(); }
      else if (step >= steps.length - 1) end(true); else { step++; place(); }
    });
    document.addEventListener('keydown', function onKey(e) { if (!layer) { document.removeEventListener('keydown', onKey); return; } if (e.key === 'Escape') end(true); });
    window.addEventListener('resize', place);
    place();
  }
  window.PPTour = { start: start };
  document.addEventListener('click', function (e) { var t = e.target.closest && e.target.closest('[data-pp-tour]'); if (t) { e.preventDefault(); start(); } });

  // Otomatis sekali, hanya di dashboard & layar lebar, dan tidak saat ada perayaan confetti.
  document.addEventListener('DOMContentLoaded', function () {
    var seen = false; try { seen = localStorage.getItem(KEY) === '1'; } catch (e) {}
    if (seen || window.innerWidth < 992 || !document.querySelector('.pp-hero')) return;
    setTimeout(start, 1200);
  });
})();
