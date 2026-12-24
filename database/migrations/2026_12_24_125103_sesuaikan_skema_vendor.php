<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
        });

        Schema::drop('vendor');

        Schema::create('vendor', function (Blueprint $table) {
            $table->id('id_vendor');
            $table->string('nama_vendor', 150)->unique();
            $table->string('kontak', 100);
            $table->timestamps();
        });

        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->foreignId('id_vendor')
                ->nullable()
                ->after('id_program_kerja')
                ->constrained('vendor', 'id_vendor')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_vendor');
        });

        Schema::drop('vendor');

        Schema::create('vendor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kontak', 100)->nullable();
            $table->timestamps();
        });

        Schema::table('transaksi_keuangan', function (Blueprint $table) {
            $table->foreignId('vendor_id')
                ->nullable()
                ->after('id_program_kerja')
                ->constrained('vendor')
                ->nullOnDelete();
        });
    }
};