@extends('layouts.grain')
@section('title', __('Bagan Atasan–Bawahan'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Bagan Atasan–Bawahan') }}</div>
    <small class="text-muted">{{ __(':n karyawan aktif · :m tanpa atasan', ['n' => $headcount, 'm' => $noManager]) }}</small>
  </div>
  <a href="{{ route('appraisal.org-chart.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Struktur Organisasi (unit)') }}</a>
</div>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.5rem">
    <form method="GET" class="d-flex align-items-center mr-2" style="gap:.5rem">
      <select name="company" class="form-control form-control-sm" onchange="this.form.submit()" style="max-width:240px">
        <option value="">{{ __('Semua perusahaan') }}</option>
        @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId === $c->id)>{{ $c->name }}</option>@endforeach
      </select>
    </form>
    <input type="search" id="ppTreeSearch" class="form-control form-control-sm" style="max-width:240px" placeholder="{{ __('Cari nama / jabatan…') }}">
    <span class="pp-tree-tools ml-auto">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-z="-1" aria-label="{{ __('Perkecil') }}">&minus;</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-z="0" id="ppTreeZoomLbl">100%</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-z="1" aria-label="{{ __('Perbesar') }}">+</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="ppTreeCollapse">{{ __('Lipat semua') }}</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="ppTreeExpand">{{ __('Buka semua') }}</button>
    </span>
  </div>
</div>

<div class="card">
  <div class="pp-tree-view" id="ppTreeView">
    @if($roots->isEmpty())
      <div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada data karyawan aktif.') }}</div></div>
    @else
      <div class="pp-tree" id="ppTree"><ul>
        @foreach($roots as $root)
          @include('appraisal.reporting-tree._node', ['node' => $root])
        @endforeach
      </ul></div>
    @endif
  </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
  var tree = document.getElementById('ppTree'); if (!tree) return;
  var zoom = 1, lbl = document.getElementById('ppTreeZoomLbl');
  function setZoom(z) { zoom = Math.max(.5, Math.min(1.6, z)); tree.style.zoom = zoom; lbl.textContent = Math.round(zoom * 100) + '%'; }
  document.querySelectorAll('[data-z]').forEach(function (b) {
    b.addEventListener('click', function () { var d = +b.getAttribute('data-z'); setZoom(d === 0 ? 1 : zoom + d * .1); });
  });
  tree.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tog]'); if (!t) return;
    t.closest('li').classList.toggle('is-collapsed');
  });
  document.getElementById('ppTreeCollapse').addEventListener('click', function () {
    tree.querySelectorAll('li').forEach(function (li) { if (li.querySelector(':scope > ul')) li.classList.add('is-collapsed'); });
    var top = tree.querySelector(':scope > ul > li'); if (top) top.classList.remove('is-collapsed');
  });
  document.getElementById('ppTreeExpand').addEventListener('click', function () {
    tree.querySelectorAll('li.is-collapsed').forEach(function (li) { li.classList.remove('is-collapsed'); });
  });
  var q = document.getElementById('ppTreeSearch');
  q.addEventListener('input', function () {
    var v = q.value.trim().toLowerCase(), first = null;
    tree.querySelectorAll('.pp-tn').forEach(function (n) { n.classList.remove('is-hit'); });
    if (v.length < 2) return;
    tree.querySelectorAll('.pp-tn').forEach(function (n) {
      if (n.getAttribute('data-name').indexOf(v) < 0) return;
      n.classList.add('is-hit'); if (!first) first = n;
      var p = n.closest('li').parentElement.closest('li');
      while (p) { p.classList.remove('is-collapsed'); p = p.parentElement.closest('li'); }
    });
    if (first) first.scrollIntoView({ block: 'center', inline: 'center', behavior: 'smooth' });
  });
})();
</script>
@endsection
