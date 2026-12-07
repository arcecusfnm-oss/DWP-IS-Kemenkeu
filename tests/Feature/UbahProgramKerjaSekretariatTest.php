<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class UbahProgramKerjaSekretariatTest extends TestCase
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
        $nama = 'uji125_' . Str::lower(Str::random(8));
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

        public function test_perubahan_tampil_di_daftar_program_sekretariat(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'nama_program' => 'Program Tampil Di Daftar',
            ]))
            ->assertRedirect(route('program-kerja.sekretariat.index'));

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.index', ['cari' => 'Program Tampil Di Daftar']))
            ->assertOk()
            ->assertSee('Program Tampil Di Daftar')
            ->assertDontSee('Program Sekretariat Awal');
    }

    public function test_perubahan_tidak_valid_membuat_data_lama_tetap(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'nama_program'    => '',
                'tanggal_mulai'   => '2026-12-20',
                'tanggal_selesai' => '2026-12-10',
                'anggaran'        => -1,
            ]))
            ->assertSessionHasErrors(['nama_program', 'tanggal_selesai', 'anggaran']);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program'     => 'Program Sekretariat Awal',
            'tanggal_mulai'    => '2026-12-10',
            'tanggal_selesai'  => '2026-12-11',
            'anggaran'         => 1500000,
        ]);
    }

    public static function peranPelakuLog(): array
    {
        return [
            'admin'                      => ['Admin', 'Admin'],
            'anggota bidang sekretariat' => ['Anggota Bidang', 'Anggota Bidang Sekretariat'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('peranPelakuLog')]
    public function test_perubahan_tercatat_di_log_dengan_peran_yang_dipakai(string $peranAkun, string $peranLog): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $pelaku = $this->pengguna($peranAkun, $peranAkun === 'Admin' ? null : $idBidang);
        $idProgram = $this->program($idBidang, $pelaku->id_pengguna);
        Log::spy();

        $this->actingAs($pelaku)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($pelaku, $peranLog, $idBidang, $idProgram) {
                return $pesan === 'Program kerja Sekretariat diubah'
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

    public function test_galat_server_menampilkan_pesan_dan_isian_tidak_hilang(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        DB::beforeExecuting(function ($sql) {
            if (str_contains($sql, 'update `program_kerja`')) {
                throw new QueryException('mysql', $sql, [], new \Exception('Simulasi galat server.'));
            }
        });

        $this->actingAs($admin)
            ->from(route('program-kerja.sekretariat.edit', ['id' => $idProgram]))
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'nama_program' => 'Isian Tidak Boleh Hilang',
            ]))
            ->assertRedirect(route('program-kerja.sekretariat.edit', ['id' => $idProgram]))
            ->assertSessionHas('galat', \App\Support\PesanHasilSimpan::GAGAL)
            ->assertSessionHasInput('nama_program', 'Isian Tidak Boleh Hilang');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program'     => 'Program Sekretariat Awal',
        ]);
    }

    // ===== CSRF (AC 7) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_ubah_tanpa_token_csrf_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $idProgram, 'nama_program' => 'Program Sekretariat Awal']);
    }

    public function test_ubah_dengan_token_csrf_salah_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $idProgram, 'nama_program' => 'Program Sekretariat Awal']);
    }

    public function test_ubah_dengan_token_csrf_benar_diterima(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertRedirect(route('program-kerja.sekretariat.index'));

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $idProgram, 'nama_program' => 'Program Sekretariat Diperbarui']);
    }

    private function program(int $idBidang, int $pembuat, array $override = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang' => $idBidang,
            'dibuat_oleh' => $pembuat,
            'nama_program' => 'Program Sekretariat Awal',
            'tujuan' => 'Tujuan awal program',
            'sasaran_peserta' => 'Pengurus inti',
            'metode' => 'Luring',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1500000,
            'keterangan' => 'Keterangan awal',
            'status' => 'Diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ], $override), 'id_program_kerja');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'nama_program' => 'Program Sekretariat Diperbarui',
            'tujuan' => 'Tujuan program yang sudah diperbarui',
            'sasaran_peserta' => 'Seluruh pengurus',
            'metode' => 'Daring',
            'tanggal_mulai' => '2026-12-15',
            'tanggal_selesai' => '2026-12-16',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 3000000,
            'keterangan' => 'Keterangan terbaru',
        ], $override);
    }

    public function test_admin_dapat_mengubah_program_sekretariat(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertOk()
            ->assertJsonPath('id_program_kerja', $idProgram)
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('status', 'Diajukan');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program' => 'Program Sekretariat Diperbarui',
            'tujuan' => 'Tujuan program yang sudah diperbarui',
            'sasaran_peserta' => 'Seluruh pengurus',
            'metode' => 'Daring',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 3000000,
            'keterangan' => 'Keterangan terbaru',
        ]);
    }

    public function test_anggota_bidang_sekretariat_dapat_mengubah_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $anggota = $this->pengguna('Anggota Bidang', $idBidang);
        $idProgram = $this->program($idBidang, $anggota->id_pengguna);

        $this->actingAs($anggota)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertOk()
            ->assertJsonPath('peran', 'Anggota Bidang Sekretariat');
    }

    public function test_pimpinan_bidang_sekretariat_dapat_mengubah_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $pimpinan = $this->pengguna('Pimpinan Bidang', $idBidang);
        $idProgram = $this->program($idBidang, $pimpinan->id_pengguna);

        $this->actingAs($pimpinan)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertOk()
            ->assertJsonPath('peran', 'Pimpinan Bidang Sekretariat');
    }

    public function test_program_bidang_lain_tidak_dapat_diubah(): void
    {
        $idSekretariat = $this->bidang('Sekretariat');
        $idBidangLain = $this->bidang('Ekonomi');
        $admin = $this->pengguna('Admin');
        $anggota = $this->pengguna('Anggota Bidang', $idSekretariat);
        $idProgram = $this->program($idBidangLain, $admin->id_pengguna);

        $this->actingAs($anggota)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertForbidden();
    }

    public function test_program_tidak_ditemukan_dan_program_terhapus_menghasilkan_404(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', 999999), $this->payload())
            ->assertNotFound();

        DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertNotFound();
    }

    public function test_validasi_menolak_kolom_wajib_kosong(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'nama_program' => '',
                'tujuan' => '',
                'sasaran_peserta' => '',
                'metode' => '',
                'tanggal_mulai' => '',
                'tanggal_selesai' => '',
                'tempat' => '',
                'anggaran' => '',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama_program',
                'tujuan',
                'sasaran_peserta',
                'metode',
                'tanggal_mulai',
                'tanggal_selesai',
                'tempat',
                'anggaran',
            ]);
    }

    public function test_validasi_menolak_tanggal_selesai_sebelum_tanggal_mulai(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-19',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_selesai']);
    }

    public function test_validasi_menolak_anggaran_negatif_dan_format_tanggal_salah(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload([
                'anggaran' => -100,
                'tanggal_mulai' => '15-12-2026',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['anggaran', 'tanggal_mulai']);
    }

    public function test_program_perlu_revisi_diajukan_kembali_setelah_diubah(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna, [
            'status' => 'Perlu Revisi',
            'catatan_revisi' => 'Perbaiki tujuan program',
        ]);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertOk()
            ->assertJsonPath('status', 'Diajukan');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'status' => 'Diajukan',
        ]);
    }

    public function test_tidak_ada_perubahan_tidak_mengubah_data_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $data = [
            'nama_program' => 'Program Sekretariat Awal',
            'tujuan' => 'Tujuan awal program',
            'sasaran_peserta' => 'Pengurus inti',
            'metode' => 'Luring',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1500000,
            'keterangan' => 'Keterangan awal',
        ];
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $data)
            ->assertOk()
            ->assertJsonPath('pesan', 'Tidak ada perubahan pada program kerja Sekretariat.');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program' => 'Program Sekretariat Awal',
            'status' => 'Diajukan',
        ]);
    }

    public function test_peran_yang_bukan_pengelola_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $penasihat = $this->pengguna('Penasihat');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($penasihat)
            ->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertForbidden();
    }

    public function test_tamu_tidak_dapat_mengubah_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->putJson(route('program-kerja.sekretariat.update', $idProgram), $this->payload())
            ->assertUnauthorized();
    }
}
