<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tahap persetujuan program kerja yang sudah tercatat.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan_program_kerja', function (Blueprint $table) {
            $table->id('id_persetujuan');
            $table->foreignId('id_program_kerja')
                ->constrained('program_kerja', 'id_program_kerja')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('tahap');
            $table->foreignId('dicatat_oleh')->constrained('pengguna', 'id_pengguna');
            $table->timestamp('disetujui_pada');

            // Satu tahap hanya tercatat sekali.
            $table->unique(['id_program_kerja', 'tahap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_program_kerja');
    }
};
