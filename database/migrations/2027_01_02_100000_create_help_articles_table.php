<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('help_articles')) {
            Schema::create('help_articles', function (Blueprint $t) {
                $t->id();
                $t->string('category', 40)->default('Umum');
                $t->string('title', 200);
                $t->text('body');
                $t->unsignedInteger('sort')->default(0);
                $t->boolean('is_published')->default(true);
                $t->timestamps();
            });
        }

        if (DB::table('help_articles')->count() === 0) {
            $now = now();
            $rows = [
                ['Cuti & Izin', 'Bagaimana cara mengajukan cuti?', "Buka menu Cuti & Izin → Cuti Saya → Ajukan. Pilih jenis cuti dan tanggal. Jumlah hari kerja dan sisa saldo dihitung otomatis di layar. Pengajuan diteruskan ke atasan untuk disetujui."],
                ['Cuti & Izin', 'Mengapa saldo cuti saya berkurang/berbeda?', "Saldo = jatah tahun ini + cuti bawaan (jika ada) − cuti yang sudah disetujui. Cuti bawaan punya batas waktu dan hangus setelahnya. Jika angka terasa keliru, kirim masukan lewat tombol di pojok kanan bawah atau hubungi HR."],
                ['Gaji & Slip', 'Kapan dan di mana saya melihat slip gaji?', "Slip muncul di menu Gaji & Dokumen → Slip Gaji Saya setelah periode payroll ditutup HR. Anda akan mendapat notifikasi di ikon lonceng. Klik Lihat untuk rincian, atau Unduh PDF."],
                ['Gaji & Slip', 'Apa itu simulator take-home?', "Simulator di menu Gaji & Dokumen membantu memperkirakan gaji bersih setelah potongan BPJS dan PPh21 untuk angka bruto tertentu. Hasilnya perkiraan; angka resmi tetap mengacu pada slip gaji."],
                ['Absensi', 'Absensi saya kosong atau salah, apa yang harus dilakukan?', "Data absensi berasal dari mesin/impor dan dapat terlambat masuk beberapa hari. Jika tetap keliru, hubungi HR dengan menyebut tanggalnya. Jika Anda cuti/izin yang sudah disetujui, status akan terisi otomatis."],
                ['Akun', 'Saya lupa password atau ingin menggantinya', "Ganti password di Profil Saya. Jika lupa dan tidak bisa masuk, gunakan tautan Lupa Password di halaman login atau hubungi HR/IT untuk direset."],
                ['Akun', 'Bagaimana mengubah bahasa atau tampilan (gelap/terang)?', "Klik ikon pengaturan di sisi kanan layar untuk memilih tema, warna utama, tata letak menu, dan kepadatan tabel. Bahasa dipilih dari menu di header."],
                ['Tips', 'Apa saja pintasan keyboard yang tersedia?', "Tekan ? kapan saja untuk melihat daftar lengkap. Yang paling berguna: Ctrl+K untuk pencarian cepat, dan g lalu d/c/s untuk loncat ke Dashboard, Cuti, atau Slip gaji."],
            ];
            foreach ($rows as $i => [$cat, $title, $body]) {
                DB::table('help_articles')->insert(['category' => $cat, 'title' => $title, 'body' => $body, 'sort' => $i + 1, 'is_published' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('help_articles');
    }
};
