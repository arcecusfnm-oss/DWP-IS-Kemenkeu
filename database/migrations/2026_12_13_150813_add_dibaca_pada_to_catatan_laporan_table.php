<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * T-155 (B-082): menambahkan penanda waktu catatan dibaca.
     */
    public function up(): void
    {
        Schema::table('catatan_laporan', function (Blueprint $table) {
            $table->timestamp('dibaca_pada')->nullable()->after('dibuat_oleh');
        });
    }

    /**
     * Menghapus kolom penanda waktu catatan dibaca.
     */
    public function down(): void
    {
        Schema::table('catatan_laporan', function (Blueprint $table) {
            $table->dropColumn('dibaca_pada');
        });
    }
};
