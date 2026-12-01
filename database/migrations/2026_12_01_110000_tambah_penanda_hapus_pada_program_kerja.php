<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_kerja', function (Blueprint $table) {
            $table->timestamp('dihapus_pada')->nullable()->after('catatan_revisi');
            $table->index('dihapus_pada');
        });
    }

    public function down(): void
    {
        Schema::table('program_kerja', function (Blueprint $table) {
            $table->dropIndex(['dihapus_pada']);
            $table->dropColumn('dihapus_pada');
        });
    }
};