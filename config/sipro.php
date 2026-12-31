<?php

return [
    /*
     * Email penerima notifikasi laporan Whistleblower baru.
     * Isi di .env: WHISTLEBLOWER_NOTIFY_EMAIL=hrd@proenergi.co.id
     * Kosongkan untuk nonaktifkan notifikasi email.
     */
    'whistleblower_notify_email' => env('WHISTLEBLOWER_NOTIFY_EMAIL'),

    /*
     * Identitas perusahaan — dipakai di kop & footer PDF serta label rute
     * perjalanan dinas. Override lewat .env bila perlu.
     */
    'company' => [
        // Kode perusahaan utama — dipakai kop PDF untuk mengisi alamat/website
        // default bila kolom di tabel companies masih kosong, dan menentukan
        // logo default (public/img/logo-{code}.png).
        'code'      => env('COMPANY_CODE', 'proenergi'),
        'name'      => env('COMPANY_NAME', 'PT. PRO ENERGI'),
        'tagline'   => env('COMPANY_TAGLINE', 'Integrated Energy Solutions'),
        'address'   => env('COMPANY_ADDRESS', 'Jl. Energi Raya No. 1, Jakarta'),
        'website'   => env('COMPANY_WEBSITE', 'www.proenergi.co.id'),
        // Kota asal default perjalanan dinas (titik berangkat & kembali).
        'home_base' => env('COMPANY_HOME_BASE', 'Jakarta'),
    ],

    // Ringkasan SDM mingguan lewat email (Senin 07:30). Mati secara bawaan —
    // nyalakan dengan HR_DIGEST_ENABLED=true setelah MAIL_* di .env terkonfigurasi.
    'digest' => [
        'enabled' => (bool) env('HR_DIGEST_ENABLED', false),
        'roles'   => array_filter(array_map('trim', explode(',', (string) env('HR_DIGEST_ROLES', 'hr_manager,ceo,cfo')))),
    ],

    // Notifikasi ringkasan "Minggu saya" (Jumat 16:00) — hanya di bel notifikasi, tidak kirim email.
    'my_week' => [
        'enabled' => (bool) env('HR_MYWEEK_ENABLED', true),
    ],
];
