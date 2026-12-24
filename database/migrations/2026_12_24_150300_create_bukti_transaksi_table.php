<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bukti transaksi keuangan (B-094, T-150).
     * Nama kolom berkas disamakan dengan lampiran_permintaan_dana (B-088)
     * karena komponen unggahnya dipakai bersama. Tanggal unggah = created_at.
     */
    public function up(): void
    {
        Schema::create('bukti_transaksi', function (Blueprint $table) {
            $table->id('id_bukti_transaksi');
            $table->foreignId('id_transaksi_keuangan')
                ->constrained('transaksi_keuangan', 'id_transaksi_keuangan')
                ->restrictOnDelete();
            $table->string('nama_asli', 255);
            $table->string('path_penyimpanan', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('ukuran_byte');
            $table->foreignId('diunggah_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_transaksi');
    }
};
