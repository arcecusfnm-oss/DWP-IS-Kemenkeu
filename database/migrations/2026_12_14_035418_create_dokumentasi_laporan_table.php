<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumentasi_laporan', function (Blueprint $table) {
            $table->id('id_dokumentasi_laporan');

            $table->foreignId('id_laporan_kegiatan')
                ->constrained('laporan_kegiatan', 'id_laporan_kegiatan')
                ->cascadeOnDelete();

            $table->string('nama_file_asli', 255);
            $table->string('path_file', 500);
            $table->bigInteger('ukuran_file');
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
        Schema::dropIfExists('dokumentasi_laporan');
    }
};
