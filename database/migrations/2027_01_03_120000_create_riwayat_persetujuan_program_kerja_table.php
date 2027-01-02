<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Riwayat catatan revisi, penolakan, dan tanggapan program kerja.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_persetujuan_program_kerja', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_program_kerja')
                ->constrained('program_kerja', 'id_program_kerja')
                ->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->unsignedTinyInteger('tahap')->nullable();
            $table->text('catatan');
            $table->foreignId('dibuat_oleh')->constrained('pengguna', 'id_pengguna');
            $table->timestamp('dibuat_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_persetujuan_program_kerja');
    }
};
