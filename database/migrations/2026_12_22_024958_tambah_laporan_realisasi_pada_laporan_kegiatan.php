<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Relasi laporan kegiatan ke laporan realisasi (B-085, T-095).
     * Butuh tabel laporan_realisasi (T-089) lebih dulu.
     */
    public function up(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            $table->foreignId('laporan_realisasi_id')
                ->nullable()
                ->constrained('laporan_realisasi', 'id_laporan_realisasi')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            $table->dropForeign(['laporan_realisasi_id']);
            $table->dropColumn('laporan_realisasi_id');
        });
    }
};