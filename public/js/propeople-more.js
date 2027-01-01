/* ProPeople — pemanis tahap 4: reaksi, urungkan, halaman terakhir, filter tersimpan,
   pilih kolom tabel, seret-lepas unggah, catatan rilis. Murni progressive enhancement. */
(function () {
  'use strict';
  var T = window.PP_I18N || {};
  var path = location.pathname;

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function jget(k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v == null ? d : v; } catch (e) { return d; } }
  function jset(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }
  function toast(msg, type) { if (typeof window.siproToast === 'function') window.siproToast(msg, type || 'info', 3500); }

  /* ── 1. Reaksi emoji ─────────────────────────────────────────────── */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.pp-rx-btn');
    if (!b || !window.PP_RX_URL) return;
    var box = b.closest('[data-pp-rx]');
    if (!box || b.disabled) return;
    b.disabled = true;
    var body = new URLSearchParams({ type: box.getAttribute('data-type'), id: box.getAttribute('data-id'), emoji: b.getAttribute('data-emoji'), _token: csrf() });
    fetch(window.PP_RX_URL, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: body, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(function (j) {
        box.querySelectorAll('.pp-rx-btn').forEach(function (btn) {
          var s = (j.summary || {})[btn.getAttribute('data-emoji')] || { n: 0, me: false };
          btn.classList.toggle('is-me', !!s.me);
          btn.setAttribute('aria-pressed', s.me ? 'true' : 'false');
          btn.querySelector('b').textContent = s.n ? s.n : '';
          if (btn === b && s.me) { btn.classList.remove('pp-pop'); void btn.offsetWidth; btn.classList.add('pp-pop'); }
        });
      })
      .catch(function () { toast('Gagal menyimpan reaksi', 'error'); })
      .then(function () { b.disabled = false; });
  });

  /* ── 2. Urungkan setelah hapus ───────────────────────────────────── */
  var pending = [];
  function undoToast(msg, onUndo) {
    var host = document.getElementById('ppUndoHost');
    if (!host) { host = document.createElement('div'); host.id = 'ppUndoHost'; host.setAttribute('role', 'status'); document.body.appendChild(host); }
    var t = document.createElement('div');
    t.className = 'pp-undo';
    t.innerHTML = '<span>' + esc(msg) + '</span><button type="button">' + esc(T.undo || 'Urungkan') + '</button><i></i>';
    host.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('is-in'); });
    t.querySelector('button').addEventListener('click', function () { onUndo(); remove(); });
    function remove() { t.classList.remove('is-in'); setTimeout(function () { t.remove(); }, 250); }
    return remove;
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.hasAttribute || !f.hasAttribute('data-pp-undo') || f.__ppDone) return;
    e.preventDefault();
    var rowSel = f.getAttribute('data-pp-undo-row');
    var row = rowSel ? f.closest(rowSel) : f;
    if (row) row.style.display = 'none';
    var item = { form: f, sent: false };
    var removeToast;
    function send() { if (item.sent) return; item.sent = true; f.__ppDone = true; f.submit(); }
    var timer = setTimeout(function () { removeToast && removeToast(); send(); }, 6000);
    item.cancel = function () { clearTimeout(timer); item.sent = true; if (row) row.style.display = ''; };
    item.beacon = function () { if (item.sent) return; item.sent = true; try { navigator.sendBeacon(f.action, new FormData(f)); } catch (er) {} };
    pending.push(item);
    removeToast = undoToast(f.getAttribute('data-pp-undo') || '', function () { item.cancel(); });
  }, true);
  window.addEventListener('pagehide', function () { pending.forEach(function (p) { p.beacon && p.beacon(); }); });

  /* ── 3. Halaman terakhir dibuka (dipakai palette Ctrl+K + dashboard) ─ */
  var RECENT_KEY = 'pp-search-recent';
  var skip = /^\/($|login|logout|search|avatar|reaksi|shortcuts|manifest|password|notifications)/;
  function recordPage() {
    if (skip.test(path) || path === '/dashboard') return;
    var title = (document.title || '').replace(/\s*[|\-–—]\s*(ProPeople|SISPRO|Propeople).*$/i, '').trim();
    if (!title) return;
    var url = location.origin + path;
    var r = jget(RECENT_KEY, []).filter(function (x) { return x.url !== url; });
    r.unshift({ title: title, sub: '', url: url, kind: 'page' });
    jset(RECENT_KEY, r.slice(0, 8));
  }
  function renderRecentBar() {
    var bar = document.querySelector('[data-pp-recent]');
    if (!bar) return;
    var r = jget(RECENT_KEY, []).filter(function (x) { return x.kind === 'page'; }).slice(0, 5);
    if (!r.length) return;
    bar.innerHTML = '<span class="pp-shortcuts-label">' + esc(T.recent || 'Terakhir dibuka') + '</span>' +
      r.map(function (x) { return '<span class="pp-chip pp-chip-soft"><a href="' + esc(x.url) + '">' + esc(x.title) + '</a></span>'; }).join('');
    bar.hidden = false;
  }

  /* ── 4. Filter tersimpan ─────────────────────────────────────────── */
  function initSavedFilters() {
    if (!document.querySelector('table.table')) return;
    var form = null;
    document.querySelectorAll('form').forEach(function (f) {
      if (form || (f.method || '').toLowerCase() !== 'get' || f.hasAttribute('data-pp-nofilter')) return;
      if (f.closest('.modal, header, #ppCfg, .pp-sr-overlay')) return;
      var fields = f.querySelectorAll('input:not([type=hidden]):not([type=submit]), select');
      if (fields.length < 1 || f.querySelector('input[type=search][name="q"]') && fields.length === 1 && false) return;
      form = f;
    });
    if (!form) return;
    var key = 'pp-filters:' + path;
    var wrap = document.createElement('span');
    wrap.className = 'pp-sf';
    wrap.innerHTML = '<button type="button" class="btn btn-sm btn-outline-secondary" data-sf-save>' + esc(T.filterSave || 'Simpan filter') + '</button>' +
      '<span class="pp-sf-menu-wrap"><button type="button" class="btn btn-sm btn-outline-secondary" data-sf-open>' + esc(T.filterSaved || 'Filter tersimpan') + ' &#9662;</button><div class="pp-sf-menu" hidden></div></span>';
    form.appendChild(wrap);
    var menu = wrap.querySelector('.pp-sf-menu');
    function qs() {
      var p = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (k !== '_token' && k !== 'page' && String(v).trim() !== '') p.append(k, v); });
      return p.toString();
    }
    function paint() {
      var list = jget(key, []);
      menu.innerHTML = list.length ? list.map(function (it, i) {
        return '<div class="pp-sf-row"><a href="' + esc(path + (it.qs ? '?' + it.qs : '')) + '">' + esc(it.name) + '</a><button type="button" data-sf-del="' + i + '" aria-label="' + esc(T.filterDel || 'Hapus') + '">&times;</button></div>';
      }).join('') : '<div class="pp-sf-none">' + esc(T.filterNone || '') + '</div>';
    }
    paint();
    wrap.addEventListener('click', function (e) {
      if (e.target.closest('[data-sf-open]')) { menu.hidden = !menu.hidden; return; }
      if (e.target.closest('[data-sf-save]')) {
        var q = qs();
        var name = window.prompt(T.filterName || 'Nama filter?', '');
        if (!name || !name.trim()) return;
        var list = jget(key, []).filter(function (x) { return x.name !== name.trim(); });
        list.unshift({ name: name.trim().slice(0, 40), qs: q });
        jset(key, list.slice(0, 10)); paint(); toast(T.filterOk || 'OK', 'success');
        return;
      }
      var d = e.target.closest('[data-sf-del]');
      if (d) { var l = jget(key, []); l.splice(+d.getAttribute('data-sf-del'), 1); jset(key, l); paint(); }
    });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) menu.hidden = true; });
  }

  /* ── 5. Pilih kolom tabel ────────────────────────────────────────── */
  function initColumnToggle() {
    var tables = document.querySelectorAll('table.table');
    tables.forEach(function (tb, ti) {
      if (tb.hasAttribute('data-pp-nocols') || tb.closest('.modal, #ppCfg, .pp-sr-overlay, .pp-cal, .pp-dir')) return;
      var hr = tb.tHead && tb.tHead.rows.length === 1 ? tb.tHead.rows[0] : null;
      if (!hr || hr.cells.length < 6) return;
      var n = hr.cells.length;
      if (tb.querySelector('[colspan], [rowspan]')) return;
      var rows = tb.tBodies.length ? Array.prototype.slice.call(tb.tBodies[0].rows) : [];
      if (rows.length < 2) return;
      for (var i = 0; i < rows.length; i++) if (rows[i].cells.length !== n) return;
      var labels = Array.prototype.map.call(hr.cells, function (c) { return c.textContent.trim(); });
      var key = 'pp-cols:' + path + ':' + ti;
      var hidden = jget(key, []);
      function apply() {
        var o = tb.__ppOff || 0;
        for (var c = 0; c < n; c++) {
          var off = hidden.indexOf(c) >= 0;
          hr.cells[c + o].style.display = off ? 'none' : '';
          rows.forEach(function (r) { r.cells[c + o].style.display = off ? 'none' : ''; });
        }
        btn.classList.toggle('is-active', hidden.length > 0);
      }
      var holder = document.createElement('div');
      holder.className = 'pp-cols';
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'btn btn-xs btn-outline-secondary';
      btn.innerHTML = esc(T.cols || 'Kolom') + ' &#9662;';
      var pop = document.createElement('div'); pop.className = 'pp-cols-pop'; pop.hidden = true;
      pop.innerHTML = labels.map(function (l, c) {
        return l ? '<label><input type="checkbox" data-c="' + c + '"' + (hidden.indexOf(c) < 0 ? ' checked' : '') + '> ' + esc(l) + '</label>' : '';
      }).join('') + '<button type="button" class="pp-cols-all">' + esc(T.colsAll || 'Tampilkan semua') + '</button>';
      holder.appendChild(btn); holder.appendChild(pop); tb.__ppHolder = holder; tb.__ppApplyCols = apply;
      var anchor = tb.closest('.table-responsive') || tb;
      anchor.parentNode.insertBefore(holder, anchor);
      btn.addEventListener('click', function (e) { e.stopPropagation(); pop.hidden = !pop.hidden; });
      pop.addEventListener('click', function (e) { e.stopPropagation(); });
      pop.addEventListener('change', function (e) {
        var c = +e.target.getAttribute('data-c');
        hidden = hidden.filter(function (x) { return x !== c; });
        if (!e.target.checked) hidden.push(c);
        jset(key, hidden); apply();
      });
      pop.querySelector('.pp-cols-all').addEventListener('click', function () {
        hidden = []; jset(key, hidden); pop.querySelectorAll('input').forEach(function (i) { i.checked = true; }); apply();
      });
      document.addEventListener('click', function () { pop.hidden = true; });
      apply();
    });
  }

  /* ── 6. Seret-lepas unggah + pratinjau ───────────────────────────── */
  function fmtSize(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  function initDrop() {
    document.querySelectorAll('input[type=file]').forEach(function (inp) {
      if (inp.__ppDrop || inp.hasAttribute('data-pp-nodrop') || inp.hidden || inp.classList.contains('d-none') || inp.closest('.custom-file, [hidden], .d-none')) return;
      inp.__ppDrop = true;
      var maxAttr = parseFloat(inp.getAttribute('data-max-mb'));
      var maxMb = maxAttr > 0 ? maxAttr : 10;
      var zone = document.createElement('div');
      zone.className = 'pp-drop';
      zone.tabIndex = 0;
      zone.innerHTML = '<div class="pp-drop-msg">' + esc(T.dropTitle || '') + '</div><div class="pp-drop-list"></div>';
      inp.parentNode.insertBefore(zone, inp.nextSibling);
      inp.classList.add('pp-drop-input');
      var list = zone.querySelector('.pp-drop-list');
      function show() {
        list.innerHTML = '';
        Array.prototype.forEach.call(inp.files || [], function (f) {
          var big = f.size > maxMb * 1048576;
          var it = document.createElement('div'); it.className = 'pp-drop-item' + (big ? ' is-big' : '');
          var th = document.createElement('span'); th.className = 'pp-drop-th';
          if (/^image\//.test(f.type)) { var im = document.createElement('img'); im.alt = ''; im.src = URL.createObjectURL(f); im.onload = function () { URL.revokeObjectURL(im.src); }; th.appendChild(im); }
          else { th.textContent = (f.name.split('.').pop() || 'file').slice(0, 4).toUpperCase(); }
          var tx = document.createElement('span'); tx.className = 'pp-drop-tx';
          tx.innerHTML = '<b>' + esc(f.name) + '</b><small>' + esc(fmtSize(f.size)) + (big ? ' · ' + esc((T.dropTooBig || '').replace(':n', maxMb)) : '') + '</small>';
          it.appendChild(th); it.appendChild(tx); list.appendChild(it);
          if (big && maxAttr > 0) { setTimeout(function () { inp.value = ''; show(); }, 0); }
        });
        zone.classList.toggle('has-files', !!(inp.files && inp.files.length));
      }
      zone.addEventListener('click', function () { inp.click(); });
      zone.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); inp.click(); } });
      ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-over'); }); });
      ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('is-over'); }); });
      zone.addEventListener('drop', function (e) {
        var files = e.dataTransfer && e.dataTransfer.files;
        if (!files || !files.length) return;
        try { inp.files = files; inp.dispatchEvent(new Event('change', { bubbles: true })); } catch (er) {}
      });
      inp.addEventListener('change', show);
      show();
    });
  }

  /* ── 7. Apa yang baru ────────────────────────────────────────────── */
  function whatsNew(force) {
    var wn = window.PP_WN; if (!wn || !wn.v || !wn.items || !wn.items.length) return;
    var ov = document.createElement('div');
    ov.className = 'pp-sr-overlay is-open'; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
    ov.innerHTML = '<div class="pp-sr-box pp-wn"><div class="pp-wn-head"><span class="pp-wn-badge">v' + esc(wn.v) + '</span><strong>' + esc(T.wnTitle || '') + '</strong></div>' +
      '<ul>' + wn.items.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>' +
      '<div class="pp-wn-foot"><button type="button" class="btn btn-sm btn-outline-secondary" data-wn-tour>' + esc(T.wnTour || '') + '</button><button type="button" class="btn btn-sm btn-primary" data-wn-ok>' + esc(T.wnClose || 'OK') + '</button></div></div>';
    document.body.appendChild(ov);
    document.documentElement.classList.add('pp-sr-lock');
    function close() { jset('pp-wn', wn.v); ov.remove(); document.documentElement.classList.remove('pp-sr-lock'); document.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') close(); }
    document.addEventListener('keydown', onKey);
    ov.addEventListener('click', function (e) {
      if (e.target === ov || e.target.closest('[data-wn-ok]')) close();
      else if (e.target.closest('[data-wn-tour]')) { close(); if (window.PPTour) window.PPTour.start(true); }
    });
    ov.querySelector('[data-wn-ok]').focus();
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[data-pp-wn]')) { e.preventDefault(); whatsNew(true); }
  });
  function autoWhatsNew() {
    var wn = window.PP_WN; if (!wn || !wn.v) return;
    if (jget('pp-wn', '') === wn.v) return;
    if (!localStorage.getItem('pp-tour-v1')) { jset('pp-wn', wn.v); return; } // pengguna baru: dapat tur, bukan catatan rilis
    setTimeout(function () { if (!document.querySelector('.pp-sr-overlay.is-open')) whatsNew(false); }, 1500);
  }


  /* ── 8. Ekspor CSV + sorot baris ─────────────────────────────────── */
  function initCsv() {
    document.querySelectorAll('table.table').forEach(function (tb) {
      if (tb.hasAttribute('data-pp-nocsv') || tb.closest('.modal, #ppCfg, .pp-sr-overlay, .pp-cal, .pp-dir, .pp-idc')) return;
      var hr = tb.tHead && tb.tHead.rows.length === 1 ? tb.tHead.rows[0] : null;
      var body = tb.tBodies.length ? tb.tBodies[0] : null;
      if (!hr || !body || body.rows.length < 5 || hr.cells.length < 2) return;
      var holder = tb.__ppHolder;
      if (!holder) {
        holder = document.createElement('div'); holder.className = 'pp-cols';
        var anchor = tb.closest('.table-responsive') || tb;
        anchor.parentNode.insertBefore(holder, anchor);
      }
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'btn btn-xs btn-outline-secondary ml-1'; b.textContent = T.csv || 'CSV';
      holder.insertBefore(b, holder.firstChild);
      function lines(sel) {
        var n = hr.cells.length, keep = [];
        for (var c = 0; c < n; c++) {
          var hidden = hr.cells[c].style.display === 'none';
          var label = hr.cells[c].textContent.trim();
          if (!hidden && label) keep.push(c);
        }
        function cell(t) { t = String(t).replace(/\s+/g, ' ').trim(); if (/^[=+\-@]/.test(t)) t = "'" + t; return '"' + t.replace(/"/g, '""') + '"'; }
        var out = [keep.map(function (c) { return cell(hr.cells[c].textContent); }).join(',')];
        Array.prototype.forEach.call(body.rows, function (r) {
          if (r.style.display === 'none' || r.cells.length !== n) return;
          if (sel && !r.__ppSel) return;
          out.push(keep.map(function (c) { return cell(r.cells[c].textContent); }).join(','));
        });
        return out;
      }
      function download(sel) {
        var blob = new Blob(['\ufeff' + lines(sel).join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = ((document.title || 'tabel').replace(/[^\w\- ]+/g, '').trim().replace(/\s+/g, '-').toLowerCase() || 'tabel') + '-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
      }
      tb.__ppCsv = download;
      tb.__ppLines = lines;
      b.addEventListener('click', function () { download(false); });
    });
  }
  document.addEventListener('click', function (e) {
    var tr = e.target.closest && e.target.closest('table.table tbody tr');
    if (!tr || e.target.closest('a, button, input, select, textarea, label, summary, form')) return;
    var was = tr.classList.contains('pp-row-hl');
    document.querySelectorAll('tr.pp-row-hl').forEach(function (x) { x.classList.remove('pp-row-hl'); });
    if (!was) tr.classList.add('pp-row-hl');
  });

  /* ── 9. Header tabel menempel saat scroll ────────────────────────── */
  function stickyTop() {
    var t = 0, h = document.querySelector('header.header'), hn = document.getElementById('ppHnav');
    if (h) t = h.getBoundingClientRect().bottom;
    if (hn && getComputedStyle(hn).display !== 'none') t = Math.max(t, hn.getBoundingClientRect().bottom);
    return Math.max(0, t);
  }
  function initSticky() {
    document.querySelectorAll('table.table').forEach(function (tb) {
      if (tb.hasAttribute('data-pp-nosticky') || tb.closest('.modal, #ppCfg, .pp-sr-overlay') || !tb.tHead || !tb.tBodies.length || tb.tBodies[0].rows.length < 12) return;
      var wrap = document.createElement('div'); wrap.className = 'pp-sticky'; wrap.hidden = true;
      var clone = document.createElement('table'); clone.className = tb.className;
      wrap.appendChild(clone); document.body.appendChild(wrap);
      var scroller = tb.closest('.table-responsive'), shown = false, queued = false;
      function build() {
        clone.innerHTML = '';
        var th = tb.tHead.cloneNode(true);
        clone.appendChild(th);
        var o = tb.tHead.rows[0].cells, c = th.rows[0].cells;
        for (var i = 0; i < o.length; i++) { c[i].style.width = c[i].style.minWidth = c[i].style.maxWidth = o[i].getBoundingClientRect().width + 'px'; c[i].style.boxSizing = 'border-box'; }
        clone.style.tableLayout = 'fixed';
      }
      function update() {
        queued = false;
        var r = tb.getBoundingClientRect(), top = stickyTop();
        var show = r.top < top && r.bottom > top + 80;
        if (!show) { if (shown) { wrap.hidden = true; shown = false; } return; }
        if (!shown) { build(); wrap.hidden = false; shown = true; }
        var box = (scroller || tb).getBoundingClientRect();
        wrap.style.top = top + 'px'; wrap.style.left = box.left + 'px'; wrap.style.width = (scroller ? scroller.clientWidth : box.width) + 'px';
        clone.style.width = r.width + 'px'; clone.style.marginLeft = (r.left - box.left) + 'px';
      }
      function q() { if (!queued) { queued = true; requestAnimationFrame(update); } }
      window.addEventListener('scroll', q, { passive: true });
      window.addEventListener('resize', function () { shown = false; q(); });
      if (scroller) scroller.addEventListener('scroll', q, { passive: true });
      update();
    });
  }

  /* ── 10. Tombol melayang: masukan + mode fokus ───────────────────── */
  function initFab() {
    if (document.getElementById('ppFab')) return;
    var fab = document.createElement('div'); fab.id = 'ppFab';
    fab.innerHTML =
      '<button type="button" data-fab="focus" title="' + esc(T.focusOn || 'Mode fokus') + '" aria-label="' + esc(T.focusOn || 'Mode fokus') + '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>' +
      '<button type="button" data-fab="fb" title="' + esc(T.fbBtn || 'Kirim masukan') + '" aria-label="' + esc(T.fbBtn || 'Kirim masukan') + '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></button>';
    document.body.appendChild(fab);
    fab.addEventListener('click', function (e) {
      var b = e.target.closest('[data-fab]'); if (!b) return;
      if (b.getAttribute('data-fab') === 'focus') toggleFocus(); else openFeedback();
    });
  }
  function toggleFocus(force) {
    var on = typeof force === 'boolean' ? force : !document.documentElement.classList.contains('pp-focus');
    document.documentElement.classList.toggle('pp-focus', on);
    try { on ? sessionStorage.setItem('pp-focus', '1') : sessionStorage.removeItem('pp-focus'); } catch (e) {}
    var b = document.querySelector('#ppFab [data-fab="focus"]');
    if (b) { var t = on ? (T.focusOff || 'Keluar') : (T.focusOn || 'Mode fokus'); b.title = t; b.setAttribute('aria-label', t); b.classList.toggle('is-on', on); }
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && document.documentElement.classList.contains('pp-focus') && !document.querySelector('.pp-sr-overlay.is-open')) toggleFocus(false);
  });
  function openFeedback() {
    if (document.getElementById('ppFb')) return;
    var ov = document.createElement('div');
    ov.id = 'ppFb'; ov.className = 'pp-sr-overlay is-open'; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
    ov.innerHTML = '<div class="pp-sr-box pp-fb"><div class="pp-wn-head"><strong>' + esc(T.fbTitle || '') + '</strong></div>' +
      '<label class="small">' + esc(T.fbType || '') + '</label><select class="form-control form-control-sm mb-2"><option value="bug">' + esc(T.fbBug || '') + '</option><option value="saran" selected>' + esc(T.fbIdea || '') + '</option><option value="lainnya">' + esc(T.fbOther || '') + '</option></select>' +
      '<textarea class="form-control form-control-sm" rows="5" maxlength="2000" placeholder="' + esc(T.fbMsg || '') + '"></textarea>' +
      '<div class="small text-muted mt-1" data-err></div>' +
      '<div class="pp-wn-foot mt-2"><button type="button" class="btn btn-sm btn-outline-secondary" data-x>' + esc(T.fbCancel || '') + '</button><button type="button" class="btn btn-sm btn-primary" data-send>' + esc(T.fbSend || '') + '</button></div></div>';
    document.body.appendChild(ov);
    document.documentElement.classList.add('pp-sr-lock');
    var ta = ov.querySelector('textarea'), sel = ov.querySelector('select'), err = ov.querySelector('[data-err]'); ta.focus();
    function close() { ov.remove(); document.documentElement.classList.remove('pp-sr-lock'); document.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') close(); }
    document.addEventListener('keydown', onKey);
    ov.addEventListener('click', function (e) {
      if (e.target === ov || e.target.closest('[data-x]')) return close();
      if (!e.target.closest('[data-send]')) return;
      if (ta.value.trim().length < 5) { err.textContent = T.fbShort || ''; return; }
      var btn = e.target.closest('[data-send]'); btn.disabled = true;
      fetch(window.PP_FEEDBACK_URL, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: sel.value, message: ta.value.trim(), url: location.href }) })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
        .then(function () { close(); toast(T.fbThanks || 'OK', 'success'); })
        .catch(function () { btn.disabled = false; err.textContent = T.fbFail || ''; });
    });
  }


  /* ── 11. Pilih baris massal (opt-in lewat tombol "Pilih") ────────── */
  var selBar;
  function selBarEl() {
    if (selBar) return selBar;
    selBar = document.createElement('div'); selBar.id = 'ppSelBar'; selBar.hidden = true;
    selBar.innerHTML = '<span><b data-n>0</b> ' + esc(T.selSelected || 'dipilih') + '</span><button type="button" data-a="copy">' + esc(T.selCopy || 'Salin') + '</button><button type="button" data-a="csv">' + esc(T.selCsv || 'CSV terpilih') + '</button><button type="button" data-a="off">' + esc(T.selCancel || 'Batal') + '</button>';
    document.body.appendChild(selBar);
    return selBar;
  }
  function initSelect() {
    document.querySelectorAll('table.table').forEach(function (tb) {
      if (tb.hasAttribute('data-pp-nosel') || !tb.__ppHolder || !tb.__ppCsv) return;
      var hr = tb.tHead.rows[0], body = tb.tBodies[0];
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'btn btn-xs btn-outline-secondary ml-1'; btn.textContent = T.selPick || 'Pilih';
      tb.__ppHolder.insertBefore(btn, tb.__ppHolder.firstChild);
      function count() { return Array.prototype.filter.call(body.rows, function (r) { return r.__ppSel; }).length; }
      function refresh() {
        var c = count(), bar = selBarEl();
        bar.hidden = !tb.__ppSelOn; bar.querySelector('[data-n]').textContent = c;
        bar.__tb = tb;
      }
      function on() {
        if (tb.__ppSelOn) return;
        tb.__ppSelOn = true; tb.__ppOff = 1;
        var th = document.createElement('th'); th.className = 'pp-sel-c'; th.innerHTML = '<input type="checkbox" aria-label="' + esc(T.selAll || 'Pilih semua') + '">';
        hr.insertBefore(th, hr.firstChild);
        Array.prototype.forEach.call(body.rows, function (r) {
          var td = document.createElement('td'); td.className = 'pp-sel-c'; td.innerHTML = '<input type="checkbox">';
          r.insertBefore(td, r.firstChild);
        });
        btn.classList.add('is-active'); refresh();
      }
      function off() {
        if (!tb.__ppSelOn) return;
        tb.__ppSelOn = false; tb.__ppOff = 0;
        hr.removeChild(hr.firstChild);
        Array.prototype.forEach.call(body.rows, function (r) { r.removeChild(r.firstChild); r.__ppSel = false; r.classList.remove('pp-row-sel'); });
        btn.classList.remove('is-active'); refresh();
      }
      tb.__ppSelOff = off;
      btn.addEventListener('click', function () { tb.__ppSelOn ? off() : on(); });
      tb.addEventListener('change', function (e) {
        if (!e.target.closest || !e.target.closest('.pp-sel-c')) return;
        if (e.target.closest('th')) {
          Array.prototype.forEach.call(body.rows, function (r) { if (r.style.display === 'none') return; r.__ppSel = e.target.checked; r.classList.toggle('pp-row-sel', e.target.checked); r.firstChild.firstChild.checked = e.target.checked; });
        } else {
          var tr = e.target.closest('tr'); tr.__ppSel = e.target.checked; tr.classList.toggle('pp-row-sel', e.target.checked);
        }
        refresh();
      });
    });
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('#ppSelBar [data-a]'); if (!b) return;
      var tb = selBar.__tb; if (!tb) return;
      var a = b.getAttribute('data-a');
      if (a === 'off') tb.__ppSelOff();
      else if (a === 'csv') tb.__ppCsv(true);
      else if (a === 'copy') {
        var rows = tb.__ppLines(true).map(function (l) { return l.replace(/^"|"$/g, '').split('","').join('\t').replace(/""/g, '"'); }).join('\n');
        (navigator.clipboard ? navigator.clipboard.writeText(rows) : Promise.reject()).then(function () { toast(T.selCopied || 'Tersalin', 'success'); }).catch(function () { toast(T.selCopyFail || 'Gagal menyalin', 'error'); });
      }
    });
  }

  /* ── 12. Simpan draf otomatis ───────────────────────────────────── */
  var SENSITIVE = /pass|token|pin$|otp|ktp|npwp|nik|rekening|account|card|cvv|secret/i;
  function fieldList(form) {
    var seen = {}, out = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      var t = (el.type || '').toLowerCase();
      if (!el.name || el.disabled || ['hidden', 'password', 'file', 'submit', 'button', 'reset', 'image'].indexOf(t) >= 0 || SENSITIVE.test(el.name)) return;
      if (el.name === '_token' || el.name === '_method') return;
      var k = el.name + '#' + (seen[el.name] = (seen[el.name] || 0) + 1);
      out.push({ k: k, el: el, t: t });
    });
    return out;
  }
  function initDrafts() {
    document.querySelectorAll('form').forEach(function (form) {
      if ((form.method || '').toLowerCase() !== 'post' || form.hasAttribute('data-pp-nodraft') || form.closest('header, .modal, #ppCfg, .pp-sr-overlay')) return;
      if (/login|logout|password|reaksi|denyut|masukan|search|bulk|status/i.test(form.getAttribute('action') || '')) return;
      var fields = fieldList(form);
      if (fields.filter(function (f) { return f.t !== 'checkbox' && f.t !== 'radio'; }).length < 4) return;
      var key = 'pp-draft:' + path + '|' + (form.getAttribute('action') || '').replace(/^https?:\/\/[^/]+/, '');
      var draft = jget(key, null);
      if (draft && (!draft.t || Date.now() - draft.t > 7 * 864e5)) { try { localStorage.removeItem(key); } catch (e) {} draft = null; }

      var dirty = false, timer;
      function snapshot() {
        var v = {};
        fieldList(form).forEach(function (f) { v[f.k] = (f.t === 'checkbox' || f.t === 'radio') ? f.el.checked : f.el.value; });
        return v;
      }
      var initial = JSON.stringify(snapshot());
      function save() {
        var v = snapshot();
        if (JSON.stringify(v) === initial) { try { localStorage.removeItem(key); } catch (e) {} return; }
        jset(key, { t: Date.now(), v: v });
      }
      form.addEventListener('input', function () { dirty = true; clearTimeout(timer); timer = setTimeout(save, 700); });
      form.addEventListener('change', function () { dirty = true; clearTimeout(timer); timer = setTimeout(save, 700); });
      form.addEventListener('submit', function () { try { localStorage.removeItem(key); } catch (e) {} });

      if (draft && draft.v && JSON.stringify(draft.v) !== initial) {
        var bar = document.createElement('div');
        bar.className = 'pp-draft';
        var when = new Date(draft.t).toLocaleString(document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
        bar.innerHTML = '<span>' + esc((T.draftFound || 'Draf tersimpan :t').replace(':t', when)) + '</span><button type="button" data-r>' + esc(T.draftRestore || 'Pulihkan') + '</button><button type="button" data-d>' + esc(T.draftDiscard || 'Buang') + '</button>';
        form.parentNode.insertBefore(bar, form);
        bar.addEventListener('click', function (e) {
          if (e.target.closest('[data-d]')) { try { localStorage.removeItem(key); } catch (er) {} bar.remove(); }
          else if (e.target.closest('[data-r]')) {
            fieldList(form).forEach(function (f) {
              if (!(f.k in draft.v)) return;
              if (f.t === 'checkbox' || f.t === 'radio') f.el.checked = !!draft.v[f.k]; else f.el.value = draft.v[f.k];
              f.el.dispatchEvent(new Event('input', { bubbles: true })); f.el.dispatchEvent(new Event('change', { bubbles: true }));
            });
            bar.remove(); toast(T.draftRestored || 'Draf dipulihkan', 'success');
          }
        });
      }
    });
  }

  /* ── 13. Kode QR profil + ringkasan tahunan ───────────────────────── */
  document.addEventListener('click', function (e) {
    var q = e.target.closest && e.target.closest('[data-pp-qr]');
    if (q) {
      e.preventDefault();
      var ov = document.createElement('div');
      ov.className = 'pp-sr-overlay is-open'; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
      ov.innerHTML = '<div class="pp-sr-box pp-qr"><img alt="QR" src="' + esc(q.getAttribute('data-pp-qr')) + '"><div class="small text-muted mt-2">' + esc(T.qrHint || '') + '</div><button type="button" class="btn btn-sm btn-primary mt-3" data-x>' + esc(T.wnClose || 'OK') + '</button></div>';
      document.body.appendChild(ov);
      ov.addEventListener('click', function (ev) { if (ev.target === ov || ev.target.closest('[data-x]')) ov.remove(); });
      return;
    }
    var y = e.target.closest && e.target.closest('[data-pp-yir-close]');
    if (y) {
      var card = y.closest('[data-pp-yir]');
      jset('pp-yir-' + card.getAttribute('data-pp-yir'), 1); card.remove();
    }
  });
  function initYir() {
    var c = document.querySelector('[data-pp-yir]');
    if (c && jget('pp-yir-' + c.getAttribute('data-pp-yir'), 0)) c.remove();
  }


  /* ── 14. Personalisasi dashboard: sembunyi + urutan kartu (per browser) ── */
  function initDash() {
    var dash = document.getElementById('ppDash'); if (!dash) return;
    var cards = Array.prototype.slice.call(dash.querySelectorAll(':scope > [data-pp-card]'));
    if (!cards.length) return;
    var KEY = 'pp-dash';
    var st = jget(KEY, { hidden: [], order: [] });
    dash.classList.add('is-flex');
    function ids() { return cards.map(function (c) { return c.getAttribute('data-pp-card'); }); }
    function orderList() {
      var base = ids(), o = (st.order || []).filter(function (k) { return base.indexOf(k) >= 0; });
      base.forEach(function (k) { if (o.indexOf(k) < 0) o.push(k); });
      return o;
    }
    function apply() {
      var o = orderList();
      cards.forEach(function (c) {
        var k = c.getAttribute('data-pp-card');
        c.style.order = String(o.indexOf(k) + 1);
        c.hidden = (st.hidden || []).indexOf(k) >= 0;
      });
      var hero = dash.querySelector(':scope > .pp-hero'); if (hero) hero.style.order = '0';
    }
    apply();
    var panel;
    function render() {
      var o = orderList();
      panel.innerHTML = '<div class="pp-dcfg-h">' + esc(T.dashCfgTitle || '') + '</div>' + o.map(function (k, i) {
        var c = dash.querySelector('[data-pp-card="' + k + '"]');
        return '<div class="pp-dcfg-row"><label><input type="checkbox" data-k="' + esc(k) + '"' + ((st.hidden || []).indexOf(k) < 0 ? ' checked' : '') + '> ' + esc(c.getAttribute('data-pp-title') || k) + '</label>' +
          '<span><button type="button" data-up="' + i + '" aria-label="' + esc(T.dashUp || '') + '"' + (i === 0 ? ' disabled' : '') + '>&uarr;</button><button type="button" data-down="' + i + '" aria-label="' + esc(T.dashDown || '') + '"' + (i === o.length - 1 ? ' disabled' : '') + '>&darr;</button></span></div>';
      }).join('') + '<button type="button" class="pp-dcfg-reset" data-reset>' + esc(T.dashReset || '') + '</button>';
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-pp-dash-cfg]');
      if (b) {
        if (!panel) { panel = document.createElement('div'); panel.className = 'pp-dcfg'; panel.hidden = true; document.body.appendChild(panel);
          panel.addEventListener('change', function (ev) {
            var k = ev.target.getAttribute('data-k'); if (!k) return;
            st.hidden = (st.hidden || []).filter(function (x) { return x !== k; }); if (!ev.target.checked) st.hidden.push(k);
            jset(KEY, st); apply();
          });
          panel.addEventListener('click', function (ev) {
            var t = ev.target, o = orderList(), i;
            if (t.hasAttribute('data-up')) { i = +t.getAttribute('data-up'); var x = o[i]; o[i] = o[i - 1]; o[i - 1] = x; }
            else if (t.hasAttribute('data-down')) { i = +t.getAttribute('data-down'); var y = o[i]; o[i] = o[i + 1]; o[i + 1] = y; }
            else if (t.hasAttribute('data-reset')) { o = ids(); st = { hidden: [], order: [] }; }
            else return;
            st.order = o; jset(KEY, st); apply(); render();
          });
        }
        panel.hidden = !panel.hidden;
        if (!panel.hidden) { render(); var r = b.getBoundingClientRect(); panel.style.top = (r.bottom + window.scrollY + 6) + 'px'; panel.style.left = Math.max(8, Math.min(window.innerWidth - 300, r.right + window.scrollX - 290)) + 'px'; }
        return;
      }
      if (panel && !panel.hidden && !e.target.closest('.pp-dcfg')) panel.hidden = true;
    });
  }

  /* ── 15. Petunjuk kontekstual sekali-tampil ───────────────────────── */
  var HINTS = [
    { id: 'dash', sel: '[data-pp-dash-cfg]', key: 'hintDash' },
    { id: 'tools', sel: '.pp-cols', key: 'hintTools' },
    { id: 'filter', sel: '.pp-sf', key: 'hintFilter' },
    { id: 'qr', sel: '[data-pp-qr]', key: 'hintQr' },
    { id: 'fab', sel: '#ppFab [data-fab="fb"]', key: 'hintFab' }
  ];
  function initHints() {
    if (!localStorage.getItem('pp-tour-v1')) return; // pengguna baru dapat tur dulu
    var seen = jget('pp-hints', {});
    for (var i = 0; i < HINTS.length; i++) {
      var h = HINTS[i]; if (seen[h.id]) continue;
      var el = document.querySelector(h.sel);
      if (!el || !el.offsetParent) continue;
      showHint(h, el, seen); return; // satu petunjuk per halaman
    }
  }
  function showHint(h, el, seen) {
    setTimeout(function () {
      if (document.querySelector('.pp-sr-overlay.is-open')) return;
      var r = el.getBoundingClientRect();
      if (r.bottom < 0 || r.top > window.innerHeight) return;
      var tip = document.createElement('div'); tip.className = 'pp-hint'; tip.setAttribute('role', 'status');
      tip.innerHTML = '<div>' + esc(T[h.key] || '') + '</div><button type="button">' + esc(T.hintOk || 'OK') + '</button>';
      document.body.appendChild(tip);
      var w = tip.offsetWidth, left = Math.max(8, Math.min(window.innerWidth - w - 8, r.left + window.scrollX));
      var below = r.bottom + 10 + tip.offsetHeight < window.innerHeight;
      tip.style.left = left + 'px'; tip.style.top = (below ? r.bottom + window.scrollY + 10 : r.top + window.scrollY - tip.offsetHeight - 10) + 'px';
      el.classList.add('pp-hint-target');
      function done() { seen[h.id] = 1; jset('pp-hints', seen); tip.remove(); el.classList.remove('pp-hint-target'); }
      tip.querySelector('button').addEventListener('click', done);
      setTimeout(function () { if (tip.parentNode) done(); }, 15000);
    }, 1400);
  }

  window.PPMore = { toggleFocus: toggleFocus, openFeedback: openFeedback, whatsNew: whatsNew };


  /* ---------- Intip cepat karyawan (HR): tombol mata di samping nama pada tabel ---------- */
  function initPeek() {
    if (!window.PP_PEEK) return;
    var T = window.PP_I18N || {};
    var re = /\/appraisal\/employees\/([A-Za-z0-9]{4,})\/?$/;
    var skip = { create: 1, import: 1, export: 1 };
    var drawer = null;

    function close() { if (drawer) { drawer.remove(); drawer = null; } }
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }

    function open(hash) {
      close();
      drawer = el('div', 'pp-peek-wrap');
      var ov = el('div', 'pp-peek-ov'); ov.addEventListener('click', close);
      var box = el('aside', 'pp-peek'); box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', T.peekBtn || 'Peek');
      var x = el('button', 'pp-peek-x', '×'); x.type = 'button'; x.setAttribute('aria-label', T.peekClose || 'Close'); x.addEventListener('click', close);
      var body = el('div', 'pp-peek-body', T.peekLoading || '…');
      box.appendChild(x); box.appendChild(body); drawer.appendChild(ov); drawer.appendChild(box); document.body.appendChild(drawer);
      fetch(window.PP_PEEK.replace('__H__', hash), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('x'); return r.json(); })
        .then(function (d) {
          body.textContent = '';
          body.appendChild(el('div', 'pp-peek-name', d.name));
          var dl = el('dl', 'pp-peek-dl');
          (d.rows || []).forEach(function (r) { dl.appendChild(el('dt', null, r[0])); dl.appendChild(el('dd', null, String(r[1]))); });
          body.appendChild(dl);
          var ac = el('div', 'pp-peek-links');
          (d.links || []).forEach(function (l) { var a = el('a', 'btn btn-sm btn-outline-primary', l.label); a.href = l.url; ac.appendChild(a); });
          body.appendChild(ac);
        })
        .catch(function () { body.textContent = T.peekErr || 'Error'; });
    }

    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

    document.querySelectorAll('td a[href]').forEach(function (a) {
      if (a.getAttribute('data-pp-peek')) return;
      var m = re.exec(a.pathname || '');
      if (!m || skip[m[1]]) return;
      a.setAttribute('data-pp-peek', '1');
      var b = el('button', 'pp-peek-btn', '👁'); b.type = 'button'; b.title = T.peekBtn || 'Peek'; b.setAttribute('aria-label', T.peekBtn || 'Peek');
      b.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); open(m[1]); });
      a.insertAdjacentElement('afterend', b);
    });
  }

  function init() {
    recordPage(); renderRecentBar();
    try { initSavedFilters(); } catch (e) {}
    try { initColumnToggle(); } catch (e) {}
    try { initDrop(); } catch (e) {}
    try { initCsv(); } catch (e) {}
    try { initSelect(); } catch (e) {}
    try { initDrafts(); } catch (e) {}
    try { initYir(); } catch (e) {}
    try { initDash(); } catch (e) {}
    try { initSticky(); } catch (e) {}
    try { if (window.PP_FEEDBACK_URL) { initFab(); if (sessionStorage.getItem('pp-focus')) toggleFocus(true); } } catch (e) {}
    try { initHints(); } catch (e) {}
    try { initPeek(); } catch (e) {}
    if (document.querySelector('.pp-hero')) autoWhatsNew();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
