<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DasborDanMenuPersuratanTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    public function test_total_anggota_dari_data_anggota_dan_program_terhapus_tidak_dihitung(): void
    {
        $sekretariat = $this->bidang('Sekretariat');
        $admin = $this->akun('Admin', $sekretariat);

        DB::table('anggota')->insert([
            ['nama_lengkap' => 'Anggota Satu', 'id_bidang' => $sekretariat, 'status' => 'aktif',
                'dibuat_oleh' => $admin->id_pengguna, 'dihapus_pada' => null],
            ['nama_lengkap' => 'Anggota Terhapus', 'id_bidang' => $sekretariat, 'status' => 'aktif',
                'dibuat_oleh' => $admin->id_pengguna, 'dihapus_pada' => now()],
        ]);
        $this->program($sekretariat, $admin->id_pengguna, 'Program Ada');
        $this->program($sekretariat, $admin->id_pengguna, 'Program Terhapus', 'Diajukan', true);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalAnggota', 1)
            ->assertViewHas('totalProgramKerja', 1)
            ->assertViewHas('totalLaporanMenunggu', 0)
            ->assertSee('href="' . route('admin.anggota.index') . '"', false)
            ->assertSee('href="' . route('admin.pemeriksaan-laporan.index') . '"', false);
    }

    public function test_menu_persuratan_hanya_muncul_untuk_sekretariat(): void
    {
        $sekretariat = $this->akun('Anggota Bidang', $this->bidang('Sekretariat'));
        $ekonomi = $this->akun('Anggota Bidang', $this->bidang('Ekonomi'));
        $tautan = 'href="' . route('surat.index') . '"';

        $this->actingAs($sekretariat)->get(route('program-kerja.bidang-saya'))
            ->assertOk()
            ->assertSee($tautan, false);

        $this->actingAs($ekonomi)->get(route('program-kerja.bidang-saya'))
            ->assertOk()
            ->assertDontSee($tautan, false);
    }

    public function test_menu_sk_tidak_dobel_bagi_yang_punya_persuratan(): void
    {
        $wakil = $this->akun('Penanggung Jawab', $this->bidang('Sekretariat'));
        $ekonomi = $this->akun('Anggota Bidang', $this->bidang('Ekonomi'));
        $menuSk = '<span>Surat Keputusan</span>';

        $this->actingAs($wakil)->get(route('admin.surat-keputusan.index'))
            ->assertOk()
            ->assertDontSee($menuSk, false)
            ->assertSee('Kembali ke Daftar Surat');

        $this->actingAs($wakil)->get(route('surat.index'))
            ->assertOk()
            ->assertSee('href="' . route('admin.surat-keputusan.index') . '"', false);

        $this->actingAs($ekonomi)->get(route('admin.surat-keputusan.index'))
            ->assertOk()
            ->assertSee($menuSk, false);
    }
}
