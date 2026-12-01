<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_keuangan', function (Blueprint $table) {
            $table->id('id_transaksi_keuangan');

            // Kolom wajib (B-067 AC 1)
            $table->date('tanggal');
            $table->foreignId('id_rekening')
                ->constrained('rekening', 'id_rekening');
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->text('keterangan');
            // DECIMAL(18,2) mencegah pembulatan floating-point (B-067 AC 6)
            $table->decimal('nominal', 18, 2);

            // Kolom opsional (B-067 AC 1)
            $table->foreignId('id_bidang')
                ->nullable()
                ->constrained('bidang', 'id_bidang');
            $table->foreignId('id_kategori_keuangan')
                ->nullable()
                ->constrained('kategori_keuangan', 'id_kategori_keuangan');
            $table->string('nomor_nota', 100)->nullable();

            // Status workflow posting & pembatalan (B-067 AC 2 & Proposal Rule 5)
            $table->enum('status_posting', ['belum_diposting', 'diposting', 'batal'])
                ->default('belum_diposting');

            // Aktor pencatat (Bendahara)
            $table->foreignId('dicatat_oleh')
                ->constrained('pengguna', 'id_pengguna');

            // Soft delete konsisten dengan pengguna & anggota
            $table->timestamp('dihapus_pada')->nullable();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('jenis');
            $table->index('status_posting');
            $table->index('dihapus_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_keuangan');
    }
};