<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class HapusProgramKerjaSekretariatTest extends TestCase
{
    use DatabaseTransactions;

    private function bidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function pengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $nama = 'uji130_' . Str::lower(Str::random(8));
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function program(int $idBidang, int $pembuat, array $override = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang' => $idBidang,
            'dibuat_oleh' => $pembuat,
            'nama_program' => 'Program Sekretariat untuk Dihapus',
            'tujuan' => 'Tujuan program',
            'sasaran_peserta' => 'Pengurus',
            'metode' => 'Luring',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'Diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ], $override), 'id_program_kerja');
    }

        public function test_program_terhapus_hilang_dari_daftar_dan_riwayat_tetapi_tersimpan(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna, [
            'nama_program'    => 'Program Sekretariat Hilang Uji',
            'tanggal_mulai'   => '2031-06-01',
            'tanggal_selesai' => '2031-06-02',
        ]);

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.index', ['cari' => 'Hilang Uji']))
            ->assertOk()->assertSee('Program Sekretariat Hilang Uji');
        $this->actingAs($admin)
            ->get(route('program-kerja.riwayat', ['tahun' => 2031]))
            ->assertOk()->assertSee('Program Sekretariat Hilang Uji');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => true])
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.index', ['cari' => 'Hilang Uji']))
            ->assertOk()->assertDontSee('Program Sekretariat Hilang Uji');
        $this->actingAs($admin)
            ->get(route('program-kerja.riwayat', ['tahun' => 2031]))
            ->assertOk()->assertDontSee('Program Sekretariat Hilang Uji');

        $this->assertNotNull(
            DB::table('program_kerja')->where('id_program_kerja', $idProgram)->value('dihapus_pada')
        );
    }

    public static function peranPelakuLog(): array
    {
        return [
            'admin'                      => ['Admin', 'Admin'],
            'anggota bidang sekretariat' => ['Anggota Bidang', 'Anggota Bidang Sekretariat'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('peranPelakuLog')]
    public function test_penghapusan_tercatat_di_log_dengan_peran_yang_dipakai(string $peranAkun, string $peranLog): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $pelaku = $this->pengguna($peranAkun, $peranAkun === 'Admin' ? null : $idBidang);
        $idProgram = $this->program($idBidang, $pelaku->id_pengguna);
        Log::spy();

        $this->actingAs($pelaku)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => true])
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($pelaku, $peranLog, $idBidang, $idProgram) {
                return $pesan === 'Program kerja Sekretariat dihapus (hapus lunak)'
                    && $konteks['pelaku_id'] === $pelaku->id_pengguna
                    && $konteks['peran'] === $peranLog
                    && $konteks['bidang'] === 'Sekretariat'
                    && (int) $konteks['id_bidang'] === $idBidang
                    && (int) $konteks['id_program_kerja'] === $idProgram
                    && isset($konteks['dicatat_pada'])
                    && ! array_key_exists('tujuan', $konteks)
                    && ! array_key_exists('anggaran', $konteks);
            })
            ->once();
    }

    public function test_galat_server_menampilkan_pesan_dan_program_tetap_ada(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        // Program sudah di-update dalam transaksi, lalu update kegiatan gagal: harus rollback.
        DB::beforeExecuting(function ($sql) {
            if (str_contains($sql, 'update `kegiatan`')) {
                throw new QueryException('mysql', $sql, [], new \Exception('Simulasi galat server.'));
            }
        });

        $isi = $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => true])
            ->assertStatus(500)
            ->assertJsonPath('pesan', 'Program kerja Sekretariat belum bisa dihapus. Silakan coba lagi.')
            ->getContent();

        $this->assertStringNotContainsString('SQL', $isi);
        $this->assertNull(
            DB::table('program_kerja')->where('id_program_kerja', $idProgram)->value('dihapus_pada')
        );
    }

    // ===== CSRF (AC 7) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_hapus_tanpa_token_csrf_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->delete(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => 1])
            ->assertStatus(419);

        $this->assertNull(DB::table('program_kerja')->where('id_program_kerja', $idProgram)->value('dihapus_pada'));
    }

    public function test_hapus_dengan_token_csrf_salah_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->delete(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => 1])
            ->assertStatus(419);

        $this->assertNull(DB::table('program_kerja')->where('id_program_kerja', $idProgram)->value('dihapus_pada'));
    }

    public function test_hapus_dengan_token_csrf_benar_diterima(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->delete(route('program-kerja.sekretariat.destroy', $idProgram), ['konfirmasi' => 1])
            ->assertRedirect(route('program-kerja.sekretariat.index'));

        $this->assertNotNull(DB::table('program_kerja')->where('id_program_kerja', $idProgram)->value('dihapus_pada'));
    }

    public function test_admin_dapat_menghapus_program_sekretariat_secara_lunak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('id_program_kerja', $idProgram)
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('peran', 'Admin');

        $this->assertNotNull(
            DB::table('program_kerja')
                ->where('id_program_kerja', $idProgram)
                ->value('dihapus_pada')
        );
    }

    public function test_anggota_bidang_sekretariat_dapat_menghapus_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $anggota = $this->pengguna('Anggota Bidang', $idBidang);
        $idProgram = $this->program($idBidang, $anggota->id_pengguna);

        $this->actingAs($anggota)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('peran', 'Anggota Bidang Sekretariat');

        $this->assertNotNull(
            DB::table('program_kerja')
                ->where('id_program_kerja', $idProgram)
                ->value('dihapus_pada')
        );
    }

    public function test_kegiatan_aktif_ikut_dihapus_lunak_bersama_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Sekretariat',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'deskripsi' => 'Deskripsi kegiatan',
            'dibuat_oleh' => $admin->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk();

        $this->assertNotNull(
            DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->value('dihapus_pada')
        );
    }

    public function test_kegiatan_yang_sudah_terhapus_tidak_diubah(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $waktuHapusLama = now()->subDays(2);

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan yang Sudah Dihapus',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'deskripsi' => 'Deskripsi kegiatan',
            'dibuat_oleh' => $admin->id_pengguna,
            'dihapus_pada' => $waktuHapusLama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk();

        $this->assertEquals(
            $waktuHapusLama->toDateTimeString(),
            DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->value('dihapus_pada')
        );
    }

    public function test_penghapusan_ditolak_tanpa_konfirmasi(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => false,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_disetujui_tidak_dapat_dihapus(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna, [
            'status' => 'Disetujui',
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_bidang_lain_tidak_dapat_dihapus(): void
    {
        $idSekretariat = $this->bidang('Sekretariat');
        $idBidangLain = $this->bidang('Ekonomi');
        $admin = $this->pengguna('Admin');
        $anggota = $this->pengguna('Anggota Bidang', $idSekretariat);
        $idProgram = $this->program($idBidangLain, $admin->id_pengguna);

        $this->actingAs($anggota)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_tidak_ditemukan_dan_sudah_terhapus_menghasilkan_404(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', 999999), [
                'konfirmasi' => true,
            ])
            ->assertNotFound();

        DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertNotFound();
    }

    public function test_peran_yang_bukan_pengelola_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $penasihat = $this->pengguna('Penasihat');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($penasihat)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertForbidden();
    }

    public function test_tamu_tidak_dapat_menghapus_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
            'konfirmasi' => true,
        ])->assertUnauthorized();
    }
}
