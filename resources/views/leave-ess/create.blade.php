@extends('layouts.grain')
@section('title', __('Ajukan Cuti / Izin'))

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('leave.mine.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>
<div class="h3 mb-4">{{ __('Ajukan Cuti / Izin') }}</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="{{ route('leave.mine.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-row">
        <div class="form-group col-md-4">
          <label>{{ __('Jenis Cuti/Izin') }} <span class="text-danger">*</span></label>
          <select name="leave_type_id" id="leave_type_id" class="form-control" required>
            <option value="">{{ __('— pilih —') }}</option>
            @foreach($leaveTypes as $t)
              <option value="{{ $t->id }}" data-remaining="{{ $balances[$t->id]->getRemaining() }}" @selected(old('leave_type_id') == $t->id)>{{ $t->name }}</option>
            @endforeach
          </select>
          <small class="form-text text-muted" id="balance-hint"></small>
        </div>
        <div class="form-group col-md-4">
          <label>{{ __('Tanggal Mulai') }} <span class="text-danger">*</span></label>
          <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}" required>
        </div>
        <div class="form-group col-md-4">
          <label>{{ __('Tanggal Selesai') }} <span class="text-danger">*</span></label>
          <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" required>
        </div>
      </div>
      <div class="form-group">
        <label>{{ __('Alasan') }}</label>
        <textarea name="reason" rows="3" class="form-control" placeholder="{{ __('Opsional, tapi disarankan diisi untuk mempercepat persetujuan') }}">{{ old('reason') }}</textarea>
      </div>
      <div class="form-group">
        <label>{{ __('Lampiran (opsional — mis. surat sakit/undangan)') }}</label>
        <input type="file" name="attachment" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
        <small class="form-text text-muted">{{ __('PDF/JPG/PNG, maks 5MB.') }}</small>
      </div>
      <div id="leavePreview" class="pp-lp" hidden></div>
      <div class="alert alert-secondary small">
        {{ __('Jumlah hari dihitung otomatis (hari kerja, Sabtu/Minggu tidak dihitung). Pengajuan akan melalui alur persetujuan atasan sesuai konfigurasi perusahaan.') }}
      </div>
      <button type="submit" class="btn btn-primary">{{ __('Kirim Pengajuan') }}</button>
    </form>
  </div>
</div>

@php
$lpI18n = ['days' => __('hari kerja dihitung'), 'after' => __('Sisa saldo setelah pengajuan'), 'short' => __('Saldo tidak cukup'), 'skip' => __('Tidak dihitung (libur)'), 'clash' => __('Rekan tim yang juga cuti di rentang ini'), 'more' => __('lainnya'), 'day' => __('hari')];
@endphp
<script>
(function () {
  var sel = document.getElementById('leave_type_id');
  var hint = document.getElementById('balance-hint');
  function update() {
    var opt = sel.options[sel.selectedIndex];
    var rem = opt ? opt.getAttribute('data-remaining') : null;
    hint.textContent = rem !== null && rem !== '' ? 'Sisa saldo: ' + rem + ' hari' : '';
  }
  sel.addEventListener('change', update);
  update();

  // Pratinjau live: hari kerja, sisa saldo sesudahnya, libur, bentrok dengan rekan.
  var box = document.getElementById('leavePreview');
  var sd = document.querySelector('[name=start_date]'), ed = document.querySelector('[name=end_date]');
  var I = {!! json_encode($lpI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var t;
  function preview() {
    clearTimeout(t);
    if (!sel.value || !sd.value || !ed.value || ed.value < sd.value) { box.hidden = true; return; }
    t = setTimeout(function () {
      fetch({!! json_encode(route('leave.mine.preview')) !!} + '?' + new URLSearchParams({ leave_type_id: sel.value, start_date: sd.value, end_date: ed.value }), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
          if (!j) { box.hidden = true; return; }
          var short = j.after < 0;
          var h = '<div class="pp-lp-main"><strong>' + j.days + '</strong> ' + esc(I.days) + '</div>' +
            '<div class="pp-lp-row ' + (short ? 'is-bad' : '') + '">' + esc(I.after) + ': <strong>' + j.after + ' ' + esc(I.day) + '</strong>' + (short ? ' — ' + esc(I.short) : '') + '</div>';
          if (j.holidays.length) h += '<div class="pp-lp-row">' + esc(I.skip) + ': ' + j.holidays.map(esc).join(', ') + '</div>';
          if (j.clash.length) h += '<div class="pp-lp-row is-warn">' + esc(I.clash) + ': ' + j.clash.map(esc).join(', ') + (j.clash_more ? ' +' + j.clash_more + ' ' + esc(I.more) : '') + '</div>';
          box.innerHTML = h; box.hidden = false;
        }).catch(function () { box.hidden = true; });
    }, 250);
  }
  [sel, sd, ed].forEach(function (el) { el.addEventListener('change', preview); });
  preview();
})();
</script>
@endsection
