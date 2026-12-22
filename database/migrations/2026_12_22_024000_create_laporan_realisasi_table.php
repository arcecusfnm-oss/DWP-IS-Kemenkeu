<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan realisasi dan dokumentasinya (B-084, T-089).
     */
    public function up(): void
    {
        Schema::create('laporan_realisasi', function (Blueprint $table) {
            $table->id('id_laporan_realisasi');
            $table->foreignId('id_bidang')->constrained('bidang', 'id_bidang');
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
            $table->text('penjelasan_singkat');
            $table->date('tanggal');
            $table->string('status', 20)->default('Draf');
            $table->timestamps();
        });

        Schema::create('dokumentasi_realisasi', function (Blueprint $table) {
            $table->id('id_dokumentasi_realisasi');
            $table->foreignId('id_laporan_realisasi')
                ->constrained('laporan_realisasi', 'id_laporan_realisasi')
                ->cascadeOnDelete();
            $table->string('nama_file_asli', 255);
            $table->string('path_file', 500);
            $table->unsignedBigInteger('ukuran_file');
            $table->string('mime_type', 100);
            $table->foreignId('diunggah_oleh')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumentasi_realisasi');
        Schema::dropIfExists('laporan_realisasi');
    }
};