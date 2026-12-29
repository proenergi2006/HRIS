@extends('layouts.grain')
@section('title', __('Kelola Saldo Medical'))

@section('content')
<style>
  .sm-num { font-variant-numeric: tabular-nums; }
  .sm-table td, .sm-table th { vertical-align:middle; padding-top:.35rem; padding-bottom:.35rem; }
  .sm-table .sm-input { max-width:170px; margin-left:auto; }
  tr.sm-changed { background:#fff8e1; }
  .sm-pager .page-link { color:#1f2d4d; cursor:pointer; }
  .sm-pager .page-item.active .page-link { background:#1f2d4d; border-color:#1f2d4d; color:#fff; }
  .sm-pager .page-item.disabled .page-link { color:#6b7280; cursor:default; }
  .sm-sticky { position:sticky; bottom:0; z-index:5; background:#fff; border-top:1px solid #e5e7eb; }
  .sm-summary { color:#374151; }
  .sm-summary b { color:#1f2d4d; }
</style>
@include('components.notification')

@php
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $shown = $users->pluck('id');
  $bals = $balances->filter(fn ($b) => $shown->contains($b->user_id));
  $totAwal = $bals->sum('initial_balance');
  $totPakai = $bals->sum('used_balance');
  $totSisa = $bals->sum(fn ($b) => $b->remaining_balance);
  $sudahAda = $users->filter(fn ($u) => isset($balances[$u->id]))->count();
@endphp

<div class="mb-3 d-flex justify-content-between align-items-center">
  <div>
    <h1 class="h3 mb-0">{{ __('Kelola Saldo Medical') }}</h1>
    <small class="text-muted">{{ __('Atur plafon medical per karyawan untuk tahun :year.', ['year' => $year]) }}</small>
  </div>
  <a href="{{ route('reimbursement.admin.index') }}" class="btn btn-outline-secondary btn-sm">
    <i class="gd-angle-left mr-1"></i> {{ __('Kembali') }}
  </a>
</div>

<form method="POST" action="{{ route('reimbursement.admin.balances.upsert') }}" id="smForm">
@csrf
<input type="hidden" name="year" value="{{ $year }}">

<div class="card">
  <div class="card-header bg-white">
    <p class="sm-summary small mb-2 sm-num">
      <b>{{ $users->count() }}</b> {{ __('karyawan,') }} <b>{{ $sudahAda }}</b> {{ __('sudah punya saldo · Saldo awal') }} <b>{{ $rp($totAwal) }}</b> {{ __('· Terpakai') }} <b>{{ $rp($totPakai) }}</b> {{ __('· Sisa') }} <b>{{ $rp($totSisa) }}</b>
    </p>

    {{-- Satu baris toolbar: cari, filter, isi massal, tahun --}}
    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
      <input type="text" id="smSearch" class="form-control form-control-sm" style="width:230px"
             placeholder="{{ __('Cari nama / email / PT...') }}" aria-label="{{ __('Cari karyawan') }}">
      <select id="smFilter" class="form-control form-control-sm" style="width:auto" aria-label="{{ __('Filter status') }}">
        <option value="">{{ __('Semua status') }}</option>
        <option value="none">{{ __('Belum ada saldo') }}</option>
        <option value="has">{{ __('Sudah ada saldo') }}</option>
        <option value="low">{!! __('Sisa habis / &lt; 20%') !!}</option>
        <option value="changed">{{ __('Belum disimpan') }}</option>
      </select>
      <select id="smSize" class="form-control form-control-sm" style="width:auto" aria-label="{{ __('Baris per halaman') }}">
        <option value="10">{{ __('10 / halaman') }}</option>
        <option value="25" selected>{{ __('25 / halaman') }}</option>
        <option value="50">{{ __('50 / halaman') }}</option>
        <option value="100">{{ __('100 / halaman') }}</option>
      </select>

      <span class="text-muted px-1" aria-hidden="true">|</span>

      <input type="text" id="smBulk" data-rupiah class="form-control form-control-sm text-right" style="width:140px"
             placeholder="{{ __('Nominal sama') }}" aria-label="{{ __('Nominal untuk isi massal') }}">
      <button type="button" id="smBulkBtn" class="btn btn-sm btn-outline-primary"
              title="{{ __('Isi baris yang sedang terfilter (semua halaman)') }}">{{ __('Isi massal') }}</button>
      <label class="mb-0 small text-muted" title="{{ __('Kalau dicentang, baris yang sudah punya saldo juga ditimpa') }}">
        <input type="checkbox" id="smBulkOver"> {{ __('timpa yang sudah terisi') }}
      </label>

      <div class="ml-auto d-flex align-items-center" style="gap:.5rem">
        <a href="{{ route('reimbursement.admin.balances', ['year' => $year, 'semua' => $semua ? 0 : 1]) }}"
           class="small text-muted" id="smAllLink">{{ $semua ? __('Hanya karyawan') : __('Tampilkan semua akun') }}</a>
        <label for="smYear" class="mb-0 small font-weight-bold text-muted">{{ __('Tahun') }}</label>
        <select id="smYear" class="form-control form-control-sm" style="width:auto">
          @for($y = now()->year + 1; $y >= 2024; $y--)
            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endfor
        </select>
      </div>
    </div>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover table-sm mb-0 sm-table" id="smTable">
      <thead class="thead-light">
        <tr>
          <th style="width:44px">#</th>
          <th>{{ __('Karyawan') }}</th>
          <th>{{ __('PT') }}</th>
          <th class="text-right" style="width:190px">{{ __('Saldo Awal (Rp)') }}</th>
          <th class="text-right" style="width:140px">{{ __('Terpakai') }}</th>
          <th class="text-right" style="width:170px">{{ __('Sisa') }}</th>
        </tr>
      </thead>
      <tbody>
      @foreach($users as $u)
        @php
          $bal = $balances[$u->id] ?? null;
          $init = (int) ($bal?->initial_balance ?? 0);
          $used = (int) ($bal?->used_balance ?? 0);
          $sisa = $bal ? $bal->remaining_balance : 0;
          $low = $bal && $init > 0 && $sisa <= $init * 0.2;
          $pt = $u->employee?->company?->name ?? '—';
        @endphp
        <tr data-q="{{ mb_strtolower($u->name . ' ' . $u->email . ' ' . $pt) }}"
            data-has="{{ $bal ? 1 : 0 }}" data-low="{{ $low ? 1 : 0 }}" data-orig="{{ $init }}">
          <td class="text-muted small row-no"></td>
          <td title="{{ $u->email }}">{{ $u->name }}</td>
          <td class="small">{{ $pt }}</td>
          <td class="text-right">
            <input type="hidden" name="balances[{{ $loop->index }}][user_id]" value="{{ $u->id }}">
            <input type="number" data-rupiah name="balances[{{ $loop->index }}][initial_balance]"
                   class="form-control form-control-sm text-right sm-input sm-num"
                   value="{{ $init }}" min="0" step="1000"
                   aria-label="Saldo awal {{ $u->name }}">
          </td>
          <td class="text-right sm-num {{ $used > 0 ? '' : 'text-muted' }}">{{ $bal ? $rp($used) : '-' }}</td>
          <td class="text-right sm-num {{ $bal ? 'font-weight-bold' : 'text-muted' }}">
            {{ $bal ? $rp($sisa) : '-' }}
            @if($low)<span class="small font-weight-normal text-muted">· {{ $sisa > 0 ? 'menipis' : 'habis' }}</span>@endif
          </td>
        </tr>
      @endforeach
        <tr id="smEmpty" style="display:none"><td colspan="6" class="text-center text-muted py-4">{{ __('Tidak ada karyawan yang cocok.') }}</td></tr>
      </tbody>
    </table>
    </div>
  </div>

  <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap:.5rem">
    <small class="text-muted" id="smInfo"></small>
    <nav aria-label="{{ __('Halaman') }}"><ul class="pagination pagination-sm mb-0 sm-pager" id="smPager"></ul></nav>
  </div>

  <div class="card-footer sm-sticky d-flex flex-wrap align-items-center" style="gap:.75rem">
    <button type="submit" class="btn btn-primary">
      <i class="gd-save mr-1"></i> {{ __('Simpan Semua Saldo') }}
    </button>
    <button type="button" id="smReset" class="btn btn-outline-secondary" style="display:none">{{ __('Batalkan perubahan') }}</button>
    <span class="small" id="smDirty" style="display:none"></span>
    <small class="text-muted ml-auto">{{ __('Perubahan saldo tidak mempengaruhi pengajuan yang sudah disetujui.') }}</small>
  </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('#smTable tbody tr[data-q]'));
  var $ = function (id) { return document.getElementById(id); };
  var page = 1;

  function num(v) { return parseInt(String(v || '').replace(/[^\d]/g, ''), 10) || 0; }
  function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function inp(tr) { return tr.querySelector('.sm-input'); }
  function orig(tr) { return parseInt(tr.dataset.orig, 10); }
  function isChanged(tr) { return num(inp(tr).value) !== orig(tr); }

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

  function visibleRows() {
    var size = parseInt($('smSize').value, 10), vis = rows.filter(matches), start = (page - 1) * size;
    return vis.slice(start, start + size);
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
      ? @json(__('Menampilkan')) + ' ' + (start + 1) + '–' + Math.min(start + size, vis.length) + ' ' + @json(__('dari')) + ' ' + vis.length + ' ' + @json(__('karyawan'))
      : '0 ' + @json(__('karyawan'));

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
    $('smReset').style.display = n ? '' : 'none';
    $('smDirty').textContent = n + ' baris belum disimpan. Perubahan baru tersimpan setelah menekan Simpan.';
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

  rows.forEach(function (tr) {
    var el = inp(tr);
    el.addEventListener('input', markDirty);
    // Kolom dikosongkan lalu ditinggal: kembalikan ke nilai awal (bukan 0, bukan form tertolak diam-diam).
    el.addEventListener('blur', function () { if (el.value.trim() === '') { el.value = fmt(orig(tr)); markDirty(); } });
    // Enter / panah bawah-atas pindah antar baris; Enter tidak lagi menyimpan seluruh form.
    el.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
      e.preventDefault();
      var list = visibleRows(), i = list.indexOf(tr), step = e.key === 'ArrowUp' ? -1 : 1, next = list[i + step];
      if (!next) {
        var pages = Math.ceil(rows.filter(matches).length / parseInt($('smSize').value, 10));
        if (step === 1 && page < pages) { page++; render(); next = visibleRows()[0]; }
        else if (step === -1 && page > 1) { page--; render(); var l = visibleRows(); next = l[l.length - 1]; }
      }
      if (next) { inp(next).focus(); inp(next).select(); }
    });
  });

  $('smBulkBtn').addEventListener('click', function () {
    var v = num($('smBulk').value);
    if (!v) { $('smBulk').focus(); return; }
    var over = $('smBulkOver').checked;
    var target = rows.filter(matches);
    var skip = over ? 0 : target.filter(function (tr) { return num(inp(tr).value) > 0; }).length;
    var fill = target.length - skip;
    var overwritten = over ? target.filter(function (tr) { return num(inp(tr).value) > 0; }).length : 0;
    if (!fill) { alert(@json(__('Tidak ada baris kosong untuk diisi. Centang "timpa yang sudah terisi" bila ingin menimpa.'))); return; }
    if (!confirm('Isi Rp ' + fmt(v) + ' untuk ' + fill + ' karyawan (semua halaman yang terfilter)?'
        + (skip ? '\n' + skip + ' yang sudah punya saldo dilewati.' : '')
        + (overwritten ? '\n' + overwritten + ' saldo yang sudah ada akan DITIMPA.' : '')
        + '\n\nMasih bisa dibatalkan lewat "Batalkan perubahan" sebelum menyimpan.')) return;
    target.forEach(function (tr) {
      if (!over && num(inp(tr).value) > 0) return;
      inp(tr).value = fmt(v);
    });
    markDirty(); render();
  });

  $('smReset').addEventListener('click', function () {
    if (!confirm(@json(__('Kembalikan semua isian yang belum disimpan ke nilai awal?')))) return;
    rows.forEach(function (tr) { inp(tr).value = fmt(orig(tr)); });
    markDirty(); render();
  });

  var base = '{{ route('reimbursement.admin.balances') }}';
  $('smYear').addEventListener('change', function () {
    if (markDirty() && !confirm(@json(__('Ada perubahan yang belum disimpan. Pindah tahun dan buang perubahan?')))) {
      this.value = '{{ $year }}'; return;
    }
    window.location = base + '?year=' + this.value + '&semua={{ $semua ? 1 : 0 }}';
  });
  $('smAllLink').addEventListener('click', function (e) {
    if (markDirty() && !confirm(@json(__('Ada perubahan yang belum disimpan. Lanjut dan buang perubahan?')))) e.preventDefault();
  });

  window.addEventListener('beforeunload', function (e) {
    if (window.__smSubmitting || !markDirty()) return;
    e.preventDefault(); e.returnValue = '';
  });
  $('smForm').addEventListener('submit', function () {
    // Pengaman terakhir: kolom kosong di halaman lain dikembalikan ke nilai awal, supaya submit tidak tertolak diam-diam.
    rows.forEach(function (tr) { if (inp(tr).value.trim() === '') inp(tr).value = fmt(orig(tr)); });
    window.__smSubmitting = true;
  });

  markDirty(); render();
});
</script>
@endsection
