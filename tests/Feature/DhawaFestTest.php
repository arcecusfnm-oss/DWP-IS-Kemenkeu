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

    private function buatAkun(string $namaPeran, string $username): Pengguna
    {
        $peran = Peran::firstOrCreate([
            'nama_peran' => $namaPeran,
        ]);

        $bidang = Bidang::firstOrCreate([
            'nama_bidang' => 'Bidang Uji Dhawa Fest',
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

    public function test_admin_dapat_membuka_halaman_dhawa_fest(): void
    {
        $admin = $this->buatAkun('Admin', 'admin.dhawa');

        $this->actingAs($admin)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_bendahara_dapat_membuka_halaman_dhawa_fest(): void
    {
        $bendahara = $this->buatAkun('Bendahara', 'bendahara.dhawa');

        $this->actingAs($bendahara)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_penasihat_dapat_membuka_halaman_dhawa_fest(): void
    {
        $penasihat = $this->buatAkun('Penasihat', 'penasihat.dhawa');

        $this->actingAs($penasihat)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_pimpinan_bidang_dapat_membuka_halaman_dhawa_fest(): void
    {
        $pimpinan = $this->buatAkun('Pimpinan Bidang', 'pimpinan.dhawa');

        $this->actingAs($pimpinan)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }

    public function test_anggota_bidang_dapat_membuka_halaman_dhawa_fest(): void
    {
        $anggota = $this->buatAkun('Anggota Bidang', 'anggota.dhawa');

        $this->actingAs($anggota)
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->assertSee('Dhawa Fest')
            ->assertSee('Under Construction');
    }
}
