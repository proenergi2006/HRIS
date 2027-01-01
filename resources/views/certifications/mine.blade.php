@extends('layouts.grain')
@section('title', __('Sertifikasi Saya'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div>
    <div class="h3 mb-0">{{ __('Sertifikasi Saya') }}</div>
    <small class="text-muted">{{ __('Catat sertifikat dan lisensi Anda. Anda akan diingatkan sebelum masa berlakunya habis.') }}</small>
  </div>
  @if($isHr)<a class="btn btn-sm btn-outline-primary" href="{{ route('certifications.overview') }}">{{ __('Ikhtisar sertifikasi (HR)') }}</a>@endif
</div>

<div class="card mb-3"><div class="card-header font-weight-bold">{{ __('Tambah sertifikasi') }}</div>
  <div class="card-body">@include('certifications._form', ['action' => route('certifications.store'), 'categories' => $categories])</div></div>

<div class="card"><div class="card-body p-0">
@if($certs->isEmpty())
  <div class="pp-empty"><div class="pp-empty-title">{{ __('Belum ada sertifikasi.') }}</div><div class="pp-empty-sub">{{ __('Tambahkan sertifikat K3, profesi, atau MCU Anda di atas.') }}</div></div>
@else
  <div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>{{ __('Sertifikasi') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Berlaku s/d') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($certs as $c)
      @php $st = $c->state(); $cls = ['valid' => 'success', 'expiring' => 'warning', 'expired' => 'danger', 'none' => 'secondary'][$st]; @endphp
      <tr>
        <td class="align-middle"><strong>{{ $c->name }}</strong><div class="small text-muted">{{ $c->issuer }}{{ $c->credential_no ? ' · ' . $c->credential_no : '' }}</div></td>
        <td class="align-middle small">{{ $c->categoryLabel() }}</td>
        <td class="align-middle small">{{ $c->expires_at?->format('d/m/Y') ?? '–' }}</td>
        <td class="align-middle"><span class="badge badge-{{ $cls }}">@if($st === 'expired'){{ __('Kedaluwarsa') }}@elseif($st === 'expiring'){{ __(':n hari lagi', ['n' => $c->daysLeft()]) }}@elseif($st === 'valid'){{ __('Berlaku') }}@else{{ __('Tanpa masa berlaku') }}@endif</span></td>
        <td class="align-middle text-right text-nowrap">
          @if($c->file_path)<a class="btn btn-xs btn-outline-secondary" href="{{ route('certifications.download', $c) }}">{{ __('Berkas') }}</a>@endif
          <details class="d-inline-block text-left"><summary class="btn btn-xs btn-outline-secondary">{{ __('Ubah') }}</summary>
            <div class="p-2 border rounded bg-white" style="min-width:620px;position:absolute;right:1rem;z-index:5">@include('certifications._form', ['action' => route('certifications.update', $c), 'categories' => $categories, 'cert' => $c])</div></details>
          <form method="POST" action="{{ route('certifications.destroy', $c) }}" class="d-inline" onsubmit="return confirm('{{ __('Hapus sertifikasi ini?') }}')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">{{ __('Hapus') }}</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
</div></div>
@endsection
