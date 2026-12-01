<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_keuangan', function (Blueprint $table) {
            $table->id('id_kategori_keuangan');
            $table->string('nama_kategori', 100)->unique();
            // 'masuk' untuk B-067, 'keluar' untuk B-068, 'keduanya' jika lintas jenis
            $table->enum('jenis', ['masuk', 'keluar', 'keduanya'])->default('keduanya');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_keuangan');
    }
};