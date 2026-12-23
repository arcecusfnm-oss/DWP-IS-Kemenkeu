<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lampiran_permintaan_dana')) {
            return;
        }

        Schema::create('lampiran_permintaan_dana', function (Blueprint $table) {
            $table->id('id_lampiran_permintaan_dana');

            $table->foreignId('id_permintaan_dana')
                ->constrained('permintaan_dana', 'id_permintaan_dana')
                ->cascadeOnDelete();

            $table->string('nama_asli', 255);
            $table->string('path_penyimpanan', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('ukuran_byte');

            $table->foreignId('diunggah_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('id_permintaan_dana');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_permintaan_dana');
    }
};