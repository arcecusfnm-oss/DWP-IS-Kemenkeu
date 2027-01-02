<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Akun aktif berperan Pimpinan Bidang otomatis menjadi Ketua Bidang.
 */
class KetuaDariAkunTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private int $ekonomi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ekonomi = Bidang::firstOrCreate(['nama_bidang' => 'Ekonomi'])->id_bidang;
        $this->admin = $this->buatAkun('Admin', 'admin_uji', null);
    }

    private function buatAkun(string $peran, string $username, ?int $idBidang, string $status = 'aktif'): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap'           => 'Bu ' . ucfirst($username),
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Rahasia#12345',
            'status'                 => $status,
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => Peran::firstOrCreate(['nama_peran' => $peran])->id_peran,
            'id_bidang'              => $idBidang,
        ]);
    }

    private function buatAnggota(string $nama, array $tambahan = []): int
    {
        return DB::table('anggota')->insertGetId(array_merge([
            'nama_lengkap'  => $nama,
            'nomor_telepon' => '081234567890',
            'id_bidang'     => $this->ekonomi,
            'status'        => 'aktif',
            'dibuat_oleh'   => $this->admin->id_pengguna,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], $tambahan), 'id_anggota');
    }

    private function kartuEkonomi(): array
    {
        $respons = $this->actingAs($this->admin)
            ->getJson(route('api.struktur-organisasi'))
            ->assertOk();

        return collect($respons->json('data.bidang'))->firstWhere('nama', 'Ekonomi');
    }

    public function test_akun_pimpinan_langsung_jadi_ketua_di_bagan(): void
    {
        $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);

        $this->assertSame('Bu Pimpinan', $this->kartuEkonomi()['ketua']['nama']);
    }

    public function test_ketua_manual_lama_digantikan_akun_pimpinan(): void
    {
        $akun = $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);
        $this->buatAnggota('Data Pimpinan', ['id_pengguna' => $akun->id_pengguna]);
        $this->buatAnggota('Ketua Lama', ['jabatan_bidang' => 'ketua']);

        $jabatan = collect($this->kartuEkonomi()['anggota'])->pluck('jabatan', 'nama');

        $this->assertSame('Ketua Bidang', $jabatan['Data Pimpinan']);
        $this->assertSame('Anggota Bidang', $jabatan['Ketua Lama']);
    }

    public function test_pimpinan_nonaktif_tidak_dianggap_ketua(): void
    {
        $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi, 'nonaktif');
        $this->buatAnggota('Ketua Manual', ['jabatan_bidang' => 'ketua']);

        $this->assertSame('Ketua Manual', $this->kartuEkonomi()['ketua']['nama']);
    }

    private function peran(Pengguna $akun): string
    {
        return DB::table('pengguna as p')->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('p.id_pengguna', $akun->id_pengguna)->value('r.nama_peran');
    }

    private function dataAnggota(Pengguna $akun): object
    {
        return DB::table('anggota')->where('id_pengguna', $akun->id_pengguna)->first();
    }

    private function tetapkanKetua(int $idAnggota)
    {
        return $this->actingAs($this->admin)
            ->put(route('admin.bidang.ketua.update', $this->ekonomi), ['id_anggota' => $idAnggota]);
    }

    public function test_tetapkan_ketua_mengubah_peran_akun_dan_menurunkan_pimpinan_lama(): void
    {
        $lama = $this->buatAkun('Pimpinan Bidang', 'lama', $this->ekonomi);
        $baru = $this->buatAkun('Anggota Bidang', 'baru', $this->ekonomi);
        $idBaru = $this->buatAnggota('Data Baru', ['id_pengguna' => $baru->id_pengguna]);

        $this->tetapkanKetua($idBaru)->assertSessionHasNoErrors();

        $this->assertSame('Pimpinan Bidang', $this->peran($baru));
        $this->assertSame('Anggota Bidang', $this->peran($lama));
        $this->assertSame('Bu Baru', $this->kartuEkonomi()['ketua']['nama']);
    }

    public function test_ketua_manual_lama_bisa_ditetapkan_ulang_supaya_akunnya_ikut(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'suryani', $this->ekonomi);
        $id = $this->buatAnggota('Data Suryani', ['id_pengguna' => $akun->id_pengguna, 'jabatan_bidang' => 'ketua']);

        $this->tetapkanKetua($id)->assertSessionHasNoErrors();

        $this->assertSame('Pimpinan Bidang', $this->peran($akun));
    }

    public function test_peran_selain_anggota_bidang_tidak_diubah(): void
    {
        $id = $this->buatAnggota('Data Admin', ['id_pengguna' => $this->admin->id_pengguna]);

        $this->tetapkanKetua($id)->assertSessionHasNoErrors();

        $this->assertSame('Admin', $this->peran($this->admin));
    }

    public function test_ubah_peran_ke_pimpinan_menjadikan_ketua_dan_sebaliknya_melepas(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'naik', $this->ekonomi);
        $this->buatAnggota('Data Naik', ['id_pengguna' => $akun->id_pengguna]);
        $url = route('admin.akun.peran.update', $akun->id_pengguna);

        $this->actingAs($this->admin)->put($url, ['peran' => 'Pimpinan Bidang'])->assertSessionHasNoErrors();
        $this->assertSame('ketua', $this->dataAnggota($akun)->jabatan_bidang);

        $this->actingAs($this->admin)->put($url, ['peran' => 'Anggota Bidang'])->assertSessionHasNoErrors();
        $this->assertNull($this->dataAnggota($akun)->jabatan_bidang);
    }

    public function test_ubah_peran_ke_pimpinan_ditolak_kalau_bidangnya_sudah_punya(): void
    {
        Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan']);
        $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);
        $akun = $this->buatAkun('Anggota Bidang', 'kedua', $this->ekonomi);

        $this->actingAs($this->admin)
            ->put(route('admin.akun.peran.update', $akun->id_pengguna), ['peran' => 'Pimpinan Bidang'])
            ->assertSessionHasErrors('peran');

        $this->assertSame('Anggota Bidang', $this->peran($akun));
        $this->assertSame($this->ekonomi, (int) $akun->fresh()->id_bidang);
    }

    public function test_ubah_bidang_di_kelola_akun_memindahkan_data_anggota(): void
    {
        $pendidikan = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan'])->id_bidang;
        $akun = $this->buatAkun('Pimpinan Bidang', 'pindah', $this->ekonomi);
        $this->buatAnggota('Data Pindah', ['id_pengguna' => $akun->id_pengguna, 'jabatan_bidang' => 'ketua']);

        $this->actingAs($this->admin)
            ->put(route('admin.akun.update', $akun->id_pengguna), [
                'nama' => 'Bu Pindah', 'username' => 'pindah', 'bidang' => ['Pendidikan'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($pendidikan, (int) $this->dataAnggota($akun)->id_bidang);
        $this->assertSame('ketua', $this->dataAnggota($akun)->jabatan_bidang);
        $this->assertNull($this->kartuEkonomi()['ketua']);
    }

    public function test_pindah_bidang_di_kelola_anggota_melepas_peran_pimpinan(): void
    {
        $pendidikan = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan'])->id_bidang;
        $akun = $this->buatAkun('Pimpinan Bidang', 'pindah', $this->ekonomi);
        $id = $this->buatAnggota('Data Pindah', ['id_pengguna' => $akun->id_pengguna, 'jabatan_bidang' => 'ketua']);

        $this->actingAs($this->admin)
            ->put(route('admin.anggota.pindah-bidang', $id), ['id_bidang' => $pendidikan]);

        $this->assertSame('Anggota Bidang', $this->peran($akun));
        $this->assertNull($this->dataAnggota($akun)->jabatan_bidang);
    }

    public function test_kelola_bidang_tetap_menyediakan_ganti_ketua_untuk_ketua_dari_akun(): void
    {
        $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);

        $this->actingAs($this->admin)
            ->get(route('admin.bidang.index'))
            ->assertOk()
            ->assertSee('dari akun Pimpinan Bidang')
            ->assertSee('Ganti Ketua');
    }

    private function buatLewatFormulir(array $tambahan = [])
    {
        return $this->actingAs($this->admin)->post(route('admin.akun.store'), $tambahan + [
            'nama' => 'Bu Baru', 'username' => 'baru', 'peran' => 'Pimpinan Bidang',
            'password' => 'Rahasia#12345', 'bidang' => ['Ekonomi'],
        ]);
    }

    public function test_buat_akun_pimpinan_diperingatkan_kalau_ada_ketua_manual(): void
    {
        $lama = $this->buatAnggota('Ketua Manual', ['jabatan_bidang' => 'ketua']);

        $this->buatLewatFormulir()->assertSessionHasErrors('ganti_ketua');
        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'baru']);

        $this->buatLewatFormulir(['ganti_ketua' => '1'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengguna', ['nama_pengguna' => 'baru']);
        $this->assertDatabaseHas('anggota', ['id_anggota' => $lama, 'jabatan_bidang' => null]);
    }

    public function test_ubah_peran_diperingatkan_kalau_ada_ketua_manual(): void
    {
        $this->buatAnggota('Ketua Manual', ['jabatan_bidang' => 'ketua']);
        $akun = $this->buatAkun('Anggota Bidang', 'calon', $this->ekonomi);
        $url = route('admin.akun.peran.update', $akun->id_pengguna);

        $this->actingAs($this->admin)->put($url, ['peran' => 'Pimpinan Bidang'])
            ->assertSessionHasErrors('ganti_ketua');
        $this->assertSame('Anggota Bidang', $this->peran($akun));

        $this->actingAs($this->admin)->put($url, ['peran' => 'Pimpinan Bidang', 'ganti_ketua' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Pimpinan Bidang', $this->peran($akun));
    }

    public function test_pindah_bidang_akun_pimpinan_ke_bidang_berketua_manual_minta_persetujuan(): void
    {
        $pendidikan = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan'])->id_bidang;
        $this->buatAnggota('Ketua Manual', ['id_bidang' => $pendidikan, 'jabatan_bidang' => 'ketua']);
        $akun = $this->buatAkun('Pimpinan Bidang', 'pindah', $this->ekonomi);

        $this->actingAs($this->admin)
            ->put(route('admin.akun.bidang.update', $akun->id_pengguna), ['bidang' => ['Pendidikan']])
            ->assertRedirect(route('admin.akun.edit', $akun->id_pengguna))
            ->assertSessionHasErrors('ganti_ketua');

        $this->assertSame($this->ekonomi, (int) $akun->fresh()->id_bidang);
    }

    public function test_data_anggota_pimpinan_tidak_bisa_dihapus_sebelum_diganti(): void
    {
        $akun = $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);
        $id = $this->buatAnggota('Data Pimpinan', ['id_pengguna' => $akun->id_pengguna]);
        $hapus = fn () => $this->actingAs($this->admin)
            ->delete(route('admin.anggota.destroy', $id), ['konfirmasi_hapus' => '1']);

        $hapus()->assertSessionHas('galat');
        $this->assertNull($this->dataAnggota($akun)->dihapus_pada);

        $this->actingAs($this->admin)
            ->put(route('admin.akun.peran.update', $akun->id_pengguna), ['peran' => 'Anggota Bidang']);

        $hapus()->assertSessionHas('sukses');
        $this->assertNotNull($this->dataAnggota($akun)->dihapus_pada);
    }

    public function test_akun_ketua_tidak_bisa_dijadikan_wakil_ketua(): void
    {
        $akun = $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);
        $idAnggota = $this->buatAnggota('Data Pimpinan', ['id_pengguna' => $akun->id_pengguna]);

        $this->actingAs($this->admin)
            ->put(route('admin.bidang.wakil-ketua.update', $this->ekonomi), ['id_anggota' => $idAnggota])
            ->assertSessionHasErrors('id_anggota');
    }

    public function test_profil_akun_pimpinan_tertulis_ketua_bidang(): void
    {
        $akun = $this->buatAkun('Pimpinan Bidang', 'pimpinan', $this->ekonomi);
        $this->buatAnggota('Data Pimpinan', ['id_pengguna' => $akun->id_pengguna]);

        $anggota = $this->actingAs($akun)->get(route('profil-saya'))->viewData('anggota');

        $this->assertSame('Ketua Bidang', $anggota->posisi_kepengurusan);
    }
}
