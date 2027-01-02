<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-018 T-003: smoke test endpoint struktur organisasi. Self-contained.
 * Test lengkap (T-005) dikerjakan terpisah.
 */
class StrukturOrganisasiTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Bidang::firstOrCreate(['nama_bidang' => 'Sekretariat']);
        Bidang::firstOrCreate(['nama_bidang' => 'Bendahara']);
        Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji A']);

        $this->admin = $this->buatAkun('Admin', 'admin_uji');

        DB::table('jabatan_dwp')->insert([
            ['nama_jabatan' => 'Ketua DWP',      'jenis' => 'ketua',       'urutan' => 1, 'id_anggota' => null, 'created_at' => now(), 'updated_at' => now()],
            ['nama_jabatan' => 'Wakil Ketua I',  'jenis' => 'wakil_ketua', 'urutan' => 1, 'id_anggota' => null, 'created_at' => now(), 'updated_at' => now()],
            ['nama_jabatan' => 'Wakil Ketua II', 'jenis' => 'wakil_ketua', 'urutan' => 2, 'id_anggota' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function buatAkun(string $peran, string $username): Pengguna
    {
        $p = Peran::firstOrCreate(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => ucfirst(str_replace('_', ' ', $username)),
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Rahasia#12345',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $p->id_peran,
            'id_bidang'              => null,
        ]);
    }

    public function test_pengguna_login_dapat_melihat_struktur(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.ketua_dwp.jabatan', 'Ketua DWP')
            ->assertJsonCount(2, 'data.wakil_ketua_dwp')
            ->assertJsonPath('data.sekretariat.nama', 'Sekretariat')
            ->assertJsonPath('data.bendahara.nama', 'Bendahara');
    }

    public function test_jabatan_kosong_tampil_aman_dengan_nama_null(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.ketua_dwp.nama', null)
            ->assertJsonPath('data.wakil_ketua_dwp.0.nama', null);
    }

    public function test_bidang_baru_muncul_otomatis_dan_tidak_dobel_dengan_sekretariat_bendahara(): void
    {
        Bidang::create(['nama_bidang' => 'Bidang Baru']);

        $respons = $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk();

        $nama = collect($respons->json('data.bidang'))->pluck('nama')->all();

        $this->assertContains('Bidang Baru', $nama);
        $this->assertContains('Bidang Uji A', $nama);
        $this->assertNotContains('Sekretariat', $nama);
        $this->assertNotContains('Bendahara', $nama);
    }

    public function test_respons_tanpa_data_pribadi(): void
    {
        $json = json_encode($this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->json());

        foreach (['nomor_telepon', 'alamat', 'email', 'kata_sandi', 'tanggal_lahir', 'foto'] as $kunci) {
            $this->assertStringNotContainsString($kunci, $json);
        }
    }

    public function test_penasihat_tampil_dari_akun_aktif_tanpa_data_anggota(): void
    {
        $this->buatAkun('Penasihat', 'penasihat_aktif');
        $this->buatAkun('Penasihat', 'penasihat_mati')->update(['status' => 'nonaktif']);

        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonCount(1, 'data.penasihat')
            ->assertJsonPath('data.penasihat.0.nama', 'Penasihat aktif');
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.struktur-organisasi'))->assertUnauthorized();
    }

    /**
     * B-018 T-004: feature test endpoint struktur organisasi. Self-contained.
     */
    public function test_semua_peran_dapat_melihat_struktur(): void
    {
        foreach (config('dwp.peran') as $i => $namaPeran) {
            $akun = $this->buatAkun($namaPeran, 'peran_uji_' . $i);

            $this->actingAs($akun)
                ->getJson(route('api.struktur-organisasi'))
                ->assertOk()
                ->assertJsonPath('data.ketua_dwp.jabatan', 'Ketua DWP');
        }
    }

    private function buatPejabat(string $peran, string $username, string $jabatan, array $bidang = []): Pengguna
    {
        $akun = $this->buatAkun($peran, $username);

        DB::table('jabatan_dwp')->where('nama_jabatan', $jabatan)->update(['id_pengguna' => $akun->id_pengguna]);

        foreach ($bidang as $nama) {
            DB::table('pengguna_bidang')->insert([
                'id_pengguna' => $akun->id_pengguna,
                'id_bidang'   => Bidang::where('nama_bidang', $nama)->value('id_bidang'),
            ]);
        }

        return $akun;
    }

    public function test_nama_pejabat_tampil_saat_jabatan_terisi(): void
    {
        $this->buatPejabat('Ketua DWP', 'bu_ketua', 'Ketua DWP');
        $this->buatPejabat('Penanggung Jawab', 'bu_wakil_satu', 'Wakil Ketua I');

        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.ketua_dwp.nama', 'Bu ketua')
            ->assertJsonPath('data.wakil_ketua_dwp.0.nama', 'Bu wakil satu')
            ->assertJsonPath('data.wakil_ketua_dwp.1.nama', null); // Wakil Ketua II masih kosong
    }

    public function test_bidang_mengikuti_akun_wakil_ketua(): void
    {
        $this->buatPejabat('Penanggung Jawab', 'bu_wakil_dua', 'Wakil Ketua II', ['Bidang Uji A', 'Sekretariat']);
        $idWakil = DB::table('jabatan_dwp')->where('nama_jabatan', 'Wakil Ketua II')->value('id_jabatan');

        $respons = $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.sekretariat.id_wakil', $idWakil)
            ->assertJsonPath('data.bendahara.id_wakil', null);

        $bidang = collect($respons->json('data.bidang'))->firstWhere('nama', 'Bidang Uji A');
        $this->assertSame($idWakil, $bidang['id_wakil']);
    }

    public function test_pejabat_nonaktif_terhapus_atau_ganti_peran_tampil_kosong(): void
    {
        $this->buatPejabat('Ketua DWP', 'bu_nonaktif', 'Ketua DWP')->update(['status' => 'nonaktif']);
        DB::table('pengguna')
            ->where('id_pengguna', $this->buatPejabat('Penanggung Jawab', 'bu_terhapus', 'Wakil Ketua I')->id_pengguna)
            ->update(['dihapus_pada' => now()]);
        $this->buatPejabat('Anggota Bidang', 'bu_pindah_peran', 'Wakil Ketua II');

        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.ketua_dwp.nama', null)
            ->assertJsonPath('data.wakil_ketua_dwp.0.nama', null)
            ->assertJsonPath('data.wakil_ketua_dwp.1.nama', null);
    }

    public function test_anggota_sekretariat_dikirim_ke_bagan(): void
    {
        DB::table('anggota')->insert([
            'nama_lengkap'   => 'Bu Sekretaris',
            'nomor_telepon'  => '081234567890',
            'id_bidang'      => Bidang::where('nama_bidang', 'Sekretariat')->value('id_bidang'),
            'jabatan_bidang' => 'ketua',
            'status'         => 'aktif',
            'dibuat_oleh'    => $this->admin->id_pengguna,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk()
            ->assertJsonPath('data.sekretariat.ketua.nama', 'Bu Sekretaris')
            ->assertJsonPath('data.sekretariat.jumlah_anggota', 1);
    }

    public function test_pengguna_login_dapat_membuka_halaman_bagan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('struktur-organisasi'))
            ->assertOk()
            ->assertSee('Struktur Organisasi')
            ->assertSee('Bidang Organisasi')
            ->assertSee('Memuat struktur organisasi');
    }

    public function test_tanpa_sesi_tidak_dapat_membuka_halaman_bagan(): void
    {
        $this->get(route('struktur-organisasi'))
            ->assertStatus(302);
    }

}