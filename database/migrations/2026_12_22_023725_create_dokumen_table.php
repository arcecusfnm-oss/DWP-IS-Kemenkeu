<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel dokumen organisasi (B-107, T-024).
     * Dipakai bersama oleh B-108 sampai B-112.
     */
    public function up(): void
    {
        Schema::create('dokumen', function (Blueprint $table) {
            $table->id('id_dokumen');

            $table->enum('jenis', ['ad_art', 'notulen', 'kebijakan', 'dokumentasi_lama']);
            $table->string('judul', 255);

            $table->string('nama_file_asli', 255);
            $table->string('path_file', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('ukuran_file');

            $table->foreignId('diunggah_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->timestamp('diunggah_pada')->useCurrent();

            $table->timestamps();
            $table->softDeletes('dihapus_pada');

            $table->index(['jenis', 'dihapus_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen');
    }
};