<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('program_kerja') && !Schema::hasColumn('program_kerja', 'diarsipkan_pada')) {
            Schema::table('program_kerja', function (Blueprint $table) {
                $table->timestamp('diarsipkan_pada')->nullable()->after('dihapus_pada');
                $table->index('diarsipkan_pada');
            });
        }

        if (Schema::hasTable('laporan_kegiatan') && !Schema::hasColumn('laporan_kegiatan', 'diarsipkan_pada')) {
            Schema::table('laporan_kegiatan', function (Blueprint $table) {
                $table->timestamp('diarsipkan_pada')->nullable()->after('catatan');
                $table->index('diarsipkan_pada');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('program_kerja') && Schema::hasColumn('program_kerja', 'diarsipkan_pada')) {
            Schema::table('program_kerja', function (Blueprint $table) {
                $table->dropIndex(['diarsipkan_pada']);
                $table->dropColumn('diarsipkan_pada');
            });
        }

        if (Schema::hasTable('laporan_kegiatan') && Schema::hasColumn('laporan_kegiatan', 'diarsipkan_pada')) {
            Schema::table('laporan_kegiatan', function (Blueprint $table) {
                $table->dropIndex(['diarsipkan_pada']);
                $table->dropColumn('diarsipkan_pada');
            });
        }
    }
};