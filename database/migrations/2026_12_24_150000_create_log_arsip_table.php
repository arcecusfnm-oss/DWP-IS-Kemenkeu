<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log arsip data lama (B-105, T-077).
     * Satu baris = satu kali Admin menjalankan arsip (AC 3 dan AC 5).
     * Kolom diarsipkan_pada sudah dibuat di migration 2026_12_23_151331.
     */
    public function up(): void
    {
        Schema::create('log_arsip', function (Blueprint $table) {
            $table->id('id_log_arsip');
            // semua, program_kerja, atau laporan_kegiatan (divalidasi di aplikasi)
            $table->string('jenis', 30);
            $table->date('batas_tanggal');
            $table->unsignedInteger('jumlah_program_kerja')->default(0);
            $table->unsignedInteger('jumlah_laporan_kegiatan')->default(0);
            $table->foreignId('dijalankan_oleh')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
            $table->timestamp('dijalankan_pada')->useCurrent();

            $table->index('dijalankan_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_arsip');
    }
};
