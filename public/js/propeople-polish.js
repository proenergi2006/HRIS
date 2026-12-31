/* ProPeople — pemanis UI: angka menghitung naik, empty state tabel, skeleton saat pindah halaman. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ── 1. Count-up untuk kartu statistik ── */
  function countUp(el, target, decimals) {
    if (reduce) return;
    var start = null, dur = 700;
    el.textContent = (0).toFixed(decimals);
    function step(ts) {
      if (start === null) start = ts;
      var p = Math.min(1, (ts - start) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = (target * e).toFixed(decimals);
      if (p < 1) requestAnimationFrame(step); else el.textContent = target.toFixed(decimals);
    }
    requestAnimationFrame(step);
  }
  function initCountUp() {
    var nodes = Array.prototype.slice.call(document.querySelectorAll('[data-countup], .card h4.lh-1'));
    nodes.forEach(function (el) {
      var raw = el.hasAttribute('data-countup') ? el.getAttribute('data-countup') : el.textContent.trim();
      if (!/^\d{1,7}(\.\d+)?$/.test(raw)) return;
      var dec = (raw.split('.')[1] || '').length;
      var val = parseFloat(raw);
      if (!isFinite(val) || val === 0) return;
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (en) {
          en.forEach(function (x) { if (x.isIntersecting) { io.disconnect(); countUp(el, val, dec); } });
        }, { threshold: 0.2 });
        el.textContent = (0).toFixed(dec);
        io.observe(el);
      } else { countUp(el, val, dec); }
    });
  }

  /* ── 2. Empty state: baris tunggal "Belum ada…/Tidak ada…" di tabel ── */
  var EMPTY_RE = /^(belum ada|tidak ada|tak ada|data (belum|tidak)|no (data|records|results)|nothing|there (are|is) no|none)/i;
  var ICON = '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>';
  function initEmpty() {
    Array.prototype.forEach.call(document.querySelectorAll('table tbody'), function (tb) {
      var rows = tb.querySelectorAll(':scope > tr');
      if (rows.length !== 1) return;
      var td = rows[0].querySelector('td[colspan]');
      if (!td || td.querySelector('.pp-empty, form, a.btn, button, input')) return;
      var txt = td.textContent.replace(/\s+/g, ' ').trim();
      if (!txt || txt.length > 140 || !EMPTY_RE.test(txt)) return;
      td.classList.add('pp-empty-cell');
      td.innerHTML = '<div class="pp-empty"><div class="pp-empty-ico">' + ICON + '</div><div class="pp-empty-title"></div></div>';
      td.querySelector('.pp-empty-title').textContent = txt;
    });
  }

  /* ── 3. Skeleton saat pindah halaman (hanya jika agak lama) ── */
  var skelTimer, skel;
  function showSkeleton() {
    var host = document.querySelector('main.main .content');
    if (!host || skel) return;
    skel = document.createElement('div');
    skel.className = 'pp-skeleton-page';
    skel.setAttribute('aria-hidden', 'true');
    skel.innerHTML = '<div class="pp-skel pp-skel-h"></div><div class="pp-skel-row"><div class="pp-skel pp-skel-card"></div><div class="pp-skel pp-skel-card"></div><div class="pp-skel pp-skel-card"></div></div>' +
      '<div class="pp-skel pp-skel-line"></div><div class="pp-skel pp-skel-line w80"></div><div class="pp-skel pp-skel-line w90"></div><div class="pp-skel pp-skel-line w60"></div>';
    host.appendChild(skel);
  }
  function hideSkeleton() { clearTimeout(skelTimer); if (skel) { skel.remove(); skel = null; } }
  function armSkeleton() { clearTimeout(skelTimer); skelTimer = setTimeout(function () { showSkeleton(); setTimeout(hideSkeleton, 8000); }, 350); }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-skeleton')) return;
    var h = a.getAttribute('href');
    if (!h || h.charAt(0) === '#' || h.indexOf('javascript:') === 0 || /^(mailto|tel):/i.test(h)) return;
    if (a.hasAttribute('data-toggle') || a.hasAttribute('data-unfold-target') || a.closest('.pp-sr-overlay')) return;
    if (a.origin !== location.origin || /\/(pdf|csv|xlsx?|export|download|print|photo|attachment)(\/|$|\?)/i.test(a.pathname + a.search) || a.hasAttribute('data-target')) return;
    if (a.pathname === location.pathname && a.search === location.search) return;
    armSkeleton();
  });
  window.addEventListener('pageshow', hideSkeleton);
  window.addEventListener('beforeunload', function () { clearTimeout(skelTimer); });

  function init() { initCountUp(); initEmpty(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
