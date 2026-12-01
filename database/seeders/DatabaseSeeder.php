<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            BidangSeeder::class,
            PenggunaSeeder::class,
            UnitKerjaSeeder::class,
            JabatanDwpSeeder::class,
            TemplatLaporanSeeder::class,
            RekeningSeeder::class,
            KategoriKeuanganSeeder::class,
        ]);
    }
}