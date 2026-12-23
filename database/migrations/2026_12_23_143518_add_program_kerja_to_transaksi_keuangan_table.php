<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_keuangan') || Schema::hasColumn('transaksi_keuangan', 'id_program_kerja')) {
            return;
        }

        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_program_kerja')->nullable()->after('id_kategori_keuangan');
            $table->index('id_program_kerja');

            if (Schema::hasTable('program_kerja')) {
                $table->foreign('id_program_kerja')
                    ->references('id_program_kerja')
                    ->on('program_kerja')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transaksi_keuangan') || !Schema::hasColumn('transaksi_keuangan', 'id_program_kerja')) {
            return;
        }

        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->dropIndex(['id_program_kerja']);
            $table->dropColumn('id_program_kerja');
        });
    }
};