/* ProPeople — terapkan tema & warna utama SEBELUM halaman dirender (hindari kedip).
   Pilihan disimpan di localStorage: pp-theme = light|dark|system, pp-primary = navy|blue|teal|green|purple|maroon|slate|#rrggbb */
(function () {
  var root = document.documentElement;
  var mq = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  function get(k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } }
  function hexToHsl(h) {
    var r = parseInt(h.substr(1, 2), 16) / 255, g = parseInt(h.substr(3, 2), 16) / 255, b = parseInt(h.substr(5, 2), 16) / 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, s = 0, hh = 0, d = mx - mn;
    if (d) {
      s = d / (1 - Math.abs(2 * l - 1));
      hh = mx === r ? ((g - b) / d) % 6 : mx === g ? (b - r) / d + 2 : (r - g) / d + 4;
      hh = Math.round(hh * 60); if (hh < 0) hh += 360;
    }
    return [hh, s * 100, l * 100];
  }
  function hsl(h, s, l) { return 'hsl(' + Math.round(h) + ',' + Math.round(Math.max(0, Math.min(100, s))) + '%,' + Math.round(Math.max(0, Math.min(100, l))) + '%)'; }
  var VARS = ['--pp-navy', '--pp-navy-2', '--pp-blue', '--pp-blue-dark', '--pp-blue-soft', '--pp-side'];

  function apply() {
    var theme = get('pp-theme', 'light');
    var dark = theme === 'dark' || (theme === 'system' && mq && mq.matches);
    root.setAttribute('data-theme', dark ? 'dark' : 'light');
    var pr = get('pp-primary', 'navy');
    VARS.forEach(function (v) { root.style.removeProperty(v); });
    if (/^#[0-9a-fA-F]{6}$/.test(pr)) {
      root.setAttribute('data-primary', 'custom');
      var c = hexToHsl(pr), h = c[0], s = c[1], l = c[2];
      var st = root.style;
      if (dark) {
        st.setProperty('--pp-navy', hsl(h, s * .8, 62)); st.setProperty('--pp-navy-2', hsl(h, s * .8, 70));
        st.setProperty('--pp-blue', hsl(h, s * .8, 72)); st.setProperty('--pp-blue-dark', hsl(h, s * .8, 62));
        st.setProperty('--pp-side', hsl(h, s * .5, 10));
      } else {
        var base = Math.min(l, 32);
        st.setProperty('--pp-navy', hsl(h, s, base)); st.setProperty('--pp-navy-2', hsl(h, s, base + 8));
        st.setProperty('--pp-blue', hsl(h, s, Math.min(l + 8, 44))); st.setProperty('--pp-blue-dark', hsl(h, s, base + 2));
        st.setProperty('--pp-blue-soft', hsl(h, Math.min(s, 40), 95));
      }
    } else {
      root.setAttribute('data-primary', pr);
    }
  }
  apply();
  if (mq && mq.addEventListener) mq.addEventListener('change', function () { if (get('pp-theme', 'light') === 'system') apply(); });
  window.PPTheme = {
    apply: apply,
    get: function () { return { theme: get('pp-theme', 'light'), primary: get('pp-primary', 'navy') }; },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} apply(); }
  };
})();

/* Kepadatan tabel (lega/rapat) — diterapkan lebih awal agar tidak berkedip */
(function () { try { if (localStorage.getItem('pp-density') === 'compact') document.documentElement.classList.add('pp-dense'); } catch (e) {} })();
(function () { try {
  var r = document.documentElement, fs = localStorage.getItem('pp-fs');
  if (fs === 'sm' || fs === 'lg' || fs === 'xl') r.classList.add('pp-fs-' + fs);
  var rm = localStorage.getItem('pp-rm');
  if (rm === '1' || (rm === null && window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) r.classList.add('pp-rm');
  if (localStorage.getItem('pp-hc') === '1') r.classList.add('pp-hc');
} catch (e) {} })();
