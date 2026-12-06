<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-008 (B-024): penanggung jawab sistem pada tabel bidang.
 *
 * Satu kolom = satu penanggung jawab per bidang. Nilainya id ANGGOTA
 * (bukan akun). Penggantian cukup menimpa nilai lama (T-009).
 * Kolom boleh kosong karena bidang yang ada belum punya penanggung jawab.
 *
 * Tidak dibuat unique: klien menyatakan satu orang boleh menjadi PJ dua
 * bidang. Pembatasan "harus anggota bidang tersebut" ada di endpoint.
 * Anggota dihapus lunak dan dipindah bidang, jadi pengosongan kolom
 * ini dilakukan di kode B-015 dan B-027, bukan oleh FK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bidang', function (Blueprint $table) {
            $table->unsignedBigInteger('id_penanggung_jawab_sistem')
                ->nullable()
                ->after('nama_bidang');

            $table->foreign('id_penanggung_jawab_sistem')
                ->references('id_anggota')->on('anggota')   // sesuaikan nama tabel dan PK
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bidang', function (Blueprint $table) {
            $table->dropForeign(['id_penanggung_jawab_sistem']);
            $table->dropColumn('id_penanggung_jawab_sistem');
        });
    }
};