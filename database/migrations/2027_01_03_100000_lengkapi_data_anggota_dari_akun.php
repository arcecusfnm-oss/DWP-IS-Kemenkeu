<?php

use App\Support\DataAnggotaAkun;
use App\Support\KetuaBidang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Akun bidang yang sudah ada sebelum aturan otomatis ikut mendapat data anggota.
return new class extends Migration
{
    public function up(): void
    {
        $idAdmin = DB::table('pengguna as p')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('r.nama_peran', 'Admin')
            ->whereNull('p.dihapus_pada')
            ->orderBy('p.id_pengguna')
            ->value('p.id_pengguna');

        if (! $idAdmin) {
            return;
        }

        foreach (DB::table('pengguna')->whereNull('dihapus_pada')->orderBy('id_pengguna')->pluck('id_pengguna') as $id) {
            DataAnggotaAkun::pastikan((int) $id, (int) $idAdmin);
            KetuaBidang::ikutAkun((int) $id);
        }
    }

    public function down(): void
    {
        // Data anggota tidak dihapus lagi: bisa jadi sudah dilengkapi.
    }
};
