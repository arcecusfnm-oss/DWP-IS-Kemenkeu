<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DhawaFestTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(
        string $namaPeran,
        string $username,
        string $namaBidang = 'Ekonomi'
    ): Pengguna {
        $peran = Peran::firstOrCreate([
            'nama_peran' => $namaPeran,
        ]);

        $bidang = Bidang::firstOrCreate([
            'nama_bidang' => $namaBidang,
        ]);

        return Pengguna::create([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => bcrypt('password123'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $peran->id_peran,
            'id_bidang' => $bidang->id_bidang,
        ]);
    }

    public function test_pengguna_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('dhawa-fest.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pimpinan_bidang_ekonomi_dapat_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Pimpinan Bidang', 'pimpinan.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_anggota_bidang_ekonomi_dapat_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Anggota Bidang', 'anggota.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_admin_ditolak_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Admin', 'admin.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_bendahara_ditolak_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Bendahara', 'bendahara.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_penasihat_ditolak_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Penasihat', 'penasihat.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_penanggung_jawab_ditolak_membuka_dhawa_fest(): void
    {
        $pengguna = $this->buatAkun('Penanggung Jawab', 'pj.dhawa');

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_pimpinan_bidang_non_ekonomi_ditolak(): void
    {
        $pengguna = $this->buatAkun(
            'Pimpinan Bidang',
            'pimpinan.non-ekonomi',
            'Pendidikan'
        );

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_anggota_bidang_non_ekonomi_ditolak(): void
    {
        $pengguna = $this->buatAkun(
            'Anggota Bidang',
            'anggota.non-ekonomi',
            'Pendidikan'
        );

        $this->actingAs($pengguna)
            ->get(route('dhawa-fest.index'))
            ->assertForbidden();
    }

    public function test_penanggung_jawab_hanya_melihat_menu_yang_dapat_diakses(): void
    {
        $pengguna = $this->buatAkun('Penanggung Jawab', 'pj.sidebar');

        $this->actingAs($pengguna)
            ->get(route('dokumen.index'))
            ->assertOk()
            ->assertSee('Kalender Acara')
            ->assertSee('Struktur Organisasi')
            ->assertSee('Dokumen')
            ->assertDontSee('Kelola Akun')
            ->assertDontSee('Kelola Anggota')
            ->assertDontSee('Cari Keahlian')
            ->assertDontSee('Kelola Bidang')
            ->assertDontSee('Kelola Program Kerja')
            ->assertDontSee('Laporan Kegiatan')
            ->assertDontSee('Persuratan')
            ->assertDontSee('Arsip Data Lama')
            ->assertDontSee('Daftar Arsip Data');
    }

}
