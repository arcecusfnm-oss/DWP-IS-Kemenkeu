<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifikasi')) {
            return;
        }

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_pengguna');
            $table->unsignedBigInteger('id_kegiatan');
            $table->string('jenis', 50); // contoh: pengingat_2_bulan, pengingat_1_bulan
            $table->date('tanggal_target'); // tanggal agenda yang diingatkan
            $table->string('judul', 255);
            $table->text('pesan');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamps();

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->cascadeOnDelete();

            $table->foreign('id_kegiatan')
                ->references('id_kegiatan')
                ->on('kegiatan')
                ->cascadeOnDelete();

            $table->unique(['id_pengguna', 'id_kegiatan', 'jenis', 'tanggal_target'], 'notifikasi_unik_harian');
            $table->index(['id_pengguna', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};