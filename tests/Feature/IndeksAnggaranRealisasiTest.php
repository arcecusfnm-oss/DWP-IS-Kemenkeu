<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** B-101 T-021: indeks untuk query anggaran vs realisasi. */
class IndeksAnggaranRealisasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anggaran_berindeks_tahun_dan_program_kerja(): void
    {
        $this->assertTrue(Schema::hasIndex('anggaran_program_kerja', ['tahun_anggaran', 'id_program_kerja']));
    }

    public function test_transaksi_berindeks_program_kerja_untuk_realisasi(): void
    {
        $this->assertTrue(Schema::hasIndex('transaksi_keuangan', ['id_program_kerja']));
    }
}
