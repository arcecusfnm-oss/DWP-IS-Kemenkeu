<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RekeningSeeder extends Seeder
{
    public function run(): void
    {
        $sekarang = now();

        // Daftar 11 rekening resmi dari Proposal Flow Keuangan DWP Kemenkeu
        $daftarRekening = [
            ['nama_rekening' => 'Mandiri Ops',   'jenis' => 'bank'],
            ['nama_rekening' => 'BRI',           'jenis' => 'bank'],
            ['nama_rekening' => 'BTN',           'jenis' => 'bank'],
            ['nama_rekening' => 'BSI',           'jenis' => 'bank'],
            ['nama_rekening' => 'BNI',           'jenis' => 'bank'],
            ['nama_rekening' => 'Bidek',         'jenis' => 'bank'],
            ['nama_rekening' => 'DhawaFest IN',  'jenis' => 'bank'],
            ['nama_rekening' => 'DhawaFest OUT', 'jenis' => 'bank'],
            ['nama_rekening' => 'PC Sosbud',     'jenis' => 'kas'],
            ['nama_rekening' => 'PC Infaq',      'jenis' => 'kas'],
            ['nama_rekening' => 'Pojok Usaha',   'jenis' => 'kas'],
        ];

        foreach ($daftarRekening as $item) {
            DB::table('rekening')->updateOrInsert(
                ['nama_rekening' => $item['nama_rekening']],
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