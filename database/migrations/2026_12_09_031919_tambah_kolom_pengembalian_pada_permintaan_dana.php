<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-145 (B-090): kolom pengembalian permintaan dana ke pengaju oleh Bendahara.
 * Status baru 'dikembalikan' memakai kolom status yang sudah ada (string 20).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permintaan_dana', function (Blueprint $table) {
            $table->text('catatan_pengembalian')->nullable()->after('alasan_penolakan');
            $table->foreignId('dikembalikan_oleh')->nullable()->after('catatan_pengembalian')
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('dikembalikan_pada')->nullable()->after('dikembalikan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('permintaan_dana', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dikembalikan_oleh');
            $table->dropColumn(['catatan_pengembalian', 'dikembalikan_pada']);
        });
    }
};