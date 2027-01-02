<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jabatan_dwp', function (Blueprint $table) {
            // Akun yang memegang jabatan. Nama di bagan struktur diambil dari akun ini.
            $table->foreignId('id_pengguna')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jabatan_dwp', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_pengguna');
        });
    }
};
