<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ __('Lengkapi Data Karyawan — ProEnergi') }}</title>
<link rel="icon" type="image/png" href="{{ asset('img/propeople-icon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="{{ asset('css/propeople-fonts.css') }}" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root { --navy:#0b2447; --navy2:#19376d; --navy3:#27498c; --accent:#f2a900; --accent2:#ffc83d; --text:#1b2638; --muted:#64748b; --line:#dbe3ee; --soft:#f4f7fb; --bg:#eef2f8; --danger:#d92d20; --ok:#12805c; --r:14px; }
  body { font-family:'IBM Plex Sans',system-ui,sans-serif; background:var(--bg); color:var(--text); line-height:1.5; -webkit-font-smoothing:antialiased; }
  .hero { color:#fff; text-align:center; padding:38px 20px 96px;
    background:var(--navy); }
  .logo { display:inline-flex; background:#fff; border-radius:14px; padding:10px 18px; margin-bottom:18px; box-shadow:0 8px 28px rgba(0,0,0,.25); }
  .logo img { height:32px; display:block; }
  .hero h1 { font-size:clamp(1.5rem,4.2vw,2.2rem); font-weight:800; letter-spacing:-.02em; }
  .hero p { max-width:560px; margin:10px auto 0; color:rgba(255,255,255,.8); font-size:.95rem; }
  .wrap { max-width:820px; margin:-60px auto 48px; padding:0 16px; position:relative; }
  .card { background:#fff; border-radius:var(--r); box-shadow:0 6px 28px rgba(11,36,71,.08); padding:26px; margin-bottom:16px; }
  .card h2 { font-size:1.05rem; font-weight:700; color:var(--navy); margin-bottom:4px; }
  .card .sub { color:var(--muted); font-size:.82rem; margin-bottom:16px; }
  .hello { border-left:5px solid var(--accent); }
  .grid { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; }
  .full { grid-column:1/-1; }
  label { display:block; font-size:.78rem; font-weight:600; color:#2c3a52; margin-bottom:5px; }
  label small { font-weight:400; color:var(--muted); }
  label.req::after { content:' *'; color:var(--danger); }
  input, select, textarea { width:100%; padding:11px 13px; border:1.5px solid var(--line); border-radius:10px; font:inherit; font-size:.92rem; color:var(--text); background:#fff; transition:border .15s, box-shadow .15s; }
  input:focus, select:focus { outline:none; border-color:var(--navy3); box-shadow:0 0 0 4px rgba(39,73,140,.14); }
  input[type=file] { padding:9px; background:var(--soft); }
  .err { color:var(--danger); font-size:.75rem; margin-top:4px; font-weight:500; }
  .alert { background:#fef3f2; border:1px solid #fecdca; color:#b42318; border-radius:12px; padding:13px 16px; font-size:.86rem; margin-bottom:16px; }
  .check { display:flex; gap:12px; align-items:flex-start; font-size:.88rem; background:var(--soft); border:1.5px solid var(--line); border-radius:12px; padding:14px 16px; cursor:pointer; }
  .check input { width:20px; height:20px; flex:none; margin-top:1px; accent-color:var(--navy2); padding:0; }
  .btn { border:0; border-radius:11px; padding:14px 22px; font:inherit; font-size:1rem; font-weight:700; cursor:pointer; width:100%; margin-top:16px;
    background:var(--navy); color:#fff; box-shadow:0 6px 18px rgba(11,36,71,.35); }
  .btn[disabled] { opacity:.65; cursor:wait; }
  .secure { font-size:.78rem; color:var(--muted); margin-top:12px; }
  @media (max-width:640px) { .grid { grid-template-columns:1fr; } .card { padding:20px 16px; } }
</style>
</head>
<body>
<header class="hero">
  <div class="logo"><img src="{{ asset('img/logo-pe.png') }}" alt="{{ __('ProEnergi') }}" onerror="this.parentNode.style.display='none'"></div>
  <h1>{{ __('Lengkapi Data Karyawan') }}</h1>
  <p>{{ __('Selamat bergabung! Mohon lengkapi data dan unggah dokumen berikut agar proses administrasi Anda dapat segera kami selesaikan.') }}</p>
</header>

<main class="wrap">
  <div class="card hello">
    <h2>{{ __('Halo, :name', ['name' => $employee->name]) }}</h2>
    <p class="sub" style="margin-bottom:0">{{ __('Link ini berlaku sampai') }} <strong>{{ $form->expires_at->translatedFormat('d F Y') }}</strong> {{ __('dan hanya bisa dikirim satu kali. Pastikan semua data sudah benar sebelum mengirim.') }}</p>
  </div>

  @if($errors->any())
    <div class="alert"><strong>{{ __('Formulir belum lengkap.') }}</strong> {{ __('Periksa kolom yang ditandai di bawah.') }}</div>
  @endif

  <form method="POST" action="{{ route('lengkapi.store', $form->token) }}" enctype="multipart/form-data" id="fuForm">
    @csrf

    @php
      $acc = $employee->bankAccounts->firstWhere('is_primary', true) ?? $employee->bankAccounts->first();
      $nssf = $employee->nssf;
      $v = fn ($k, $d = null) => old($k, $d);
      $in = function ($name, $label, $val = null, $o = []) use ($errors) {
        echo '<div class="'.($o['class'] ?? '').'"><label for="'.$name.'" class="'.(!empty($o['required']) ? 'req' : '').'">'.e($label).(!empty($o['hint']) ? ' <small>'.e($o['hint']).'</small>' : '').'</label>';
        echo '<input id="'.$name.'" name="'.$name.'" value="'.e(old($name, $val)).'"'.(!empty($o['inputmode']) ? ' inputmode="'.$o['inputmode'].'"' : '').(!empty($o['maxlength']) ? ' maxlength="'.$o['maxlength'].'"' : '').'>';
        if ($errors->has($name)) echo '<div class="err">'.e($errors->first($name)).'</div>';
        echo '</div>';
      };
    @endphp

    <div class="card">
      <h2>{{ __('Identitas') }}</h2>
      <p class="sub">{{ __('Sesuai KTP.') }}</p>
      <div class="grid">
        @php $in('ktp_number', 'No. KTP', $employee->ktp_number, ['required' => true, 'inputmode' => 'numeric', 'maxlength' => 16, 'hint' => '(16 digit)']); @endphp
        @php $in('npwp_number', 'NPWP', $employee->npwp_number, ['hint' => '(opsional)', 'inputmode' => 'numeric']); @endphp
        @php $in('sim_number', 'No. SIM', $employee->sim_number, ['hint' => '(jika ada)']); @endphp
        <div></div>
        @php $in('ktp_address', 'Alamat Sesuai KTP', $employee->ktp_address, ['required' => true, 'class' => 'full']); @endphp
        @php $in('ktp_city', 'Kota Sesuai KTP', $employee->ktp_city, ['required' => true]); @endphp
        <div></div>
        @php $in('domicile_address', 'Alamat Domisili', $employee->domicile_address, ['class' => 'full', 'hint' => '(kosongkan jika sama dengan KTP)']); @endphp
        @php $in('domicile_city', 'Kota Domisili', $employee->domicile_city); @endphp
      </div>
    </div>

    <div class="card">
      <h2>{{ __('Rekening Bank & BPJS') }}</h2>
      <p class="sub">{{ __('Untuk keperluan penggajian dan kepesertaan. Boleh dikosongkan jika belum ada.') }}</p>
      <div class="grid">
        <div>
          <label for="bank_id">{{ __('Bank') }}</label>
          <select id="bank_id" name="bank_id"><option value="">{{ __('-- Pilih --') }}</option>
            @foreach($banks as $b)<option value="{{ $b->id }}" {{ (string) old('bank_id', $acc?->bank_id) === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach
          </select>
        </div>
        @php $in('bank_account_number', 'No. Rekening', null, ['inputmode' => 'numeric']); @endphp
        @php $in('bank_account_holder', 'Nama Pemilik Rekening', $acc?->account_holder_name ?? $employee->name, ['class' => 'full']); @endphp
        @php $in('bpjs_health_number', 'No. BPJS Kesehatan', $nssf?->health_number); @endphp
        @php $in('bpjs_employment_number', 'No. BPJS Ketenagakerjaan', $nssf?->employment_number); @endphp
      </div>
    </div>

    <div class="card">
      <h2>{{ __('Upload Dokumen') }}</h2>
      <p class="sub">{{ __('PDF, JPG, atau PNG — maksimal 5 MB per file. Foto/scan harus jelas dan terbaca.') }}</p>
      <div class="grid">
        @foreach($docs as $field => [$type, $title, $required])
          <div>
            <label for="{{ $field }}" class="{{ $required ? 'req' : '' }}">{{ $title }}</label>
            <input type="file" id="{{ $field }}" name="{{ $field }}" accept=".pdf,.jpg,.jpeg,.png">
            @error($field)<div class="err">{{ $message }}</div>@enderror
          </div>
        @endforeach
        <div>
          <label for="photo">{{ __('Pas Foto') }} <small>{{ __('(JPG/PNG, maks 3 MB)') }}</small></label>
          <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png">
          @error('photo')<div class="err">{{ $message }}</div>@enderror
        </div>
      </div>
    </div>

    <div class="card">
      <label class="check">
        <input type="checkbox" name="declaration" value="1" {{ old('declaration') ? 'checked' : '' }}>
        <span>{{ __('Saya menyatakan bahwa data dan dokumen yang saya kirimkan adalah benar dan sah.') }}</span>
      </label>
      @error('declaration')<div class="err">{{ $message }}</div>@enderror
      <div class="secure">{{ __('🔒 Data Anda hanya digunakan untuk administrasi kepegawaian. No. KTP dan NPWP disimpan terenkripsi.') }}</div>
      <button type="submit" class="btn" id="fuBtn">{!! __('Kirim Data &amp; Dokumen ✓') !!}</button>
    </div>
  </form>
</main>
<script>
  document.getElementById('fuForm').addEventListener('submit', function () {
    var b = document.getElementById('fuBtn'); b.disabled = true; b.textContent = 'Mengirim…';
  });
</script>
</body>
</html>
