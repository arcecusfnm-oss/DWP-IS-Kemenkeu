<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            // Nullable karena pengeluaran tidak punya status pembayaran
            $table->enum('status_pembayaran', ['lunas', 'belum_lunas'])
                ->nullable()
                ->after('nominal');
        });

        // Pemasukan lama dianggap lunas (asumsi tim, AC B-068 #5)
        DB::table('transaksi_keuangan')
            ->where('jenis', 'masuk')
            ->update(['status_pembayaran' => 'lunas']);
    }

    public function down(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropColumn('status_pembayaran');
        });
    }
};