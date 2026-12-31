<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'ProPeople') }} - @yield('title')</title>
    <link rel="icon" type="image/png" href="{{ asset('img/propeople-icon.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="#0F2A4A">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ProPeople">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">

    <!-- Styles -->
    <link href="{{ asset('graindashboard/css/graindashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('css/propeople-blue.css') }}?v={{ @filemtime(public_path('css/propeople-blue.css')) }}" rel="stylesheet">
</head>
<body>
    <main class="main">

      <div class="content">
		@yield('content')
	  </div>
    </main>

	<script src="{{ asset('graindashboard/js/graindashboard.js') }}"></script>
	<script src="{{ asset('graindashboard/js/graindashboard.vendor.js') }}"></script>
	@yield('scripts')
</body>
</html>
