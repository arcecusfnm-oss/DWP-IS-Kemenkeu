<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_dana', function (Blueprint $table) {
            $table->id('id_permintaan_dana');

            // Pengajuan (AC 1). Bidang diambil dari sesi di controller (AC 5)
            $table->foreignId('id_bidang')->constrained('bidang', 'id_bidang');
            $table->foreignId('id_kegiatan')->constrained('kegiatan', 'id_kegiatan');
            $table->foreignId('diajukan_oleh')->constrained('pengguna', 'id_pengguna');
            $table->date('tanggal');
            $table->string('nomor_nota', 100)->unique(); // AC 3
            $table->decimal('nominal', 15, 2);           // AC 2: > 0 divalidasi di request
            $table->text('peruntukan');
            $table->foreignId('id_kategori_keuangan')
                ->constrained('kategori_keuangan', 'id_kategori_keuangan');
            $table->string('status', 20)->default('diajukan');
            // diajukan, disetujui, ditolak, dicairkan, selesai, dibatalkan

            // Verifikasi oleh Bendahara
            $table->foreignId('diverifikasi_oleh')->nullable()
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('diverifikasi_pada')->nullable();

            // Penolakan
            $table->foreignId('ditolak_oleh')->nullable()
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('ditolak_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();

            // Pencairan (cash advance)
            $table->foreignId('id_rekening_asal')->nullable()
                ->constrained('rekening', 'id_rekening');
            $table->decimal('jumlah_dicairkan', 15, 2)->nullable();
            $table->date('tanggal_pencairan')->nullable();
            $table->foreignId('dicairkan_oleh')->nullable()
                ->constrained('pengguna', 'id_pengguna');

            $table->timestamps();

            $table->index(['id_bidang', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_dana');
    }
};