<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks laporan anggaran vs realisasi (B-101, T-021): saring per tahun, kelompokkan per program kerja.
 * Relasi ke transaksi sudah berindeks lewat transaksi_keuangan.id_program_kerja (B-104).
 */
return new class extends Migration
{
    private const INDEKS = 'anggaran_tahun_program_index';

    public function up(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->index(['tahun_anggaran', 'id_program_kerja'], self::INDEKS);
        });
    }

    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropIndex(self::INDEKS);
        });
    }
};
