<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alokasi_dana')) {
            return;
        }

        Schema::create('alokasi_dana', function (Blueprint $table) {
            $table->id('id_alokasi_dana');

            $table->foreignId('id_bidang')
                ->constrained('bidang', 'id_bidang')
                ->restrictOnDelete();

            $table->foreignId('id_rekening_asal')
                ->constrained('rekening', 'id_rekening')
                ->restrictOnDelete();

            $table->decimal('nominal', 18, 2);
            $table->date('tanggal');
            $table->text('keterangan');

            $table->foreignId('dicatat_oleh')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['id_bidang', 'tanggal']);
            $table->index('id_rekening_asal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alokasi_dana');
    }
};