# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Staf HR/GA dan karyawan ProEnergi (beberapa PT: ProEnergi, Tridaya Selaras, Pinnafore). Dipakai untuk pekerjaan harian: kelola data karyawan, absensi, cuti/izin, reimbursement, penggajian, rekrutmen, aset GA. Karyawan memakai layanan mandiri (slip gaji, cuti, lembur, klaim).

## Product Purpose

SIPRO (ProPeople) adalah aplikasi internal HR/GA, bukan landing page. Menggantikan JPayroll dan proses manual untuk absensi hingga penggajian. Sukses = HR menyelesaikan pekerjaan harian lebih cepat dan karyawan bisa mengurus keperluannya sendiri.

## Capabilities and Constraints

- Stack yang sudah ada: Laravel (Blade) dengan tema Grain Dashboard; pertahankan warna brand dan komponen yang sudah ada di kode.
- Prioritas desain: cepat dibaca, tabel padat, form jelas, konsisten antar halaman.
- Hindari: gradient, glassmorphism, card di dalam card, animasi dekoratif yang tidak membantu pekerjaan.
- Arah visual (dipilih 29 Des 2026): korporat elegan, navy dan putih, banyak ruang kosong; judul serif, isi sans bersih (bukan Inter); satu aksen, warna status hanya untuk status.
- Gerak halus dan bermakna diizinkan: transisi antar halaman, daftar muncul bertahap, angka ringkasan menghitung naik, hover/fokus responsif. Wajib menghormati `prefers-reduced-motion` dan tidak menghambat input data.
- Cetakan/PDF memakai gaya monokrom (navy + abu), bukan warna-warni.

## Product Principles

1. Kecepatan baca dan kerja lebih penting daripada hiasan.
2. Tabel dan form adalah permukaan utama; rapat tapi tetap jelas.
3. Satu pola yang sama di semua halaman; pakai komponen yang sudah ada sebelum membuat yang baru.
