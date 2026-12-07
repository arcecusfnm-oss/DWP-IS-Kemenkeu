<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Illuminate\Database\QueryException;

class HapusProgramKerjaTest extends TestCase
{
    use RefreshDatabase;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => $idBidang,
        ]);
    }

    private function buatPimpinan(int $idBidang, string $username = 'pimpinan_hapus087'): Pengguna
    {
        return $this->buatPengguna('Pimpinan Bidang', $idBidang, $username);
    }

    private function buatAnggota(int $idBidang, string $username = 'anggota_hapus087'): Pengguna
    {
        return $this->buatPengguna('Anggota Bidang', $idBidang, $username);
    }

    private function buatProgram(int $idBidang, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Uji Hapus',
            'tujuan'          => 'Tujuan pengujian penghapusan.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelatihan luring',
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-10',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 2500000,
            'keterangan'      => 'Data pengujian.',
            'status'          => 'Diajukan',
            'dibuat_oleh'     => $dibuatOleh,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], $ubah), 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Uji Hapus',
            'tanggal_mulai'    => '2026-12-02',
            'tanggal_selesai'  => '2026-12-03',
            'deskripsi'        => 'Kegiatan untuk pengujian.',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], $ubah), 'id_kegiatan');
    }

    private function hapus(Pengguna $pelaku, int $idProgram, array $data = [])
    {
        return $this->actingAs($pelaku)->deleteJson(
            route('program-kerja.destroy', ['id' => $idProgram]),
            array_merge(['konfirmasi' => true], $data)
        );
    }

    public function test_pimpinan_bidang_berhasil_menghapus_program_secara_lunak(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $this->hapus($pimpinan, $id)
            ->assertOk()
            ->assertJson([
                'pesan' => 'Program kerja berhasil dihapus.',
                'id_program_kerja' => $id,
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'nama_program' => 'Program Uji Hapus',
        ]);

        $this->assertNotNull(
            DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->value('dihapus_pada')
        );
    }

    public function test_penghapusan_program_ikut_menghapus_semua_kegiatan_aktifnya(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $kegiatan1 = $this->buatKegiatan($id, $pimpinan->id_pengguna);
        $kegiatan2 = $this->buatKegiatan($id, $pimpinan->id_pengguna, [
            'nama_kegiatan' => 'Kegiatan Kedua',
        ]);

        $this->hapus($pimpinan, $id)->assertOk();

        foreach ([$kegiatan1, $kegiatan2] as $idKegiatan) {
            $this->assertNotNull(
                DB::table('kegiatan')
                    ->where('id_kegiatan', $idKegiatan)
                    ->value('dihapus_pada')
            );
        }

        $waktuProgram = DB::table('program_kerja')
            ->where('id_program_kerja', $id)
            ->value('dihapus_pada');

        $waktuKegiatan = DB::table('kegiatan')
            ->where('id_kegiatan', $kegiatan1)
            ->value('dihapus_pada');

        $this->assertSame($waktuProgram, $waktuKegiatan);
    }

    public function test_kegiatan_yang_sudah_dihapus_tidak_diubah_kembali(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $waktuLama = '2026-11-01 10:00:00';

        $kegiatan = $this->buatKegiatan($id, $pimpinan->id_pengguna, [
            'dihapus_pada' => $waktuLama,
        ]);

        $this->hapus($pimpinan, $id)->assertOk();

        $this->assertSame(
            $waktuLama,
            DB::table('kegiatan')
                ->where('id_kegiatan', $kegiatan)
                ->value('dihapus_pada')
        );
    }

    public function test_program_tanpa_konfirmasi_ditolak_dan_tidak_dihapus(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $this->actingAs($pimpinan)
            ->deleteJson(route('program-kerja.destroy', ['id' => $id]), [
                'konfirmasi' => false,
            ])
            ->assertStatus(422)
            ->assertJson([
                'pesan' => 'Konfirmasi penghapusan program kerja diperlukan.',
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_berstatus_disetujui_tidak_dapat_dihapus(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna, [
            'status' => 'Disetujui',
        ]);

        $this->hapus($pimpinan, $id)
            ->assertStatus(422)
            ->assertJson([
                'pesan' => 'Program kerja yang sudah disetujui tidak dapat dihapus.',
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
            'status' => 'Disetujui',
        ]);
    }

    public function test_program_bidang_lain_ditolak_dan_tidak_dihapus(): void
    {
        $bidangSaya = $this->buatBidang('Sosial Budaya');
        $bidangLain = $this->buatBidang('Ekonomi');

        $pimpinan = $this->buatPimpinan($bidangSaya);
        $pemilik = $this->buatPimpinan($bidangLain, 'pimpinan_lain_hapus087');

        $id = $this->buatProgram($bidangLain, $pemilik->id_pengguna);

        $this->hapus($pimpinan, $id)->assertForbidden();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_yang_tidak_ditemukan_mengembalikan_404(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);

        $this->hapus($pimpinan, 99999)->assertNotFound();
    }

    public function test_pengguna_tanpa_bidang_ditolak(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $tanpaBidang = $this->buatPengguna(
            'Pimpinan Bidang',
            null,
            'pimpinan_tanpa_bidang_hapus087'
        );

        $this->hapus($tanpaBidang, $id)
            ->assertStatus(403)
            ->assertJson([
                'pesan' => 'Akun Anda belum terhubung dengan bidang.',
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    public function test_anggota_bidang_dapat_menghapus_program_bidangnya(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $anggota = $this->buatAnggota($bidang);
        $id = $this->buatProgram($bidang, $anggota->id_pengguna);

        $this->hapus($anggota, $id)->assertOk();

        $this->assertDatabaseMissing('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    public static function peranYangDitolak(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Bendahara' => ['Bendahara'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_pimpinan_dan_anggota_bidang_ditolak(string $peran): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $akun = $this->buatPengguna($peran, $bidang, 'akun_' . strtolower(str_replace(' ', '_', $peran)) . '_hapus087');

        $this->hapus($akun, $id)->assertForbidden();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $this->deleteJson(route('program-kerja.destroy', ['id' => $id]), [
            'konfirmasi' => true,
        ])->assertUnauthorized();
    }

    public function test_penghapusan_berhasil_dicatat_di_log(): void
    {
        Log::spy();

        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);

        $this->hapus($pimpinan, $id)->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($pimpinan, $bidang, $id) {
                return $pesan === 'Program kerja dihapus (hapus lunak)'
                    && $konteks['pelaku_id'] === $pimpinan->id_pengguna
                    && $konteks['pelaku_username'] === $pimpinan->nama_pengguna
                    && $konteks['peran'] === 'Pimpinan Bidang'
                    && (int) $konteks['id_program_kerja'] === $id
                    && (int) $konteks['id_bidang'] === $bidang;
            })
            ->once();
    }

        public function test_program_berstatus_perlu_revisi_dapat_dihapus(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna, [
            'status' => 'Perlu Revisi',
        ]);

        $this->hapus($pimpinan, $id)->assertOk();

        $this->assertNotNull(
            DB::table('program_kerja')->where('id_program_kerja', $id)->value('dihapus_pada')
        );
    }

    public function test_program_terhapus_tidak_tampil_di_daftar_bidang_seluruh_bidang_dan_riwayat(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $admin = $this->buatPengguna('Admin', null, 'admin_hapus087');
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna, [
            'nama_program' => 'Program Khusus Uji Hilang',
        ]);

        $this->actingAs($pimpinan)->get(route('program-kerja.bidang-saya'))
            ->assertOk()->assertSee('Program Khusus Uji Hilang');
        $this->actingAs($admin)->get(route('admin.program-kerja.index'))
            ->assertOk()->assertSee('Program Khusus Uji Hilang');
        $this->actingAs($pimpinan)->get(route('program-kerja.riwayat', ['tahun' => 2026]))
            ->assertOk()->assertSee('Program Khusus Uji Hilang');

        $this->hapus($pimpinan, $id)->assertOk();

        $this->actingAs($pimpinan)->get(route('program-kerja.bidang-saya'))
            ->assertOk()->assertDontSee('Program Khusus Uji Hilang');
        $this->actingAs($admin)->get(route('admin.program-kerja.index'))
            ->assertOk()->assertDontSee('Program Khusus Uji Hilang');
        $this->actingAs($pimpinan)->get(route('program-kerja.riwayat', ['tahun' => 2026]))
            ->assertOk()->assertDontSee('Program Khusus Uji Hilang');
    }

    public function test_galat_server_menampilkan_pesan_dan_program_tidak_terhapus(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);
        $this->buatKegiatan($id, $pimpinan->id_pengguna);

        DB::listen(function ($query) {
            if (str_contains($query->sql, 'update `kegiatan`')) {
                throw new QueryException('mysql', $query->sql, [], new \Exception('Simulasi galat server.'));
            }
        });

        $isi = $this->hapus($pimpinan, $id)
            ->assertStatus(500)
            ->assertJson(['pesan' => 'Program kerja belum bisa dihapus. Silakan coba lagi.'])
            ->getContent();

        $this->assertStringNotContainsString('SQL', $isi);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'dihapus_pada' => null,
        ]);
    }

    // ===== CSRF (AC 7) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_hapus_tanpa_token_csrf_ditolak(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($pimpinan)
            ->delete(route('program-kerja.destroy', ['id' => $id]), ['konfirmasi' => true])
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'dihapus_pada' => null]);
    }

    public function test_hapus_dengan_token_csrf_salah_ditolak(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($pimpinan)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->delete(route('program-kerja.destroy', ['id' => $id]), ['konfirmasi' => true])
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'dihapus_pada' => null]);
    }

    public function test_hapus_dengan_token_csrf_benar_diterima(): void
    {
        $bidang = $this->buatBidang('Sosial Budaya');
        $pimpinan = $this->buatPimpinan($bidang);
        $id = $this->buatProgram($bidang, $pimpinan->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($pimpinan)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->delete(route('program-kerja.destroy', ['id' => $id]), ['konfirmasi' => true])
            ->assertRedirect(route('program-kerja.bidang-saya'));

        $this->assertNotNull(
            DB::table('program_kerja')->where('id_program_kerja', $id)->value('dihapus_pada')
        );
    }
}
