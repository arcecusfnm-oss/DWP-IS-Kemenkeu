<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriKeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $sekarang = now();

        // Daftar awal sesuai AC 3 B-092. Sewa Stand dan Keperluan Bazar
        // tidak disertakan karena khusus Dhawa Fest.
        $daftarKategori = [
            ['nama_kategori' => 'Donasi',            'jenis' => 'masuk'],
            ['nama_kategori' => 'Biaya Operasional', 'jenis' => 'keluar'],
        ];

        foreach ($daftarKategori as $item) {
            // Hanya dibuat jika belum ada, jadi tanpa duplikat dan
            // perubahan Bendahara pada kategori yang sudah ada tidak ditimpa
            $sudahAda = DB::table('kategori_keuangan')
                ->where('nama_kategori', $item['nama_kategori'])
                ->exists();

            if (! $sudahAda) {
                DB::table('kategori_keuangan')->insert($item + [
                    'aktif'      => true,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }
        }
    }
}