<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Lengkapi Data — ProEnergi</title>
<link rel="icon" type="image/png" href="{{ asset('img/propeople-icon.png') }}">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
@php
  $m = [
    'done'      => ['✓', 'Data Anda Telah Terkirim', 'Terima kasih. Data dan dokumen Anda sudah kami terima. Tim HRD akan memprosesnya dan menghubungi Anda jika ada yang perlu dilengkapi.'],
    'submitted' => ['✓', 'Data Sudah Pernah Dikirim', 'Link ini sudah digunakan. Jika ada yang perlu diperbaiki, hubungi tim HRD untuk dikirimkan link baru.'],
    'expired'   => ['!', 'Link Sudah Kedaluwarsa', 'Masa berlaku link ini telah habis. Silakan hubungi tim HRD untuk meminta link baru.'],
    'invalid'   => ['!', 'Link Tidak Valid', 'Link yang Anda buka tidak ditemukan atau sudah diganti. Silakan hubungi tim HRD untuk meminta link terbaru.'],
  ][$reason];
@endphp
<style>
  body { margin:0; font-family:'Inter',system-ui,sans-serif; color:#1b2638; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
    background:radial-gradient(900px 400px at 90% -10%, rgba(242,169,0,.2), transparent 60%), linear-gradient(135deg,#0b2447,#19376d); }
  .box { background:#fff; border-radius:20px; box-shadow:0 20px 60px rgba(0,0,0,.35); padding:44px 32px 36px; max-width:460px; width:100%; text-align:center; }
  .logo { height:30px; margin-bottom:22px; }
  .ico { width:76px; height:76px; border-radius:50%; margin:0 auto 18px; display:flex; align-items:center; justify-content:center; font-size:2.2rem; font-weight:800; color:#0b2447;
    background:linear-gradient(135deg,#f2a900,#ffc83d); box-shadow:0 10px 28px rgba(242,169,0,.45); }
  h1 { font-size:1.35rem; font-weight:800; color:#0b2447; margin:0 0 10px; }
  p { color:#64748b; font-size:.93rem; line-height:1.65; margin:0; }
</style>
</head>
<body>
  <div class="box">
    <img class="logo" src="{{ asset('img/logo-pe.png') }}" alt="ProEnergi" onerror="this.style.display='none'">
    <div class="ico">{{ $m[0] }}</div>
    <h1>{{ $m[1] }}</h1>
    <p>{{ $m[2] }}</p>
  </div>
</body>
</html>
