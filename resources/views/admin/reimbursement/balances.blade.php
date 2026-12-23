@extends('layouts.grain')
@section('title', 'Kelola Saldo Medical')


@section('content')
<style>
  .sm-stat { border:0; border-left:4px solid #1f2d4d; }
  .sm-stat .lbl { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; }
  .sm-stat .val { font-size:1.35rem; font-weight:700; color:#1f2d4d; }
  .sm-avatar { width:34px; height:34px; border-radius:50%; background:#e8ecf4; color:#1f2d4d; font-weight:700;
               font-size:.78rem; display:inline-flex; align-items:center; justify-content:center; flex:none; }
  .sm-table td { vertical-align:middle; }
  .sm-bar { height:6px; border-radius:3px; background:#e5e7eb; overflow:hidden; min-width:90px; }
  .sm-bar > span { display:block; height:100%; background:#1f2d4d; }
  .sm-bar.warn > span { background:#c2410c; }
  tr.sm-changed { background:#fff8e1; }
  tr.sm-changed .sm-input { border-color:#f59e0b; }
  .sm-pager .page-link { color:#1f2d4d; cursor:pointer; }
  .sm-pager .page-item.active .page-link { background:#1f2d4d; border-color:#1f2d4d; color:#fff; }
  .sm-pager .page-item.disabled .page-link { color:#9ca3af; cursor:default; }
  .sm-sticky { position:sticky; bottom:0; z-index:5; background:#fff; border-top:1px solid #e5e7eb; }
</style>
@include('components.notification')

@php
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $totAwal = $balances->sum('initial_balance');
  $totPakai = $balances->sum('used_balance');
  $totSisa = $balances->sum(fn ($b) => $b->remaining_balance);
  $sudahAda = $users->filter(fn ($u) => isset($balances[$u->id]))->count();
@endphp

<div class="mb-3 d-flex justify-content-between align-items-center">
  <div>
    <div class="h3 mb-0">Kelola Saldo Medical</div>
    <small class="text-muted">Atur plafon medical per karyawan untuk tahun {{ $year }}.</small>
  </div>
  <a href="{{ route('reimbursement.admin.index') }}" class="btn btn-outline-secondary btn-sm">
    <i class="gd-angle-left mr-1"></i> Kembali
  </a>
</div>

{{-- Ringkasan --}}
<div class="row mb-3">
  <div class="col-6 col-lg-3 mb-2"><div class="card sm-stat h-100"><div class="card-body py-3">
    <div class="lbl">Karyawan</div><div class="val">{{ $users->count() }}</div>
    <small class="text-muted">{{ $sudahAda }} sudah punya saldo</small></div></div></div>
  <div class="col-6 col-lg-3 mb-2"><div class="card sm-stat h-100"><div class="card-body py-3">
    <div class="lbl">Total Saldo Awal</div><div class="val">{{ $rp($totAwal) }}</div></div></div></div>
  <div class="col-6 col-lg-3 mb-2"><div class="card sm-stat h-100"><div class="card-body py-3">
    <div class="lbl">Total Terpakai</div><div class="val">{{ $rp($totPakai) }}</div></div></div></div>
  <div class="col-6 col-lg-3 mb-2"><div class="card sm-stat h-100"><div class="card-body py-3">
    <div class="lbl">Total Sisa</div><div class="val">{{ $rp($totSisa) }}</div></div></div></div>
</div>

<form method="POST" action="{{ route('reimbursement.admin.balances.upsert') }}" id="smForm">
@csrf
<input type="hidden" name="year" value="{{ $year }}">

<div class="card">
  {{-- Toolbar --}}
  <div class="card-header bg-white">
    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
      <div class="input-group input-group-sm" style="max-width:280px">
        <input type="text" id="smSearch" class="form-control" placeholder="Cari nama / email / PT...">
      </div>
      <select id="smFilter" class="form-control form-control-sm" style="width:auto">
        <option value="">Semua status</option>
        <option value="none">Belum ada saldo</option>
        <option value="has">Sudah ada saldo</option>
        <option value="low">Sisa habis / &lt; 20%</option>
        <option value="changed">Belum disimpan</option>
      </select>
      <select id="smSize" class="form-control form-control-sm" style="width:auto">
        <option value="10">10 / halaman</option>
        <option value="25" selected>25 / halaman</option>
        <option value="50">50 / halaman</option>
        <option value="100">100 / halaman</option>
      </select>
      <div class="ml-auto d-flex align-items-center" style="gap:.5rem">
        <label class="mb-0 small font-weight-bold text-muted">Tahun</label>
        <select id="smYear" class="form-control form-control-sm" style="width:auto">
          @for($y = now()->year + 1; $y >= 2024; $y--)
            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endfor
        </select>
      </div>
    </div>

    <div class="d-flex flex-wrap align-items-center mt-3 p-2 rounded" style="gap:.5rem;background:#f3f5f9">
      <span class="small font-weight-bold" style="color:#1f2d4d">Isi massal</span>
      <span class="small text-muted">Terapkan satu nominal ke semua karyawan yang sedang terfilter:</span>
      <input type="text" id="smBulk" data-rupiah class="form-control form-control-sm text-right" style="width:170px" placeholder="mis. 5.000.000">
      <button type="button" id="smBulkBtn" class="btn btn-sm btn-outline-primary">Terapkan</button>
    </div>
    <small class="text-muted d-block mt-2">
      Pindah halaman, cari, atau filter <b>tidak menghapus</b> isian Anda — semua perubahan baru tersimpan saat menekan
      <b>Simpan Semua Saldo</b>. Baris kuning = belum disimpan.
    </small>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover mb-0 sm-table" id="smTable">
      <thead class="thead-light">
        <tr>
          <th style="width:48px">#</th>
          <th>Karyawan</th>
          <th>PT</th>
          <th class="text-right" style="width:180px">Saldo Awal (Rp)</th>
          <th class="text-right" style="width:140px">Terpakai</th>
          <th class="text-right" style="width:140px">Sisa</th>
          <th style="width:120px">Pemakaian</th>
        </tr>
      </thead>
      <tbody>
      @foreach($users as $u)
        @php
          $bal = $balances[$u->id] ?? null;
          $init = (int) ($bal?->initial_balance ?? 0);
          $used = (int) ($bal?->used_balance ?? 0);
          $pct = $init > 0 ? min(100, round($used / $init * 100)) : 0;
          $low = $bal && $init > 0 && ($init - $used) <= $init * 0.2;
          $pt = $u->employee?->company?->name ?? '—';
          $ini = collect(preg_split('/\s+/', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        @endphp
        <tr data-q="{{ mb_strtolower($u->name . ' ' . $u->email . ' ' . $pt) }}"
            data-has="{{ $bal ? 1 : 0 }}" data-low="{{ $low || ($bal && $init > 0 && $init - $used <= 0) ? 1 : 0 }}"
            data-orig="{{ $init }}">
          <td class="text-muted small row-no"></td>
          <td>
            <div class="d-flex align-items-center">
              <span class="sm-avatar mr-2">{{ $ini }}</span>
              <div>
                <div class="font-weight-bold">{{ $u->name }}</div>
                <div class="text-muted small">{{ $u->email }}</div>
              </div>
            </div>
          </td>
          <td class="small">{{ $pt }}</td>
          <td class="text-right">
            <input type="hidden" name="balances[{{ $loop->index }}][user_id]" value="{{ $u->id }}">
            <input type="number" data-rupiah name="balances[{{ $loop->index }}][initial_balance]"
                   class="form-control form-control-sm text-right sm-input"
                   value="{{ $init }}" min="0" step="1000" required>
          </td>
          <td class="text-right {{ $used > 0 ? 'text-danger' : 'text-muted' }}">
            {{ $bal ? $rp($used) : '-' }}
          </td>
          <td class="text-right font-weight-bold {{ $bal && $bal->remaining_balance > 0 ? 'text-success' : 'text-muted' }}">
            {{ $bal ? $rp($bal->remaining_balance) : '-' }}
          </td>
          <td>
            @if($bal && $init > 0)
              <div class="sm-bar {{ $low ? 'warn' : '' }}"><span style="width:{{ $pct }}%"></span></div>
              <div class="small text-muted">{{ $pct }}%</div>
            @else
              <span class="small text-muted">Belum diatur</span>
            @endif
          </td>
        </tr>
      @endforeach
        <tr id="smEmpty" style="display:none"><td colspan="7" class="text-center text-muted py-4">Tidak ada karyawan yang cocok.</td></tr>
      </tbody>
    </table>
    </div>
  </div>

  <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap:.5rem">
    <small class="text-muted" id="smInfo"></small>
    <nav><ul class="pagination pagination-sm mb-0 sm-pager" id="smPager"></ul></nav>
  </div>

  <div class="card-footer sm-sticky d-flex flex-wrap align-items-center" style="gap:.75rem">
    <button type="submit" class="btn btn-primary">
      <i class="gd-save mr-1"></i> Simpan Semua Saldo
    </button>
    <span class="badge badge-warning" id="smDirty" style="display:none"></span>
    <small class="text-muted">Perubahan saldo tidak mempengaruhi pengajuan yang sudah disetujui.</small>
  </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('#smTable tbody tr[data-q]'));
  var $ = function (id) { return document.getElementById(id); };
  var page = 1;

  function num(v) { return parseInt(String(v || '').replace(/[^\d]/g, ''), 10) || 0; }
  function isChanged(tr) { return num(tr.querySelector('.sm-input').value) !== parseInt(tr.dataset.orig, 10); }

  function matches(tr) {
    var q = $('smSearch').value.trim().toLowerCase();
    if (q && tr.dataset.q.indexOf(q) === -1) return false;
    switch ($('smFilter').value) {
      case 'none': return tr.dataset.has === '0';
      case 'has': return tr.dataset.has === '1';
      case 'low': return tr.dataset.low === '1';
      case 'changed': return isChanged(tr);
    }
    return true;
  }

  function render() {
    var size = parseInt($('smSize').value, 10);
    var vis = rows.filter(matches);
    var pages = Math.max(1, Math.ceil(vis.length / size));
    if (page > pages) page = pages;
    rows.forEach(function (tr) { tr.style.display = 'none'; });
    var start = (page - 1) * size;
    vis.slice(start, start + size).forEach(function (tr, i) {
      tr.style.display = '';
      tr.querySelector('.row-no').textContent = start + i + 1;
    });
    $('smEmpty').style.display = vis.length ? 'none' : '';
    $('smInfo').textContent = vis.length
      ? 'Menampilkan ' + (start + 1) + '–' + Math.min(start + size, vis.length) + ' dari ' + vis.length + ' karyawan'
      : '0 karyawan';

    var html = '', add = function (label, p, dis, act) {
      html += '<li class="page-item' + (dis ? ' disabled' : '') + (act ? ' active' : '') + '"><a class="page-link" data-p="' + p + '">' + label + '</a></li>';
    };
    add('&laquo;', page - 1, page === 1);
    var from = Math.max(1, page - 2), to = Math.min(pages, page + 2);
    if (from > 1) { add('1', 1); if (from > 2) add('…', page, true); }
    for (var p = from; p <= to; p++) add(p, p, false, p === page);
    if (to < pages) { if (to < pages - 1) add('…', page, true); add(pages, pages); }
    add('&raquo;', page + 1, page === pages);
    $('smPager').innerHTML = html;
  }

  function markDirty() {
    var n = 0;
    rows.forEach(function (tr) {
      var c = isChanged(tr);
      tr.classList.toggle('sm-changed', c);
      if (c) n++;
    });
    $('smDirty').style.display = n ? '' : 'none';
    $('smDirty').textContent = n + ' baris belum disimpan';
    return n;
  }

  $('smPager').addEventListener('click', function (e) {
    var a = e.target.closest('a[data-p]');
    if (!a || a.parentNode.classList.contains('disabled')) return;
    page = parseInt(a.dataset.p, 10);
    render();
    $('smTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  ['smSearch', 'smFilter', 'smSize'].forEach(function (id) {
    $(id).addEventListener(id === 'smSearch' ? 'input' : 'change', function () { page = 1; render(); });
  });
  document.querySelectorAll('.sm-input').forEach(function (inp) {
    inp.addEventListener('input', function () {
      inp.closest('tr').classList.toggle('sm-changed', isChanged(inp.closest('tr')));
      markDirty();
    });
  });

  $('smBulkBtn').addEventListener('click', function () {
    var v = num($('smBulk').value);
    var target = rows.filter(matches);
    if (!target.length) return;
    if (!confirm('Isi saldo awal Rp ' + v.toLocaleString('id-ID') + ' untuk ' + target.length + ' karyawan yang sedang terfilter (semua halaman)?')) return;
    target.forEach(function (tr) {
      var inp = tr.querySelector('.sm-input');
      inp.value = String(v).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
    markDirty(); render();
  });

  // Ganti tahun = muat ulang halaman; konfirmasi bila ada isian belum disimpan.
  $('smYear').addEventListener('change', function () {
    if (markDirty() && !confirm('Ada perubahan yang belum disimpan. Pindah tahun dan buang perubahan?')) {
      this.value = '{{ $year }}'; return;
    }
    window.location = '{{ route('reimbursement.admin.balances') }}?year=' + this.value;
  });
  window.addEventListener('beforeunload', function (e) {
    if (window.__smSubmitting || !markDirty()) return;
    e.preventDefault(); e.returnValue = '';
  });
  $('smForm').addEventListener('submit', function () { window.__smSubmitting = true; });

  markDirty(); render();
});
</script>
@endsection
