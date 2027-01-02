<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Anggota tanpa akun dibuatkan akun saat Admin menyimpan datanya dengan tanggal lahir terisi.
 */
class AkunDariUbahAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private int $bidang;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (config('dwp.peran') as $peran) {
            Peran::firstOrCreate(['nama_peran' => $peran]);
        }

        $this->bidang = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan'])->id_bidang;
        $this->admin = Pengguna::create([
            'nama_lengkap' => 'Admin Uji', 'nama_pengguna' => 'admin_uji',
            'kata_sandi_hash' => 'Rahasia#12345', 'status' => 'aktif', 'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::where('nama_peran', 'Admin')->value('id_peran'), 'id_bidang' => null,
        ]);
    }

    private function buatAnggota(array $tambahan = []): int
    {
        return DB::table('anggota')->insertGetId(array_merge([
            'nama_lengkap' => 'Rina Putri', 'id_bidang' => $this->bidang, 'status' => 'aktif',
            'dibuat_oleh' => $this->admin->id_pengguna, 'created_at' => now(), 'updated_at' => now(),
        ], $tambahan), 'id_anggota');
    }

    private function simpan(int $id, ?string $tanggalLahir = '1985-08-17')
    {
        return $this->actingAs($this->admin)->put(route('admin.anggota.update', $id), [
            'nomor_telepon' => '081234567890', 'tanggal_lahir' => $tanggalLahir,
        ]);
    }

    private function akunAnggota(int $id): ?object
    {
        return DB::table('anggota as a')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'a.id_pengguna')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('a.id_anggota', $id)
            ->first(['p.nama_pengguna', 'p.kata_sandi_hash', 'p.perlu_ganti_kata_sandi', 'r.nama_peran']);
    }

    public function test_simpan_dengan_tanggal_lahir_membuat_akun_dan_menampilkan_kata_sandi_awal(): void
    {
        $id = $this->buatAnggota();

        $this->simpan($id)->assertSessionHas('akun_baru');

        $akun = $this->akunAnggota($id);
        $info = session('akun_baru');

        $this->assertSame('rina.putri', $akun->nama_pengguna);
        $this->assertSame('Anggota Bidang', $akun->nama_peran);
        $this->assertSame(1, (int) $akun->perlu_ganti_kata_sandi);
        $this->assertSame('rina.putri', $info['username']);
        $this->assertTrue(Hash::check($info['kata_sandi'], $akun->kata_sandi_hash));

        $this->actingAs($this->admin)
            ->get(route('admin.anggota.index'))
            ->assertSee('Akun Rina Putri sudah dibuat')
            ->assertSee($info['kata_sandi']);
    }

    public function test_tanpa_tanggal_lahir_akun_belum_dibuat_dan_alasannya_ditampilkan(): void
    {
        $id = $this->buatAnggota();

        $this->simpan($id, null)->assertSessionHas('akun_baru');

        $this->assertNull($this->akunAnggota($id));
        $this->assertSame('tanpa_akun', session('akun_baru')['status']);
    }

    public function test_anggota_yang_sudah_punya_akun_tidak_dibuatkan_lagi(): void
    {
        $id = $this->buatAnggota();
        $this->simpan($id);
        $jumlah = DB::table('pengguna')->count();

        $this->simpan($id)->assertSessionMissing('akun_baru');

        $this->assertSame($jumlah, DB::table('pengguna')->count());
    }

    public function test_ketua_tanpa_akun_menjadi_pimpinan_saat_akunnya_dibuat(): void
    {
        $id = $this->buatAnggota(['jabatan_bidang' => 'ketua']);

        $this->simpan($id);

        $this->assertSame('Pimpinan Bidang', $this->akunAnggota($id)->nama_peran);
    }
}
