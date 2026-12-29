/* ProPeople — gerak halus: angka ringkasan menghitung naik saat terlihat.
   Otomatis untuk teks yang hanya berisi angka (mis. "128", "Rp 1.250.000", "92%") pada
   judul angka di dalam kartu (.h1-.h4, h3, h4, .display-*) atau elemen ber-atribut [data-count].
   Tidak aktif bila pengguna memilih "kurangi gerak". */
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (!('IntersectionObserver' in window)) return;

  var PATTERN = /^(\s*(?:Rp\.?\s*)?)(\d{1,3}(?:\.\d{3})+|\d+)(,\d+)?(\s*%?\s*)$/;

  function parse(el) {
    if (el.children.length || el.dataset.ppCounted) return null;
    var m = PATTERN.exec(el.textContent);
    if (!m) return null;
    var value = parseFloat(m[2].replace(/\./g, '') + (m[3] ? '.' + m[3].slice(1) : ''));
    if (!isFinite(value) || value < 2) return null;            // 0 / 1 tidak perlu dianimasikan
    return { pre: m[1], suf: m[4], value: value, dec: m[3] ? m[3].length - 1 : 0 };
  }

  function fmt(n, dec) {
    return n.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }

  function run(el, d) {
    var t0 = null, dur = 700;
    function step(ts) {
      if (t0 === null) t0 = ts;
      var p = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - p, 3);   // ease-out cubic
      el.textContent = d.pre + fmt(d.value * e, d.dec) + d.suf;
      if (p < 1) requestAnimationFrame(step); else el.textContent = d.pre + fmt(d.value, d.dec) + d.suf;
    }
    requestAnimationFrame(step);
  }

  function init() {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        var d = parse(en.target);
        if (d) { en.target.dataset.ppCounted = '1'; run(en.target, d); }
      });
    }, { threshold: .4 });

    var sel = '[data-count], .card .h1, .card .h2, .card .h3, .card .h4, .card h3, .card h4, .card .display-4, .card .display-5';
    document.querySelectorAll(sel).forEach(function (el) {
      if (el.closest('table, .dataTable')) return;
      if (parse(el)) io.observe(el);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
