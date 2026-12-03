<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->string('nomor_telepon', 20)->nullable()->change();
            $table->string('posisi_kepengurusan', 100)->nullable()->after('jabatan_bidang');
        });
    }

    public function down(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->dropColumn('posisi_kepengurusan');
            $table->string('nomor_telepon', 20)->nullable(false)->change();
        });
    }
};
