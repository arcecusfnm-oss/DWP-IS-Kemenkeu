<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mata anggaran pada anggaran program kerja (B-099, T-102).
     * Mata anggaran memakai tabel kategori_keuangan (B-092).
     * Nullable agar data lama dan endpoint T-103 tetap berjalan.
     */
    public function up(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->foreignId('id_kategori_keuangan')
                ->nullable()
                ->after('id_program_kerja')
                ->constrained('kategori_keuangan', 'id_kategori_keuangan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_kategori_keuangan');
        });
    }
};
