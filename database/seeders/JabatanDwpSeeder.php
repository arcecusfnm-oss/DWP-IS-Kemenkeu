<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JabatanDwpSeeder extends Seeder
{
    public function run(): void
    {
        $slot = [
            ['Ketua DWP',        'ketua',       1],
            ['Wakil Ketua I',    'wakil_ketua', 1],
            ['Wakil Ketua II',   'wakil_ketua', 2],
            ['Wakil Ketua III',  'wakil_ketua', 3],
            ['Wakil Ketua IV',   'wakil_ketua', 4],
        ];

        foreach ($slot as [$nama, $jenis, $urutan]) {
            // Hanya dibuat jika belum ada, supaya data lama tidak ditimpa
            if (! DB::table('jabatan_dwp')->where('nama_jabatan', $nama)->exists()) {
                DB::table('jabatan_dwp')->insert([
                    'nama_jabatan' => $nama,
                    'jenis'        => $jenis,
                    'urutan'       => $urutan,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }
}