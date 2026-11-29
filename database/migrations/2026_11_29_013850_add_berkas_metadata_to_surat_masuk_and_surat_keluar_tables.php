<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->string('berkas_nama_asli', 255)->nullable();
            $table->string('berkas_path', 500)->nullable();
            $table->bigInteger('berkas_ukuran')->nullable();
            $table->string('berkas_mime', 100)->nullable();
            $table->foreignId('berkas_diunggah_oleh')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('berkas_diunggah_pada')->nullable();
        });

        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->string('berkas_nama_asli', 255)->nullable();
            $table->string('berkas_path', 500)->nullable();
            $table->bigInteger('berkas_ukuran')->nullable();
            $table->string('berkas_mime', 100)->nullable();
            $table->foreignId('berkas_diunggah_oleh')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('berkas_diunggah_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropForeign(['berkas_diunggah_oleh']);
            $table->dropColumn([
                'berkas_nama_asli',
                'berkas_path',
                'berkas_ukuran',
                'berkas_mime',
                'berkas_diunggah_oleh',
                'berkas_diunggah_pada',
            ]);
        });

        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->dropForeign(['berkas_diunggah_oleh']);
            $table->dropColumn([
                'berkas_nama_asli',
                'berkas_path',
                'berkas_ukuran',
                'berkas_mime',
                'berkas_diunggah_oleh',
                'berkas_diunggah_pada',
            ]);
        });
    }
};
