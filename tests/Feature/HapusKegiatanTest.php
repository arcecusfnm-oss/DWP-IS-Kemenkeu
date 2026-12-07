<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-097 (B-050): feature test hapus kegiatan pada program kerja.
 * Mencakup US-142 dan AC B-050 no. 1 (sisi server), 2, 3, 4, 5, 7.
 * AC no. 1 (dialog konfirmasi tampil) dan no. 6 (ponsel 375 px) urusan tampilan,
 * jadi dicek di uji manual T-098.
 */
class HapusKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_GAGAL_UMUM = 'Kegiatan belum bisa dihapus. Silakan coba lagi.';

    // ===== helper =====

        public function test_kegiatan_terhapus_hilang_dari_daftar_dan_kegiatan_lain_tetap_tampil(): void
    {
        [$pengguna, $idProgram, $idKegiatan] = $this->skenario();
        $idTetap = $this->buatKegiatan($idProgram, $pengguna->id_pengguna, 'Kegiatan Tetap Ada');
        DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->update(['nama_kegiatan' => 'Kegiatan Akan Dihapus']);

        $this->actingAs($pengguna)->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Kegiatan Akan Dihapus')
            ->assertSee('Kegiatan Tetap Ada');

        $this->actingAs($pengguna)
            ->delete($this->urlHapus($idKegiatan), ['konfirmasi' => 1])
            ->assertRedirect(route('kegiatan.index'))
            ->assertSessionHas('sukses', 'Kegiatan berhasil dihapus.');

        $this->actingAs($pengguna)->get(route('kegiatan.index'))
            ->assertOk()
            ->assertDontSee('Kegiatan Akan Dihapus')
            ->assertSee('Kegiatan Tetap Ada');

        $this->assertNull($this->barisKegiatan($idTetap)->dihapus_pada);
    }

    public function test_kegiatan_bidang_lain_tidak_tampil_di_daftar_sehingga_tombol_hapus_tidak_ada(): void
    {
        [$pemilik, $idProgram] = $this->skenario('Anggota Bidang', 'pemilik.daftar');
        $this->buatKegiatan($idProgram, $pemilik->id_pengguna, 'Kegiatan Milik Pemilik');

        $bidangLain = $this->buatBidang('Bidang Pengintai');
        $pengintai = $this->buatPengguna('Anggota Bidang', 'pengintai', $bidangLain->id_bidang);

        $this->actingAs($pengintai)->get(route('kegiatan.index'))
            ->assertOk()
            ->assertDontSee('Kegiatan Milik Pemilik');
    }
    
    private function buatPengguna(string $namaPeran, string $username, ?int $idBidang = null): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => $idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function buatBidang(string $nama): Bidang
    {
        return Bidang::create(['nama_bidang' => $nama]);
    }

    /**
     * Kolom mengikuti migration program_kerja (T-80). 'status' dan 'keterangan'
     * tidak diisi karena punya default / nullable.
     */
    private function buatProgramKerja(int $idBidang, int $dibuatOleh, string $nama = 'Program Uji'): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan program uji',
            'sasaran_peserta' => 'Seluruh anggota',
            'metode' => 'Tatap muka',
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-06-30',
            'tempat' => 'Aula',
            'anggaran' => 1000000,
            'dibuat_oleh' => $dibuatOleh,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh, string $nama = 'Kegiatan Uji'): int
    {
        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => $nama,
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-03-02',
            'deskripsi' => 'Deskripsi rahasia kegiatan',
            'dibuat_oleh' => $dibuatOleh,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function barisKegiatan(int $id): object
    {
        return DB::table('kegiatan')->where('id_kegiatan', $id)->first();
    }

    private function urlHapus(int|string $id): string
    {
        return "/kegiatan/{$id}";
    }

    /**
     * Skenario standar: satu bidang, satu program, satu kegiatan, satu pengguna bidang itu.
     *
     * @return array{0: Pengguna, 1: int, 2: int, 3: Bidang}
     */
    private function skenario(string $namaPeran = 'Anggota Bidang', string $username = 'anggota.hapus'): array
    {
        $bidang = $this->buatBidang('Bidang ' . $username);
        $pengguna = $this->buatPengguna($namaPeran, $username, $bidang->id_bidang);
        $idProgram = $this->buatProgramKerja($bidang->id_bidang, $pengguna->id_pengguna);
        $idKegiatan = $this->buatKegiatan($idProgram, $pengguna->id_pengguna);

        return [$pengguna, $idProgram, $idKegiatan, $bidang];
    }

    public static function peranBoleh(): array
    {
        return [
            'Anggota Bidang' => ['Anggota Bidang'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
        ];
    }

    // ===== berhasil (AC 1 sisi server) =====

    #[DataProvider('peranBoleh')]
    public function test_pengguna_bidang_pemilik_dapat_menghapus_kegiatan_lewat_json(string $namaPeran): void
    {
        [$pengguna, $idProgram, $idKegiatan] = $this->skenario($namaPeran, 'pemilik.json');

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk()
            ->assertJsonPath('pesan', 'Kegiatan berhasil dihapus.')
            ->assertJsonPath('id_kegiatan', $idKegiatan)
            ->assertJsonPath('id_program_kerja', $idProgram);

        $this->assertNotNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_hapus_lewat_form_biasa_redirect_ke_daftar_kegiatan_dengan_pesan_sukses(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        $this->actingAs($pengguna)
            ->delete($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertRedirect(route('kegiatan.index'))
            ->assertSessionHas('sukses', 'Kegiatan berhasil dihapus.');
    }

    public function test_parameter_confirm_juga_diterima_sebagai_konfirmasi(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['confirm' => 'true'])
            ->assertOk();

        $this->assertNotNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_hapus_adalah_hapus_lunak_baris_tetap_ada_di_database(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk();

        $this->assertDatabaseHas('kegiatan', ['id_kegiatan' => $idKegiatan]);
        $this->assertNotNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    // ===== konfirmasi di server (AC 1) =====

    public function test_tanpa_konfirmasi_ditolak_dan_kegiatan_tetap_ada(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan))
            ->assertStatus(500)
            ->assertJsonPath('pesan', 'Konfirmasi penghapusan kegiatan diperlukan.');

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_konfirmasi_bernilai_salah_ditolak(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        foreach (['false', '0', 'tidak', ''] as $nilai) {
            $this->actingAs($pengguna)
                ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => $nilai])
                ->assertStatus(500);
        }

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_tanpa_konfirmasi_lewat_form_biasa_kembali_dengan_pesan_galat(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();

        $this->actingAs($pengguna)
            ->from('/kegiatan')
            ->delete($this->urlHapus($idKegiatan))
            ->assertRedirect('/kegiatan')
            ->assertSessionHas('galat', 'Konfirmasi penghapusan kegiatan diperlukan.');

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    // ===== bidang lain ditolak (AC 2) =====

    public function test_kegiatan_pada_program_bidang_lain_ditolak_di_server(): void
    {
        [, , $idKegiatan] = $this->skenario('Anggota Bidang', 'pemilik.lain');

        $bidangLain = $this->buatBidang('Bidang Penyusup');
        $penyusup = $this->buatPengguna('Anggota Bidang', 'penyusup', $bidangLain->id_bidang);

        $this->actingAs($penyusup)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(500)
            ->assertJsonPath('pesan', self::PESAN_GAGAL_UMUM);

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_pimpinan_bidang_lain_juga_ditolak(): void
    {
        [, , $idKegiatan] = $this->skenario('Anggota Bidang', 'pemilik.pimpinan');

        $bidangLain = $this->buatBidang('Bidang Pimpinan Lain');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', 'pimpinan.lain', $bidangLain->id_bidang);

        $this->actingAs($pimpinan)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(500);

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_penolakan_bidang_lain_dicatat_sebagai_peringatan_bukan_info(): void
    {
        [, , $idKegiatan] = $this->skenario('Anggota Bidang', 'pemilik.log');

        $bidangLain = $this->buatBidang('Bidang Log Lain');
        $penyusup = $this->buatPengguna('Anggota Bidang', 'penyusup.log', $bidangLain->id_bidang);
        Log::spy();

        $this->actingAs($penyusup)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(500);

        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('info');
    }

    public function test_akun_tanpa_bidang_ditolak(): void
    {
        [, , $idKegiatan] = $this->skenario('Anggota Bidang', 'pemilik.tanpa');
        $tanpaBidang = $this->buatPengguna('Anggota Bidang', 'tanpa.bidang', null);

        $this->actingAs($tanpaBidang)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(500)
            ->assertJsonPath('pesan', 'Akun Anda belum terhubung dengan bidang.');

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    // ===== RBAC =====

    public function test_peran_selain_pimpinan_dan_anggota_bidang_ditolak(): void
    {
        [, , $idKegiatan, $bidang] = $this->skenario('Anggota Bidang', 'pemilik.rbac');

        foreach (['Admin', 'Sekretariat', 'Penasihat', 'Bendahara'] as $i => $namaPeran) {
            // Bidang disamakan supaya penolakan murni karena peran, bukan karena bidang.
            $akun = $this->buatPengguna($namaPeran, 'rbac.hapus.' . $i, $bidang->id_bidang);

            $this->actingAs($akun)
                ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
                ->assertForbidden();
        }

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        [, , $idKegiatan] = $this->skenario();

        $this->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])->assertUnauthorized();
        $this->delete($this->urlHapus($idKegiatan), ['konfirmasi' => true])->assertRedirect(route('login'));

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    // ===== tidak ada / sudah terhapus (AC 3) =====

    public function test_hapus_kegiatan_yang_tidak_ada_menghasilkan_404(): void
    {
        [$pengguna] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus(9999), ['konfirmasi' => true])
            ->assertNotFound();
    }

    public function test_hapus_kegiatan_yang_sudah_terhapus_menghasilkan_404(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();
        $this->actingAs($pengguna);

        $this->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])->assertOk();
        $waktuHapus = $this->barisKegiatan($idKegiatan)->dihapus_pada;

        $this->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])->assertNotFound();

        // Hapus kedua tidak menimpa waktu hapus pertama.
        $this->assertSame($waktuHapus, $this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_id_bukan_angka_tidak_menjangkau_controller(): void
    {
        [$pengguna] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson('/kegiatan/abc', ['konfirmasi' => true])
            ->assertNotFound();
    }

    public function test_pesan_404_umum_tanpa_detail_teknis(): void
    {
        [$pengguna] = $this->skenario();

        $isi = $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus(9999), ['konfirmasi' => true])
            ->assertNotFound()
            ->getContent();

        $this->assertStringNotContainsString('SQL', $isi);
        $this->assertStringNotContainsString('kegiatan.', $isi);
        $this->assertStringNotContainsString('QueryException', $isi);
    }

    // ===== log, program induk, kegiatan lain (AC 4, AC 5) =====

    public function test_penghapusan_tercatat_di_log_tanpa_data_sensitif(): void
    {
        [$pengguna, $idProgram, $idKegiatan] = $this->skenario('Anggota Bidang', 'log.hapus');
        Log::spy();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($pengguna, $idProgram, $idKegiatan) {
                $json = json_encode($konteks);

                return $pesan === 'Kegiatan program kerja dihapus (hapus lunak)'
                    && $konteks['pelaku_id'] === $pengguna->id_pengguna
                    && $konteks['id_program_kerja'] === $idProgram
                    && $konteks['id_kegiatan'] === $idKegiatan
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'Kegiatan Uji')
                    && ! str_contains($json, 'Deskripsi rahasia')
                    && ! str_contains($json, 'Rahasia123');
            })
            ->once();
    }

    public function test_hapus_ditolak_tidak_dicatat_sebagai_berhasil(): void
    {
        [$pengguna] = $this->skenario();
        Log::spy();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus(9999), ['konfirmasi' => true])
            ->assertNotFound();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus(9999))
            ->assertStatus(500);

        Log::shouldNotHaveReceived('info');
    }

    public function test_program_induk_tidak_ikut_terhapus(): void
    {
        [$pengguna, $idProgram, $idKegiatan, $bidang] = $this->skenario();

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk();

        $program = DB::table('program_kerja')->where('id_program_kerja', $idProgram)->first();

        $this->assertNotNull($program);
        $this->assertSame($bidang->id_bidang, (int) $program->id_bidang);

        // Jika tabel program_kerja punya kolom hapus lunak, harus tetap kosong.
        foreach (['dihapus_pada', 'deleted_at'] as $kolom) {
            if (property_exists($program, $kolom)) {
                $this->assertNull($program->{$kolom});
            }
        }
    }

    public function test_kegiatan_lain_pada_program_yang_sama_tidak_terpengaruh(): void
    {
        [$pengguna, $idProgram, $idKegiatan] = $this->skenario();
        $lainA = $this->buatKegiatan($idProgram, $pengguna->id_pengguna, 'Kegiatan A');
        $lainB = $this->buatKegiatan($idProgram, $pengguna->id_pengguna, 'Kegiatan B');

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk();

        $this->assertNotNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
        $this->assertNull($this->barisKegiatan($lainA)->dihapus_pada);
        $this->assertNull($this->barisKegiatan($lainB)->dihapus_pada);
        $this->assertSame(
            2,
            DB::table('kegiatan')->where('id_program_kerja', $idProgram)->whereNull('dihapus_pada')->count()
        );
    }

    public function test_kegiatan_pada_program_bidang_lain_tidak_terpengaruh(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario('Anggota Bidang', 'pemilik.utama');
        [, , $idKegiatanLain] = $this->skenario('Anggota Bidang', 'pemilik.lainnya');

        $this->actingAs($pengguna)
            ->deleteJson($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertOk();

        $this->assertNull($this->barisKegiatan($idKegiatanLain)->dihapus_pada);
    }

    // ===== CSRF (AC 7) =====

    /**
     * Laravel melewati verifikasi CSRF saat unit test. Lingkungan dipindah ke 'local'
     * hanya untuk uji ini supaya middleware CSRF aktif seperti di produksi.
     */
    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_hapus_tanpa_token_csrf_ditolak(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();
        $this->aktifkanCsrf();

        $this->actingAs($pengguna)
            ->delete($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(419);

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_hapus_dengan_token_csrf_salah_ditolak(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();
        $this->aktifkanCsrf();

        $this->actingAs($pengguna)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->delete($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertStatus(419);

        $this->assertNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }

    public function test_hapus_dengan_token_csrf_benar_diterima(): void
    {
        [$pengguna, , $idKegiatan] = $this->skenario();
        $this->aktifkanCsrf();

        $this->actingAs($pengguna)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->delete($this->urlHapus($idKegiatan), ['konfirmasi' => true])
            ->assertRedirect(route('kegiatan.index'));

        $this->assertNotNull($this->barisKegiatan($idKegiatan)->dihapus_pada);
    }
}