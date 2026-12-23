<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('anggaran_program_kerja')) {
            return;
        }

        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id('id_anggaran_program_kerja');

            $table->foreignId('id_bidang')
                ->constrained('bidang', 'id_bidang')
                ->restrictOnDelete();

            $table->foreignId('id_program_kerja')
                ->constrained('program_kerja', 'id_program_kerja')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('tahun_anggaran')->nullable();
            $table->decimal('nominal', 18, 2);
            $table->text('keterangan')->nullable();

            $table->foreignId('dibuat_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['id_bidang', 'id_program_kerja']);
            $table->index('tahun_anggaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggaran_program_kerja');
    }
};