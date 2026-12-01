<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriKeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $sekarang = now();

        $daftarKategori = [
            // Kategori Pemasukan (dipakai B-067)
            ['nama_kategori' => 'Donasi / Sumbangan Donatur',    'jenis' => 'masuk'],
            ['nama_kategori' => 'Sewa Stand Bazar / DhawaFest',  'jenis' => 'masuk'],
            ['nama_kategori' => 'Hasil Usaha / Pojok Usaha',     'jenis' => 'masuk'],
            ['nama_kategori' => 'Infaq / Dana Sosial',           'jenis' => 'masuk'],
            ['nama_kategori' => 'Pengembalian Sisa Cash Advance','jenis' => 'masuk'],
            ['nama_kategori' => 'Penerimaan Lain-lain',          'jenis' => 'masuk'],

            // Kategori Pengeluaran (siap dipakai B-068)
            ['nama_kategori' => 'Operasional Kegiatan & Bazar',  'jenis' => 'keluar'],
            ['nama_kategori' => 'Bantuan Pendidikan & Sosial',   'jenis' => 'keluar'],
            ['nama_kategori' => 'Konsumsi & Rapat Pengurus',     'jenis' => 'keluar'],
            ['nama_kategori' => 'Perlengkapan & ATK Sekretariat','jenis' => 'keluar'],
            ['nama_kategori' => 'Penyaluran Cash Advance Bidang','jenis' => 'keluar'],
            ['nama_kategori' => 'Pengeluaran Lain-lain',         'jenis' => 'keluar'],
        ];

        foreach ($daftarKategori as $item) {
            DB::table('kategori_keuangan')->updateOrInsert(
                ['nama_kategori' => $item['nama_kategori']],
                [
                    'jenis'      => $item['jenis'],
                    'aktif'      => true,
                    'updated_at' => $sekarang,
                    'created_at' => $sekarang,
                ]
            );
        }
    }
}