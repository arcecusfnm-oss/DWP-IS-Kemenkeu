<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_permintaan_dana', function (Blueprint $table) {
            $table->id('id_riwayat_status_permintaan_dana');

            $table->foreignId('id_permintaan_dana')
                ->constrained('permintaan_dana', 'id_permintaan_dana')
                ->restrictOnDelete();

            $table->string('status_sebelumnya', 20)->nullable();
            $table->string('status_baru', 20);

            $table->text('keterangan')->nullable();

            $table->foreignId('diubah_oleh')->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();

            $table->timestamp('waktu_perubahan');

            $table->timestamps();

            $table->index(
                ['id_permintaan_dana', 'waktu_perubahan'],
                'riwayat_status_permintaan_waktu_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_permintaan_dana');
    }
};
