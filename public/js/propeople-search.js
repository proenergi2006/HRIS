/* ProPeople — pencarian cepat (Ctrl+K / ⌘K).
   Halaman diambil dari DOM sidebar (sudah mengikuti hak akses); karyawan lewat /search/employees. */
(function () {
  'use strict';
  var T = window.PP_I18N || {};
  var RECENT_KEY = 'pp-search-recent';
  var overlay, input, list, items = [], pages = [], active = 0, remote = [], remoteState = 'idle', timer, reqId = 0;

  function norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function collectPages() {
    var nav = document.getElementById('sideNav');
    if (!nav) return [];
    var out = [], seen = {}, heading = '';
    Array.prototype.forEach.call(nav.children, function (li) {
      if (li.classList.contains('sidebar-heading')) { heading = li.textContent.trim(); return; }
      Array.prototype.forEach.call(li.querySelectorAll('a[href]'), function (a) {
        var href = a.getAttribute('href');
        if (!href || href === '#' || href.indexOf('javascript:') === 0 || seen[a.href]) return;
        var c = a.cloneNode(true);
        Array.prototype.forEach.call(c.querySelectorAll('.badge, i'), function (n) { n.remove(); });
        var label = c.textContent.replace(/\s+/g, ' ').trim();
        if (!label) return;
        seen[a.href] = 1;
        var parent = '';
        var sub = a.closest('ul');
        if (sub && sub !== nav) { var pa = sub.parentElement && sub.parentElement.querySelector(':scope > a'); if (pa && pa !== a) parent = pa.textContent.replace(/\s+/g, ' ').trim(); }
        out.push({ title: label, sub: [heading, parent].filter(Boolean).join(' › '), url: a.href, kind: 'page', key: norm(label + ' ' + parent + ' ' + heading) });
      });
    });
    return out;
  }

  function recent() { try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch (e) { return []; } }
  function remember(it) {
    try {
      var r = recent().filter(function (x) { return x.url !== it.url; });
      r.unshift({ title: it.title, sub: it.sub, url: it.url, kind: it.kind });
      localStorage.setItem(RECENT_KEY, JSON.stringify(r.slice(0, 5)));
    } catch (e) {}
  }

  function score(p, tokens) {
    var s = 0, t = norm(p.title);
    for (var i = 0; i < tokens.length; i++) {
      if (p.key.indexOf(tokens[i]) < 0) return -1;
      s += t.indexOf(tokens[i]) === 0 ? 3 : t.indexOf(tokens[i]) > 0 ? 2 : 1;
    }
    return s;
  }

  function hl(text, tokens) {
    var h = esc(text);
    tokens.forEach(function (tk) {
      if (!tk) return;
      var re = new RegExp('(' + tk.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      h = h.replace(re, '<mark>$1</mark>');
    });
    return h;
  }

  function render() {
    var q = norm(input.value).trim(), tokens = q.split(/\s+/).filter(Boolean), html = '', n = 0;
    items = [];
    function row(it, group) {
      items.push(it);
      var cls = 'pp-sr-item' + (n === active ? ' is-active' : '');
      var out = '<a class="' + cls + '" role="option" data-i="' + n + '" href="' + esc(it.url) + '">' +
        '<span class="pp-sr-ico pp-sr-ico-' + it.kind + '">' + (it.kind === 'employee' ? (it.avatar ? '<img src="' + esc(it.avatar) + '" alt="" onerror="this.remove()">' : '') + '<b>' + esc(it.initials || '') + '</b>' : '&#9656;') + '</span>' +
        '<span class="pp-sr-txt"><span class="pp-sr-title">' + hl(it.title, tokens) + (it.inactive ? ' <em>' + esc(T.searchInactive || 'nonaktif') + '</em>' : '') + '</span>' +
        (it.sub ? '<span class="pp-sr-sub">' + esc(it.sub) + '</span>' : '') + '</span></a>';
      n++;
      return out;
    }
    if (!tokens.length) {
      var r = recent();
      if (r.length) { html += '<div class="pp-sr-group">' + esc(T.searchRecent || 'Terakhir dibuka') + '</div>'; r.forEach(function (it) { html += row(it); }); }
      var acts = actions().slice(0, 5);
      if (acts.length) { html += '<div class="pp-sr-group">' + esc(T.actionsTitle || 'Aksi cepat') + '</div>'; acts.forEach(function (it) { html += row(it); }); }
      html += '<div class="pp-sr-group">' + esc(T.searchPages || 'Halaman') + '</div>';
      pages.slice(0, 8).forEach(function (it) { html += row(it); });
    } else {
      var hits = pages.map(function (p) { return { p: p, s: score(p, tokens) }; }).filter(function (x) { return x.s >= 0; })
        .sort(function (a, b) { return b.s - a.s; }).slice(0, 8).map(function (x) { return x.p; });
      var ah = actions().map(function (p) { return { p: p, s: score(p, tokens) }; }).filter(function (x) { return x.s >= 0; }).sort(function (a, b) { return b.s - a.s; }).slice(0, 4).map(function (x) { return x.p; });
      if (ah.length) { html += '<div class="pp-sr-group">' + esc(T.actionsTitle || 'Aksi cepat') + '</div>'; ah.forEach(function (it) { html += row(it); }); }
      if (hits.length) { html += '<div class="pp-sr-group">' + esc(T.searchPages || 'Halaman') + '</div>'; hits.forEach(function (it) { html += row(it); }); }
      if (remoteState === 'loading') {
        html += '<div class="pp-sr-group">' + esc(T.searchEmployees || 'Karyawan') + '</div>' +
          '<div class="pp-sr-skel"><span></span><span></span></div>';
      } else if (remote.length) {
        html += '<div class="pp-sr-group">' + esc(T.searchEmployees || 'Karyawan') + '</div>';
        remote.forEach(function (it) { html += row(it); });
      }
      if (content.length) {
        html += '<div class="pp-sr-group">' + esc(T.searchContent || 'Konten') + '</div>';
        content.forEach(function (it) { html += row(it); });
      }
      if (!hits.length && !ah.length && !remote.length && !content.length && remoteState !== 'loading') {
        html += '<div class="pp-sr-empty">' + esc(T.searchEmpty || 'Tidak ada hasil untuk') + ' &ldquo;' + esc(input.value.trim()) + '&rdquo;</div>';
      }
    }
    list.innerHTML = html;
    var cur = list.querySelector('.is-active');
    if (cur && cur.scrollIntoView) cur.scrollIntoView({ block: 'nearest' });
  }

  var content = [];
  function getJson(url, q) {
    return fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : { results: [] }; }).catch(function () { return { results: [] }; });
  }
  function fetchEmployees() {
    var q = input.value.trim();
    clearTimeout(timer);
    if (q.length < 2 || (!window.PP_SEARCH_URL && !window.PP_CONTENT_URL)) { remote = []; content = []; remoteState = 'idle'; return; }
    remoteState = 'loading';
    var id = ++reqId;
    timer = setTimeout(function () {
      Promise.all([
        window.PP_SEARCH_URL ? getJson(window.PP_SEARCH_URL, q) : { results: [] },
        window.PP_CONTENT_URL ? getJson(window.PP_CONTENT_URL, q) : { results: [] }
      ]).then(function (res) {
        if (id !== reqId) return;
        remote = (res[0].results || []).map(function (e) { return { title: e.title, sub: e.sub, url: e.url, kind: 'employee', inactive: !e.active, avatar: e.avatar, initials: e.initials }; });
        content = (res[1].results || []).map(function (e) { return { title: e.title, sub: e.sub, url: e.url, kind: 'content' }; });
        remoteState = 'done'; render();
      });
    }, 250);
  }

  function open() {
    if (!overlay) build();
    pages = collectPages();
    overlay.classList.add('is-open');
    document.documentElement.classList.add('pp-sr-lock');
    input.value = ''; remote = []; content = []; remoteState = 'idle'; active = 0;
    render();
    setTimeout(function () { input.focus(); }, 30);
  }
  function close() {
    if (!overlay) return;
    overlay.classList.remove('is-open');
    document.documentElement.classList.remove('pp-sr-lock');
  }

  function actions() {
    var R = window.PP_ROUTES || {}, M = window.PPMore || {}, a = [];
    function add(title, url, fn) { if (!title) return; a.push({ title: title, sub: T.actionLabel || 'Aksi', url: url || '#', kind: 'action', key: norm(title), run: fn }); }
    if (R.leaveCreate) add(T.actLeave, R.leaveCreate);
    if (R.kudos) add(T.actKudos, R.kudos);
    if (R.payslip) add(T.actPayslip, R.payslip);
    if (R.simulator) add(T.actSim, R.simulator);
    if (R.hrWorkspace) add(T.actWorkspace, R.hrWorkspace);
    if (R.ticketCreate) add(T.actTicket, R.ticketCreate);
    if (R.certs) add(T.actCert, R.certs);
    if (R.help) add(T.actHelp, R.help);
    add(T.actTheme, null, function () { var d = document.documentElement.getAttribute('data-theme') === 'dark'; window.PPTheme && window.PPTheme.set('pp-theme', d ? 'light' : 'dark'); });
    if (M.toggleFocus) add(T.actFocus, null, function () { M.toggleFocus(); });
    if (M.openFeedback) add(T.actFeedback, null, function () { M.openFeedback(); });
    if (window.PPTour) add(T.actTour, null, function () { window.PPTour.start(true); });
    if (M.whatsNew) add(T.actWn, null, function () { M.whatsNew(true); });
    return a;
  }

  function go(it) {
    if (!it) return;
    if (it.run) { close(); setTimeout(it.run, 60); return; }
    remember(it); window.location.href = it.url;
  }

  function build() {
    overlay = document.createElement('div');
    overlay.className = 'pp-sr-overlay';
    overlay.innerHTML =
      '<div class="pp-sr-box" role="dialog" aria-modal="true" aria-label="' + esc(T.searchTitle || 'Pencarian cepat') + '">' +
        '<div class="pp-sr-bar"><input type="text" autocomplete="off" spellcheck="false" placeholder="' + esc(T.searchPlaceholder || 'Cari halaman atau karyawan…') + '"><kbd>Esc</kbd></div>' +
        '<div class="pp-sr-list" role="listbox"></div>' +
        '<div class="pp-sr-foot"><span><kbd>&uarr;</kbd><kbd>&darr;</kbd> ' + esc(T.searchMove || 'pilih') + '</span><span><kbd>Enter</kbd> ' + esc(T.searchOpen || 'buka') + '</span><span><kbd>Esc</kbd> ' + esc(T.searchClose || 'tutup') + '</span></div>' +
      '</div>';
    document.body.appendChild(overlay);
    input = overlay.querySelector('input'); list = overlay.querySelector('.pp-sr-list');
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) close(); });
    input.addEventListener('input', function () { active = 0; fetchEmployees(); render(); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(items.length - 1, active + 1); render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); render(); }
      else if (e.key === 'Enter') { e.preventDefault(); go(items[active]); }
    });
    list.addEventListener('mousemove', function (e) {
      var a = e.target.closest && e.target.closest('.pp-sr-item'); if (!a) return;
      var i = +a.getAttribute('data-i'); if (i !== active) { active = i; Array.prototype.forEach.call(list.querySelectorAll('.pp-sr-item'), function (el) { el.classList.toggle('is-active', +el.getAttribute('data-i') === i); }); }
    });
    list.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('.pp-sr-item'); if (!a) return;
      e.preventDefault(); go(items[+a.getAttribute('data-i')]);
    });
  }

  document.addEventListener('keydown', function (e) {
    var k = (e.key || '').toLowerCase();
    if ((e.ctrlKey || e.metaKey) && k === 'k') { e.preventDefault(); overlay && overlay.classList.contains('is-open') ? close() : open(); return; }
    if (k === 'escape' && overlay && overlay.classList.contains('is-open')) { close(); return; }
    if (k === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
      var t = e.target, tag = (t.tagName || '').toLowerCase();
      if (tag === 'input' || tag === 'textarea' || tag === 'select' || t.isContentEditable) return;
      e.preventDefault(); open();
    }
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-pp-search]');
    if (b) { e.preventDefault(); open(); }
  });
})();
