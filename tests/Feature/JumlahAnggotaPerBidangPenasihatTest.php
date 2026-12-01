<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JumlahAnggotaPerBidangPenasihatTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $role): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $role]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Test ' . $role,
            'nama_pengguna' => 'uji.pa.' . uniqid(),
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($id);
    }

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatAnggota(int $adminId, int $bidangId, string $nama, string $status = 'aktif', bool $hapus = false): void
    {
        DB::table('anggota')->insert([
            'nama_lengkap' => $nama,
            'nomor_telepon' => '081234567890',
            'email' => uniqid() . '@example.test',
            'alamat_lengkap' => 'Alamat Test',
            'status' => $status,
            'id_bidang' => $bidangId,
            'dihapus_pada' => $hapus ? now() : null,
            'dibuat_oleh' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_penasihat_dapat_membuka_halaman_jumlah_anggota_bidang(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->actingAs($penasihat)
            ->get(route('penasihat.anggota-bidang.index'))
            ->assertOk()
            ->assertSee('Anggota Bidang')
            ->assertSee('Ringkasan jumlah anggota aktif pada setiap bidang');
    }

    public function test_role_lain_ditolak_membuka_halaman(): void
    {
        foreach (['Admin', 'Pimpinan Bidang', 'Anggota Bidang'] as $role) {
            $akun = $this->buatPengguna($role);

            $this->actingAs($akun)
                ->get(route('penasihat.anggota-bidang.index'))
                ->assertForbidden();
        }
    }

    public function test_guest_diarahkan_login(): void
    {
        $this->get(route('penasihat.anggota-bidang.index'))
            ->assertRedirect(route('login'));
    }

    public function test_api_mengembalikan_jumlah_anggota_aktif_per_bidang(): void
    {
        $admin = $this->buatPengguna('Admin');
        $penasihat = $this->buatPengguna('Penasihat');

        $ekonomi = $this->buatBidang('Ekonomi');
        $hukum = $this->buatBidang('Hukum');

        $this->buatAnggota($admin->id_pengguna, $ekonomi, 'Ani Aktif');
        $this->buatAnggota($admin->id_pengguna, $ekonomi, 'Budi Aktif');
        $this->buatAnggota($admin->id_pengguna, $ekonomi, 'Citra Nonaktif', 'nonaktif');
        $this->buatAnggota($admin->id_pengguna, $ekonomi, 'Dewi Terhapus', 'aktif', true);

        $response = $this->actingAs($penasihat)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertOk()
            ->assertJsonStructure([
                'statistik' => [
                    '*' => ['id_bidang', 'nama_bidang', 'jumlah_anggota'],
                ],
            ]);

        $statistik = collect($response->json('statistik'))
            ->keyBy('nama_bidang');

        $this->assertSame(2, (int) $statistik['Ekonomi']['jumlah_anggota']);
        $this->assertSame(0, (int) $statistik['Hukum']['jumlah_anggota']);
    }

    public function test_role_lain_dan_guest_ditolak_api(): void
    {
        foreach (['Pimpinan Bidang', 'Anggota Bidang'] as $role) {
            $akun = $this->buatPengguna($role);

            $this->actingAs($akun)
                ->getJson(route('api.statistik.anggota-per-bidang'))
                ->assertForbidden();
        }

        $this->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertForbidden();
    }
}
