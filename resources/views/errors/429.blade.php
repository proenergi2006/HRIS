@extends('errors.layout')
@section('code', '429')
@section('svg')<circle cx="12" cy="12" r="9"/><path d="M12 7v5"/><path d="M12 16h.01"/>@endsection
@section('title', __('Terlalu Banyak Permintaan'))
@section('description', __('Anda melakukan terlalu banyak permintaan dalam waktu singkat. Tunggu satu menit lalu coba lagi.'))

