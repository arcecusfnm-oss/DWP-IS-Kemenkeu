<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            // B-070 AC 3: siapa dan kapan memposting. Null selama belum diposting.
            $table->foreignId('diposting_oleh')
                ->nullable()
                ->after('status_posting')
                ->constrained('pengguna', 'id_pengguna');
            $table->timestamp('diposting_pada')
                ->nullable()
                ->after('diposting_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diposting_oleh');
            $table->dropColumn('diposting_pada');
        });
    }
};