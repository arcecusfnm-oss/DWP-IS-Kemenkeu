<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->string('nama', 150)->after('id');
            $table->string('kontak', 100)->nullable()->after('nama');
        });

        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->foreignId('vendor_id')
                ->nullable()
                ->after('id_program_kerja')
                ->constrained('vendor')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
        });

        Schema::table('vendor', function (Blueprint $table) {
            $table->dropColumn(['nama', 'kontak']);
        });
    }
};