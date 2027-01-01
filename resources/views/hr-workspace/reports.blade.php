@extends('layouts.grain')
@section('title', __('Laporan Terjadwal'))

@section('content')
@include('components.notification')
<div class="mb-3">
  <a class="small" href="{{ route('hr.workspace') }}">&lsaquo; {{ __('Pusat Kerja HR') }}</a>
  <div class="h3 mb-0">{{ __('Laporan Terjadwal') }}</div>
  <small class="text-muted">{{ __('Excel dikirim otomatis lewat email sesuai jadwal. Butuh cron schedule:run dan pengaturan email server.') }}</small>
</div>
@if(in_array($mailDriver, ['log', 'array'], true))
  <div class="alert alert-warning small">{{ __('Email server belum diatur (MAIL_MAILER=:d). Laporan hanya ditulis ke log, belum terkirim ke kotak masuk. Tombol "Unduh" tetap bisa dipakai.', ['d' => $mailDriver]) }}</div>
@endif

<div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Buat jadwal baru') }}</div>
  <form method="POST" action="{{ route('hr.reports.store') }}" class="card-body">
    @csrf
    <div class="form-row">
      <div class="form-group col-md-4"><label class="small">{{ __('Nama jadwal') }}</label><input name="name" class="form-control form-control-sm" maxlength="120" required value="{{ old('name') }}" placeholder="{{ __('mis. Kontrak berakhir — mingguan') }}"></div>
      <div class="form-group col-md-4"><label class="small">{{ __('Laporan') }}</label><select name="report_key" class="form-control form-control-sm">@foreach($options as $k => $l)<option value="{{ $k }}" @selected(old('report_key') === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="form-group col-md-4"><label class="small">{{ __('Perusahaan') }}</label><select name="company_id" class="form-control form-control-sm"><option value="">{{ __('Semua perusahaan') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
    </div>
    <div class="form-row">
      <div class="form-group col-md-3"><label class="small">{{ __('Frekuensi') }}</label><select name="frequency" id="rpFreq" class="form-control form-control-sm"><option value="weekly">{{ __('Mingguan') }}</option><option value="monthly">{{ __('Bulanan') }}</option></select></div>
      <div class="form-group col-md-3"><label class="small" id="rpDayL">{{ __('Hari') }}</label>
        <select name="day" id="rpDay" class="form-control form-control-sm">@foreach($days as $n => $l)<option value="{{ $n }}">{{ __($l) }}</option>@endforeach</select></div>
      <div class="form-group col-md-6"><label class="small">{{ __('Email penerima (pisahkan dengan koma)') }}</label><input name="recipients" class="form-control form-control-sm" required value="{{ old('recipients') }}" placeholder="nama@perusahaan.co.id, hr@perusahaan.co.id">@error('recipients')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <button class="btn btn-primary btn-sm">{{ __('Simpan jadwal') }}</button>
  </form></div>

<div class="card"><div class="card-body p-0">
@if($reports->isEmpty())
  <div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada laporan terjadwal.') }}</div></div>
@else
  <div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Jadwal') }}</th><th>{{ __('Laporan') }}</th><th>{{ __('Kapan') }}</th><th>{{ __('Penerima') }}</th><th>{{ __('Terakhir') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($reports as $r)
      <tr class="{{ $r->is_active ? '' : 'text-muted' }}">
        <td class="align-middle"><strong>{{ $r->name }}</strong><div class="small">{{ $r->company?->name ?? __('Semua perusahaan') }}</div></td>
        <td class="align-middle small">{{ $options[$r->report_key] ?? $r->report_key }}</td>
        <td class="align-middle small">{{ $r->frequency === 'weekly' ? __('Setiap :d', ['d' => __($days[$r->day] ?? '')]) : __('Tanggal :n tiap bulan', ['n' => $r->day]) }} · 07:30</td>
        <td class="align-middle small">{{ implode(', ', $r->recipientList()) }}</td>
        <td class="align-middle small">{{ $r->last_sent_at?->format('d/m/Y H:i') ?? '—' }}<div class="text-muted">{{ $r->last_status }}</div></td>
        <td class="align-middle text-right text-nowrap">
          <a class="btn btn-xs btn-outline-secondary" href="{{ route('hr.reports.download', $r) }}">{{ __('Unduh') }}</a>
          <form method="POST" action="{{ route('hr.reports.run', $r) }}" class="d-inline">@csrf<button class="btn btn-xs btn-outline-primary">{{ __('Kirim sekarang') }}</button></form>
          <form method="POST" action="{{ route('hr.reports.toggle', $r) }}" class="d-inline">@csrf<button class="btn btn-xs btn-outline-secondary">{{ $r->is_active ? __('Jeda') : __('Aktifkan') }}</button></form>
          <form method="POST" action="{{ route('hr.reports.destroy', $r) }}" class="d-inline" onsubmit="return confirm('{{ __('Hapus jadwal ini?') }}')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">{{ __('Hapus') }}</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
</div></div>
@endsection

@section('scripts')
<script>
(function () {
  var f = document.getElementById('rpFreq'), d = document.getElementById('rpDay'), l = document.getElementById('rpDayL');
  var weekly = d.innerHTML;
  function sync() {
    if (f.value === 'monthly') { var o = ''; for (var i = 1; i <= 28; i++) o += '<option value="' + i + '">' + i + '</option>'; d.innerHTML = o; l.textContent = {!! json_encode(__('Tanggal')) !!}; }
    else { d.innerHTML = weekly; l.textContent = {!! json_encode(__('Hari')) !!}; }
  }
  f.addEventListener('change', sync);
})();
</script>
@endsection
