/* ProPeople — mode menu horizontal (opsional) + tombol pengaturan di tepi kanan.
   Menu horizontal dibangun dari DOM sidebar yang sudah ada, jadi hak akses & badge otomatis sama. */
(function () {
  'use strict';
  var KEY = 'pp-layout';
  var T = window.PP_I18N || {};
  var root = document.documentElement;
  function mode() { try { return localStorage.getItem(KEY) === 'horizontal' ? 'horizontal' : 'vertical'; } catch (e) { return 'vertical'; } }
  function setMode(m) {
    try { localStorage.setItem(KEY, m); } catch (e) {}
    root.classList.toggle('pp-h', m === 'horizontal');
    syncRadios();
  }

  /* ── Bangun menu horizontal dari sidebar ── */
  function build() {
    var src = document.getElementById('sideNav');
    if (!src || document.getElementById('ppHnav')) return;
    var groups = [], cur = null;
    Array.prototype.forEach.call(src.children, function (li) {
      if (li.classList.contains('sidebar-heading')) {
        cur = { title: li.textContent.trim(), items: [] };
        groups.push(cur);
      } else if (li.classList.contains('side-nav-menu-item')) {
        if (!cur) { cur = { title: '', items: [] }; groups.push(cur); }
        cur.items.push(li);
      }
    });

    var nav = document.createElement('nav');
    nav.id = 'ppHnav';
    nav.setAttribute('aria-label', T.menu || 'Menu');
    var bar = document.createElement('ul');
    bar.className = 'pp-hbar';
    nav.appendChild(bar);

    function linkFrom(a, cls) {
      var l = document.createElement('a');
      l.className = cls;
      l.href = a.getAttribute('href') || '#';
      if (a.target) l.target = a.target;
      var inner = a.cloneNode(true);
      Array.prototype.forEach.call(inner.querySelectorAll('.side-nav-control-icon,.side-nav__indicator'), function (n) { n.remove(); });
      l.innerHTML = inner.innerHTML;
      return l;
    }

    groups.forEach(function (g) {
      var live = g.items.filter(function (li) { return li.querySelector('a'); });
      if (!live.length) return;
      var active = live.some(function (li) { return li.classList.contains('active'); });
      var item = document.createElement('li');
      item.className = 'pp-hg' + (active ? ' active' : '');

      // Grup berisi 1 menu tanpa submenu → langsung jadi link di bar
      if (live.length === 1 && !live[0].classList.contains('side-nav-has-menu')) {
        var a = linkFrom(live[0].querySelector('a'), 'pp-hbtn pp-hdirect');
        item.appendChild(a); bar.appendChild(item); return;
      }

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pp-hbtn';
      btn.setAttribute('aria-expanded', 'false');
      btn.innerHTML = '<span></span><i class="pp-caret"></i>';
      btn.firstChild.textContent = g.title || (T.menu || 'Menu');
      var panel = document.createElement('div');
      panel.className = 'pp-hpanel';
      var cols = document.createElement('div');
      cols.className = 'pp-hcols';

      live.forEach(function (li) {
        var box = document.createElement('div');
        box.className = 'pp-hbox' + (li.classList.contains('active') ? ' active' : '');
        var top = li.querySelector(':scope > a');
        var sub = li.querySelector(':scope > ul');
        if (sub) {
          var h = document.createElement('div');
          h.className = 'pp-htitle';
          var t = linkFrom(top, 'pp-htitle-in');
          h.appendChild(t); h.firstChild.removeAttribute('href');
          box.appendChild(h);
          Array.prototype.forEach.call(sub.querySelectorAll(':scope > li > a'), function (sa) {
            var l = linkFrom(sa, 'pp-hlink');
            if (sa.parentNode.classList.contains('active')) l.classList.add('active');
            box.appendChild(l);
          });
        } else {
          var l2 = linkFrom(top, 'pp-hlink pp-hsingle');
          if (li.classList.contains('active')) l2.classList.add('active');
          box.appendChild(l2);
        }
        cols.appendChild(box);
      });
      panel.appendChild(cols);
      item.appendChild(btn); item.appendChild(panel);
      bar.appendChild(item);
    });

    var header = document.querySelector('header.header') || document.querySelector('.header');
    (header && header.parentNode ? header.parentNode : document.body).insertBefore(nav, header ? header.nextSibling : document.body.firstChild);

    function closeAll(except) {
      Array.prototype.forEach.call(bar.querySelectorAll('.pp-hg.open'), function (n) {
        if (n === except) return;
        n.classList.remove('open'); var b = n.querySelector('.pp-hbtn'); if (b) b.setAttribute('aria-expanded', 'false');
      });
    }
    function open(item) {
      closeAll(item);
      var panel = item.querySelector('.pp-hpanel'); if (!panel) return;
      item.classList.add('open');
      var b = item.querySelector('.pp-hbtn'); b.setAttribute('aria-expanded', 'true');
      panel.style.left = ''; panel.style.right = '';
      var r = panel.getBoundingClientRect();
      if (r.right > window.innerWidth - 8) { panel.style.left = 'auto'; panel.style.right = '0'; }
    }
    var timer;
    Array.prototype.forEach.call(bar.querySelectorAll('.pp-hg'), function (item) {
      var btn = item.querySelector('button.pp-hbtn');
      if (!btn) return;
      btn.addEventListener('click', function () { item.classList.contains('open') ? closeAll() : open(item); });
      item.addEventListener('mouseenter', function () { clearTimeout(timer); if (bar.querySelector('.pp-hg.open')) open(item); });
      item.addEventListener('mouseleave', function () { timer = setTimeout(closeAll, 250); });
    });
    document.addEventListener('click', function (e) { if (!nav.contains(e.target)) closeAll(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
  }

  /* ── Tombol pengaturan di tepi kanan ── */
  var PRESETS = [
    ['navy', '#0F2A4A', 'Navy'], ['blue', '#1B3F8B', 'Biru'], ['teal', '#0F4C5C', 'Teal'], ['green', '#14532D', 'Hijau'],
    ['purple', '#3B2A6B', 'Ungu'], ['maroon', '#6B1F2A', 'Marun'], ['slate', '#1F2937', 'Slate']
  ];
  var panelEl;
  function syncUI() {
    if (!panelEl) return;
    var st = window.PPTheme ? window.PPTheme.get() : { theme: 'light', primary: 'navy' };
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppLayout]'), function (r) { r.checked = r.value === mode(); });
    function a11ySync() {
      var fs = root.classList.contains('pp-fs-sm') ? 'sm' : root.classList.contains('pp-fs-lg') ? 'lg' : root.classList.contains('pp-fs-xl') ? 'xl' : 'md';
      Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppFs]'), function (r) { r.checked = r.value === fs; });
      panelEl.querySelector('input[name=ppRm]').checked = root.classList.contains('pp-rm');
      panelEl.querySelector('input[name=ppHc]').checked = root.classList.contains('pp-hc');
    }
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppFs]'), function (r) { r.addEventListener('change', function () {
      ['sm', 'lg', 'xl'].forEach(function (k) { root.classList.remove('pp-fs-' + k); });
      if (r.value !== 'md') root.classList.add('pp-fs-' + r.value);
      try { r.value === 'md' ? localStorage.removeItem('pp-fs') : localStorage.setItem('pp-fs', r.value); } catch (e) {} }); });
    panelEl.querySelector('input[name=ppRm]').addEventListener('change', function (e) { root.classList.toggle('pp-rm', e.target.checked); try { localStorage.setItem('pp-rm', e.target.checked ? '1' : '0'); } catch (er) {} });
    panelEl.querySelector('input[name=ppHc]').addEventListener('change', function (e) { root.classList.toggle('pp-hc', e.target.checked); try { e.target.checked ? localStorage.setItem('pp-hc', '1') : localStorage.removeItem('pp-hc'); } catch (er) {} });
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppTheme]'), function (r) { r.checked = r.value === st.theme; });
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppDensity]'), function (r) { r.checked = r.value === (root.classList.contains('pp-dense') ? 'compact' : 'comfortable'); });
    Array.prototype.forEach.call(panelEl.querySelectorAll('.pp-sw'), function (b) {
      var on = b.getAttribute('data-c') === st.primary; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on));
    });
    var ci = panelEl.querySelector('input[type=color]');
    var isCustom = /^#/.test(st.primary);
    if (ci && isCustom) ci.value = st.primary;
    var cl = panelEl.querySelector('.pp-sw-custom'); if (cl) cl.classList.toggle('on', isCustom);
  }
  function syncRadios() { syncUI(); }
  function buildSettings() {
    if (document.getElementById('ppCfg')) return;
    var wrap = document.createElement('div');
    wrap.id = 'ppCfg';
    var sw = PRESETS.map(function (p) {
      return '<button type="button" class="pp-sw" data-c="' + p[0] + '" title="' + p[2] + '" aria-label="' + p[2] + '" style="--c:' + p[1] + '"></button>';
    }).join('');
    wrap.innerHTML =
      '<button type="button" class="pp-cfg-btn" aria-label="' + (T.settings || 'Pengaturan tampilan') + '" aria-expanded="false">' +
        '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>' +
      '</button>' +
      '<div class="pp-cfg-panel" hidden>' +
        '<div class="pp-cfg-title">' + (T.appearance || 'Tema') + '</div>' +
        '<div class="pp-seg">' +
          '<label><input type="radio" name="ppTheme" value="light"><span>' + (T.light || 'Terang') + '</span></label>' +
          '<label><input type="radio" name="ppTheme" value="dark"><span>' + (T.dark || 'Gelap') + '</span></label>' +
          '<label><input type="radio" name="ppTheme" value="system"><span>' + (T.system || 'Sistem') + '</span></label>' +
        '</div>' +
        '<div class="pp-cfg-title pp-mt">' + (T.color || 'Warna utama') + '</div>' +
        '<div class="pp-sws">' + sw +
          '<label class="pp-sw pp-sw-custom" title="' + (T.custom || 'Warna sendiri') + '"><input type="color" value="#0F2A4A" aria-label="' + (T.custom || 'Warna sendiri') + '"></label>' +
        '</div>' +
        '<div class="pp-cfg-title pp-mt">' + (T.layout || 'Tata letak menu') + '</div>' +
        '<label class="pp-cfg-opt"><input type="radio" name="ppLayout" value="vertical"> <span>' + (T.vertical || 'Vertikal (samping)') + '</span></label>' +
        '<label class="pp-cfg-opt"><input type="radio" name="ppLayout" value="horizontal"> <span>' + (T.horizontal || 'Horizontal (atas)') + '</span></label>' +
        '<div class="pp-cfg-title pp-mt">' + (T.density || 'Kepadatan tabel') + '</div>' +
        '<div class="pp-seg pp-seg-2">' +
          '<label><input type="radio" name="ppDensity" value="comfortable"><span>' + (T.comfortable || 'Lega') + '</span></label>' +
          '<label><input type="radio" name="ppDensity" value="compact"><span>' + (T.compact || 'Rapat') + '</span></label>' +
        '</div>' +
        '<div class="pp-cfg-title pp-mt">' + (T.fsText || 'Ukuran teks') + '</div>' +
        '<div class="pp-seg pp-seg-4">' +
          '<label><input type="radio" name="ppFs" value="sm"><span>A&minus;</span></label>' +
          '<label><input type="radio" name="ppFs" value="md"><span>A</span></label>' +
          '<label><input type="radio" name="ppFs" value="lg"><span>A+</span></label>' +
          '<label><input type="radio" name="ppFs" value="xl"><span>A++</span></label>' +
        '</div>' +
        '<label class="pp-cfg-opt"><input type="checkbox" name="ppRm"> <span>' + (T.rm || 'Kurangi animasi') + '</span></label>' +
        '<label class="pp-cfg-opt"><input type="checkbox" name="ppHc"> <span>' + (T.hc || 'Kontras tinggi') + '</span></label>' +
        '<button type="button" class="pp-cfg-reset">' + (T.reset || 'Kembalikan ke bawaan') + '</button>' +
        '<div class="pp-cfg-note">' + (T.note || 'Pilihan tersimpan di browser ini.') + '</div>' +
      '</div>';
    document.body.appendChild(wrap);
    var btn = wrap.querySelector('.pp-cfg-btn'); panelEl = wrap.querySelector('.pp-cfg-panel');
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppLayout]'), function (r) { r.addEventListener('change', function () { setMode(r.value); }); });
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppDensity]'), function (r) { r.addEventListener('change', function () {
      var c = r.value === 'compact'; root.classList.toggle('pp-dense', c); try { localStorage.setItem('pp-density', r.value); } catch (e) {} syncUI(); }); });
    Array.prototype.forEach.call(panelEl.querySelectorAll('input[name=ppTheme]'), function (r) { r.addEventListener('change', function () { window.PPTheme && window.PPTheme.set('pp-theme', r.value); syncUI(); }); });
    Array.prototype.forEach.call(panelEl.querySelectorAll('button.pp-sw'), function (b) { b.addEventListener('click', function () { window.PPTheme && window.PPTheme.set('pp-primary', b.getAttribute('data-c')); syncUI(); }); });
    var ci = panelEl.querySelector('input[type=color]');
    ci.addEventListener('input', function () { window.PPTheme && window.PPTheme.set('pp-primary', ci.value); syncUI(); });
    panelEl.querySelector('.pp-cfg-reset').addEventListener('click', function () {
      if (window.PPTheme) { window.PPTheme.set('pp-theme', 'light'); window.PPTheme.set('pp-primary', 'navy'); }
      root.classList.remove('pp-dense'); try { localStorage.removeItem('pp-density'); } catch (e) {}
      ['sm', 'lg', 'xl'].forEach(function (k) { root.classList.remove('pp-fs-' + k); }); root.classList.remove('pp-rm', 'pp-hc');
      try { localStorage.removeItem('pp-fs'); localStorage.removeItem('pp-rm'); localStorage.removeItem('pp-hc'); } catch (e) {} a11ySync();
      setMode('vertical'); syncUI();
    });
    btn.addEventListener('click', function () {
      var o = panelEl.hidden; panelEl.hidden = !o; btn.setAttribute('aria-expanded', String(o)); if (o) { syncUI(); a11ySync(); }
    });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target) && !panelEl.hidden) { panelEl.hidden = true; btn.setAttribute('aria-expanded', 'false'); } });
    syncUI();
  }

  function init() { build(); buildSettings(); root.classList.toggle('pp-h', mode() === 'horizontal'); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
