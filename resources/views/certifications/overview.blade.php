@extends('layouts.grain')
@section('title', __('Ikhtisar Sertifikasi'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Ikhtisar Sertifikasi') }}</div>
    <small class="text-muted">{{ __('Sertifikat dan lisensi karyawan aktif, terurut dari yang paling cepat kedaluwarsa.') }}</small>
  </div>
  <a class="btn btn-sm btn-outline-primary" href="{{ route('certifications.mine') }}">{{ __('Sertifikasi saya') }}</a>
</div>

<div class="pp-kpis mb-3">
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Total sertifikasi') }}</span><span class="pp-kpi-v">{{ $stats['total'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Segera habis (≤ 60 hari)') }}</span><span class="pp-kpi-v {{ $stats['expiring'] ? 'text-warning' : '' }}">{{ $stats['expiring'] }}</span></div>
  <div class="pp-kpi"><span class="pp-kpi-l">{{ __('Kedaluwarsa') }}</span><span class="pp-kpi-v {{ $stats['expired'] ? 'text-danger' : '' }}">{{ $stats['expired'] }}</span></div>
</div>

<form method="GET" class="d-flex flex-wrap mb-2" style="gap:.5rem">
  <select name="status" class="form-control form-control-sm" style="width:auto" onchange="this.form.submit()">
    <option value="attention" @selected($state === 'attention')>{{ __('Perlu perhatian (≤ 60 hari / lewat)') }}</option>
    <option value="expired" @selected($state === 'expired')>{{ __('Kedaluwarsa') }}</option>
    <option value="valid" @selected($state === 'valid')>{{ __('Masih berlaku') }}</option>
    <option value="all" @selected($state === 'all')>{{ __('Semua') }}</option>
  </select>
  <select name="kategori" class="form-control form-control-sm" style="width:auto" onchange="this.form.submit()">
    <option value="">{{ __('Semua kategori') }}</option>
    @foreach($categories as $k => $l)<option value="{{ $k }}" @selected($kategori === $k)>{{ __($l) }}</option>@endforeach
  </select>
  <input name="q" value="{{ $q }}" class="form-control form-control-sm" style="width:220px" placeholder="{{ __('Cari nama sertifikasi…') }}">
  <button class="btn btn-sm btn-outline-secondary">{{ __('Cari') }}</button>
</form>

<div class="card mb-3"><div class="card-body p-0">
@if($certs->isEmpty())
  <div class="pp-empty"><div class="pp-empty-title">{{ __('Tidak ada sertifikasi pada filter ini.') }}</div></div>
@else
  <div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Karyawan') }}</th><th>{{ __('Sertifikasi') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Berlaku s/d') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($certs as $c)
      @php $st = $c->state(); $cls = ['valid' => 'success', 'expiring' => 'warning', 'expired' => 'danger', 'none' => 'secondary'][$st]; @endphp
      <tr>
        <td class="align-middle">{{ $c->employee?->name }}</td>
        <td class="align-middle"><strong>{{ $c->name }}</strong><div class="small text-muted">{{ $c->issuer }}{{ $c->credential_no ? ' · ' . $c->credential_no : '' }}</div></td>
        <td class="align-middle small">{{ $c->categoryLabel() }}</td>
        <td class="align-middle small">{{ $c->expires_at?->format('d/m/Y') ?? '–' }}</td>
        <td class="align-middle"><span class="badge badge-{{ $cls }}">@if($st === 'expired'){{ __('Kedaluwarsa') }}@elseif($st === 'expiring'){{ __(':n hari lagi', ['n' => $c->daysLeft()]) }}@elseif($st === 'valid'){{ __('Berlaku') }}@else{{ __('Tanpa masa berlaku') }}@endif</span></td>
        <td class="align-middle text-right text-nowrap">
          @if($c->file_path)<a class="btn btn-xs btn-outline-secondary" href="{{ route('certifications.download', $c) }}">{{ __('Berkas') }}</a>@endif
          @if($canEdit)<form method="POST" action="{{ route('certifications.destroy', $c) }}" class="d-inline" onsubmit="return confirm('{{ __('Hapus sertifikasi ini?') }}')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">{{ __('Hapus') }}</button></form>@endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
</div></div>

@if($canEdit)
<div class="card"><div class="card-header font-weight-bold">{{ __('Tambah untuk karyawan') }}</div>
  <div class="card-body">@include('certifications._form', ['action' => route('certifications.store'), 'categories' => $categories, 'employees' => $employees])</div></div>
@endif
@endsection
