@extends('layouts.grain')
@section('title', __('Unduh Data Saya'))

@section('content')
@include('components.notification')
<div class="mb-3"><div class="h3 mb-0">{{ __('Unduh Data Saya') }}</div></div>
<div class="card"><div class="card-body">
  <p>{{ __('Anda berhak memperoleh salinan data pribadi Anda yang kami simpan. Klik tombol di bawah untuk mengunduh satu file JSON berisi:') }}</p>
  <ul class="small">
    <li>{{ __('Profil dan data kepegawaian Anda') }}</li><li>{{ __('Riwayat dan saldo cuti') }}</li><li>{{ __('Absensi 12 bulan terakhir') }}</li><li>{{ __('Ringkasan slip gaji yang sudah terbit') }}</li><li>{{ __('Apresiasi yang Anda terima dan daftar dokumen') }}</li>
  </ul>
  <div class="alert alert-warning small">{{ __('File ini berisi data pribadi (termasuk KTP/NPWP bila ada). Simpan di tempat aman dan jangan dibagikan.') }}</div>
  <a href="{{ route('account.data.download') }}" class="btn btn-primary">{{ __('Unduh data saya') }}</a>
  <div class="small text-muted mt-3">{{ __('Permintaan koreksi atau penghapusan data diajukan melalui HR.') }}</div>
</div></div>
@endsection
