<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_perpindahan_bidang', function (Blueprint $table) {
            $table->id('id_riwayat_perpindahan');

            $table->foreignId('id_anggota')
                ->constrained('anggota', 'id_anggota')
                ->restrictOnDelete();

            $table->foreignId('id_bidang_lama')
                ->constrained('bidang', 'id_bidang')
                ->restrictOnDelete();

            $table->foreignId('id_bidang_baru')
                ->constrained('bidang', 'id_bidang')
                ->restrictOnDelete();

            $table->timestamp('tanggal_pindah');

            $table->foreignId('dilakukan_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['id_anggota', 'tanggal_pindah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perpindahan_bidang');
    }
};
