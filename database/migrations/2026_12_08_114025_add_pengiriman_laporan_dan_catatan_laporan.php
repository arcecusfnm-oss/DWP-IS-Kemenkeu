<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            // Jejak alur: kirim, periksa, kembalikan (kosong selama belum terjadi)
            $table->timestamp('dikirim_pada')->nullable()->after('dibuat_oleh');
            $table->foreignId('dikirim_oleh')->nullable()->after('dikirim_pada')
                ->constrained('pengguna', 'id_pengguna')->nullOnDelete();

            $table->timestamp('diperiksa_pada')->nullable()->after('dikirim_oleh');
            $table->foreignId('diperiksa_oleh')->nullable()->after('diperiksa_pada')
                ->constrained('pengguna', 'id_pengguna')->nullOnDelete();

            $table->timestamp('dikembalikan_pada')->nullable()->after('diperiksa_oleh');
            $table->foreignId('dikembalikan_oleh')->nullable()->after('dikembalikan_pada')
                ->constrained('pengguna', 'id_pengguna')->nullOnDelete();

            $table->text('catatan')->nullable()->after('dikembalikan_oleh');
        });

        Schema::create('catatan_laporan', function (Blueprint $table) {
            $table->id('id_catatan_laporan');
            $table->foreignId('id_laporan_kegiatan')
                ->constrained('laporan_kegiatan', 'id_laporan_kegiatan')
                ->cascadeOnDelete();
            $table->text('isi');
            $table->foreignId('dibuat_oleh')->nullable()
                ->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_laporan');

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dikirim_oleh');
            $table->dropConstrainedForeignId('diperiksa_oleh');
            $table->dropConstrainedForeignId('dikembalikan_oleh');
            $table->dropColumn(['dikirim_pada', 'diperiksa_pada', 'dikembalikan_pada', 'catatan']);
        });
    }
};