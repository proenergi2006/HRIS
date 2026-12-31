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


  /* ── 4. Confetti sekali per momen (ulang tahun, hari jadi, cuti disetujui) ── */
  function confetti() {
    if (reduce) return;
    var c = document.createElement('canvas');
    c.setAttribute('aria-hidden', 'true');
    c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:10040';
    document.body.appendChild(c);
    var ctx = c.getContext('2d'), W = c.width = window.innerWidth, H = c.height = window.innerHeight;
    var cols = ['#0F2A4A', '#1E4FA3', '#E46A1F', '#F2B134', '#2F855A', '#FFFFFF'];
    var P = [], i;
    for (i = 0; i < 140; i++) {
      P.push({ x: W / 2 + (Math.random() - .5) * 200, y: H * 0.35, vx: (Math.random() - .5) * 16, vy: -Math.random() * 14 - 4,
        w: 6 + Math.random() * 6, h: 4 + Math.random() * 5, r: Math.random() * 6.28, vr: (Math.random() - .5) * .4, c: cols[i % cols.length] });
    }
    var t0 = null;
    (function frame(ts) {
      if (t0 === null) t0 = ts;
      var el = ts - t0;
      ctx.clearRect(0, 0, W, H);
      P.forEach(function (p) {
        p.vy += .35; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r);
        ctx.globalAlpha = Math.max(0, 1 - el / 3200);
        ctx.fillStyle = p.c; ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h); ctx.restore();
      });
      if (el < 3200) requestAnimationFrame(frame); else c.remove();
    })(0);
  }
  function initConfetti() {
    var host = document.querySelector('[data-confetti]');
    if (!host) return;
    var keys; try { keys = JSON.parse(host.getAttribute('data-confetti')); } catch (e) { return; }
    var seen; try { seen = JSON.parse(localStorage.getItem('pp-confetti') || '[]'); } catch (e) { seen = []; }
    var fresh = keys.filter(function (k) { return seen.indexOf(k) < 0; });
    if (!fresh.length) return;
    try { localStorage.setItem('pp-confetti', JSON.stringify(seen.concat(fresh).slice(-40))); } catch (e) {}
    setTimeout(confetti, 450);
  }

  /* ── 5. Pintasan: sematkan / lepas halaman ── */
  function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }
  function toggleShortcut(btn, done) {
    fetch('/shortcuts/toggle', { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ url: btn.getAttribute('data-url'), title: btn.getAttribute('data-title') }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (window.siproToast) window.siproToast(x.j.message || '', x.ok ? 'success' : 'warning', 3);
        if (x.ok) done(x.j.pinned);
      })
      .catch(function () { if (window.siproToast) window.siproToast('Gagal menyimpan pintasan.', 'error', 3); });
  }
  document.addEventListener('click', function (e) {
    var pin = e.target.closest && e.target.closest('[data-pp-pin]');
    if (pin) {
      e.preventDefault();
      toggleShortcut(pin, function (on) { pin.classList.toggle('is-on', on); pin.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      return;
    }
    var un = e.target.closest && e.target.closest('[data-pp-unpin]');
    if (un) {
      e.preventDefault();
      toggleShortcut(un, function () { var chip = un.closest('.pp-chip'); if (chip) chip.remove(); });
    }
  });

  function init() { initCountUp(); initEmpty(); initConfetti(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
