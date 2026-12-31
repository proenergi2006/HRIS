@extends('errors.layout')
@section('code', '419')
@section('svg')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@endsection
@section('title', __('Sesi Berakhir'))
@section('description', __('Halaman ini sudah terlalu lama terbuka sehingga sesi keamanannya kedaluwarsa. Muat ulang halaman lalu ulangi aksi Anda.'))
@section('primary')<a href="javascript:location.reload()" class="btn">{{ __('Muat Ulang') }}</a>@endsection
