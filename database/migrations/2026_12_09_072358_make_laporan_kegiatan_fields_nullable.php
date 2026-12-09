<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            $table->string('judul_kegiatan', 255)->nullable()->change();
            $table->date('tanggal_kegiatan')->nullable()->change();
            $table->text('penjelasan_singkat')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            $table->string('judul_kegiatan', 255)->nullable(false)->change();
            $table->date('tanggal_kegiatan')->nullable(false)->change();
            $table->text('penjelasan_singkat')->nullable(false)->change();
        });
    }
};
