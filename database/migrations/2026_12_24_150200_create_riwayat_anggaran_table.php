<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat perubahan nilai anggaran (B-099 T-102, dipakai B-100 T-108).
     * Riwayat hanya ditambah, tidak pernah diubah (AC 4 B-100),
     * sehingga tidak memakai created_at dan updated_at.
     */
    public function up(): void
    {
        Schema::create('riwayat_anggaran', function (Blueprint $table) {
            $table->id('id_riwayat_anggaran');
            $table->foreignId('id_anggaran_program_kerja')
                ->constrained('anggaran_program_kerja', 'id_anggaran_program_kerja')
                ->restrictOnDelete();
            $table->decimal('nilai_lama', 18, 2);
            $table->decimal('nilai_baru', 18, 2);
            $table->foreignId('diubah_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->timestamp('diubah_pada')->useCurrent();

            $table->index(
                ['id_anggaran_program_kerja', 'diubah_pada'],
                'riwayat_anggaran_waktu_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_anggaran');
    }
};
