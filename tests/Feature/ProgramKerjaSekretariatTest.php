<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;

/**
 * T-120 (B-125): Pengujian fitur Program Kerja Sekretariat.
 * Fokus: otorisasi Sekretariat/Admin, daftar & total anggaran, tambah (store),
 * validasi input, ubah (update & ajukan ulang revisi), serta hapus lunak (destroy).
 */
class ProgramKerjaSekretariatTest extends TestCase
{
    use DatabaseTransactions;

    private function pastikanBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatBidangLain(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji120_' . Str::lower(Str::random(8));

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

    private function payloadValid(array $override = []): array
    {
        return array_merge([
            'nama_program'    => 'Rapat Koordinasi Sekretariat',
            'tujuan'          => 'Menyelaraskan agenda organisasi',
            'sasaran_peserta' => 'Pengurus Inti',
            'metode'          => 'Luring',
            'tanggal_mulai'   => now()->format('Y') . '-03-01',
            'tanggal_selesai' => now()->format('Y') . '-03-02',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 2500000,
            'keterangan'      => 'Catatan opsional',
        ], $override);
    }

        public function test_admin_dapat_menambah_program_dan_total_anggaran_bertambah(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $tahun = (int) now()->format('Y');

        $sebelum = (float) DB::table('program_kerja')
            ->where('id_bidang', $idSekretariat)->whereNull('dihapus_pada')
            ->whereYear('tanggal_mulai', $tahun)->sum('anggaran');

        $this->actingAs($admin)
            ->postJson(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program' => 'Program Admin Sekretariat',
                'anggaran'     => 2500000,
            ]))
            ->assertCreated()
            ->assertJsonPath('peran', 'Admin')
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('tahunAnggaran', $tahun);

        $this->assertDatabaseHas('program_kerja', [
            'id_bidang'    => $idSekretariat,
            'nama_program' => 'Program Admin Sekretariat',
            'status'       => 'Diajukan',
        ]);

        $sesudah = (float) DB::table('program_kerja')
            ->where('id_bidang', $idSekretariat)->whereNull('dihapus_pada')
            ->whereYear('tanggal_mulai', $tahun)->sum('anggaran');

        $this->assertEquals($sebelum + 2500000, $sesudah);
    }

    public function test_form_tambah_memuat_delapan_kolom_dan_keterangan(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $respons = $this->actingAs($admin)->get(route('program-kerja.sekretariat.create'))->assertOk();

        foreach (['nama_program', 'tujuan', 'sasaran_peserta', 'metode', 'tanggal_mulai',
                  'tanggal_selesai', 'tempat', 'anggaran', 'keterangan'] as $kolom) {
            $respons->assertSee('name="' . $kolom . '"', false);
        }
    }

    public static function kolomWajib(): array
    {
        return [
            'nama program'    => ['nama_program', 'Nama program wajib diisi'],
            'tujuan'          => ['tujuan', 'Tujuan wajib diisi'],
            'sasaran peserta' => ['sasaran_peserta', 'Sasaran peserta wajib diisi'],
            'metode'          => ['metode', 'Metode wajib diisi'],
            'tanggal mulai'   => ['tanggal_mulai', 'Tanggal mulai wajib diisi'],
            'tanggal selesai' => ['tanggal_selesai', 'Tanggal selesai wajib diisi'],
            'tempat'          => ['tempat', 'Tempat wajib diisi'],
            'anggaran'        => ['anggaran', 'Anggaran wajib diisi'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kolomWajib')]
    public function test_kolom_wajib_kosong_ditolak_dengan_pesan_per_kolom(string $kolom, string $pesan): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([$kolom => '']))
            ->assertSessionHasErrors([$kolom => $pesan]);
    }

    public function test_anggaran_bukan_angka_ditolak_dan_nol_diterima(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid(['anggaran' => 'abc']))
            ->assertSessionHasErrors(['anggaran' => 'Anggaran harus berupa angka']);

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program' => 'Program Anggaran Nol',
                'anggaran'     => 0,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_kerja', [
            'id_bidang'    => $idSekretariat,
            'nama_program' => 'Program Anggaran Nol',
        ]);
    }

    public function test_keterangan_boleh_kosong(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program' => 'Program Tanpa Keterangan',
                'keterangan'   => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_kerja', [
            'id_bidang'    => $idSekretariat,
            'nama_program' => 'Program Tanpa Keterangan',
            'keterangan'   => null,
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
    public function test_penambahan_tercatat_di_log_dengan_peran_yang_dipakai(string $peranAkun, string $peranLog): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $pelaku = $this->buatPengguna($peranAkun, $peranAkun === 'Admin' ? null : $idSekretariat);
        Log::spy();

        $id = $this->actingAs($pelaku)
            ->postJson(route('program-kerja.sekretariat.store'), $this->payloadValid())
            ->assertCreated()
            ->json('id_program_kerja');

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($pelaku, $peranLog, $idSekretariat, $id) {
                return $pesan === 'Program kerja Sekretariat ditambahkan'
                    && $konteks['pelaku_id'] === $pelaku->id_pengguna
                    && $konteks['peran'] === $peranLog
                    && $konteks['bidang'] === 'Sekretariat'
                    && (int) $konteks['id_bidang'] === $idSekretariat
                    && (int) $konteks['id_program_kerja'] === $id
                    && isset($konteks['dicatat_pada'])
                    && ! array_key_exists('tujuan', $konteks)
                    && ! array_key_exists('anggaran', $konteks);
            })
            ->once();
    }

    // ===== CSRF (AC 8) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_tambah_tanpa_token_csrf_ditolak(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid(['nama_program' => 'Tanpa Token']))
            ->assertStatus(419);

        $this->assertDatabaseMissing('program_kerja', ['nama_program' => 'Tanpa Token']);
    }

    public function test_tambah_dengan_token_csrf_salah_ditolak(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid(['nama_program' => 'Token Salah']))
            ->assertStatus(419);

        $this->assertDatabaseMissing('program_kerja', ['nama_program' => 'Token Salah']);
    }

    public function test_tambah_dengan_token_csrf_benar_diterima(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid(['nama_program' => 'Token Benar']))
            ->assertRedirect(route('program-kerja.sekretariat.index'));

        $this->assertDatabaseHas('program_kerja', ['nama_program' => 'Token Benar']);
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('program-kerja.sekretariat.index'))
            ->assertRedirect(route('login'));

        $this->post(route('program-kerja.sekretariat.store'), $this->payloadValid())
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_bidang_selain_sekretariat_ditolak_403(): void
    {
        $this->pastikanBidang('Sekretariat');
        $idEkonomi = $this->buatBidangLain('Ekonomi');
        $anggotaEkonomi = $this->buatPengguna('Anggota Bidang', $idEkonomi);

        $this->actingAs($anggotaEkonomi)
            ->get(route('program-kerja.sekretariat.index'))
            ->assertForbidden();

        $this->actingAs($anggotaEkonomi)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid())
            ->assertForbidden();
    }

    public function test_admin_dan_sekretariat_dapat_melihat_daftar_dan_total_anggaran(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        DB::table('program_kerja')->insert([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Sekretariat Uji',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Daring',
            'tanggal_mulai'   => now()->format('Y') . '-04-01',
            'tanggal_selesai' => now()->format('Y') . '-04-02',
            'tempat'          => 'Zoom',
            'anggaran'        => 1500000,
            'status'          => 'Diajukan',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.index'))
            ->assertOk()
            ->assertSee('Proker Sekretariat Uji');

        $this->actingAs($sekretariat)
            ->getJson(route('program-kerja.sekretariat.index'))
            ->assertOk()
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('totalAnggaran', 1500000);
    }

    /**
     * T-119: Pengujian form tambah Program Kerja Sekretariat.
     */
    public function test_admin_dapat_membuka_form_tambah_program_kerja_sekretariat(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertOk()
            ->assertSee('Tambah Program Kerja Sekretariat')
            ->assertSee('nama_program')
            ->assertSee('tujuan')
            ->assertSee('sasaran_peserta')
            ->assertSee('metode')
            ->assertSee('tanggal_mulai')
            ->assertSee('tanggal_selesai')
            ->assertSee('tempat')
            ->assertSee('anggaran')
            ->assertSee('keterangan')
            ->assertSee(route('program-kerja.sekretariat.store'));
    }

    public function test_anggota_sekretariat_dapat_membuka_form_tambah(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        $this->actingAs($sekretariat)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertOk()
            ->assertSee('Tambah Program Kerja Sekretariat');
    }

    public function test_pengguna_bidang_lain_tidak_dapat_membuka_form_tambah_sekretariat(): void
    {
        $this->pastikanBidang('Sekretariat');
        $idEkonomi = $this->buatBidangLain('Ekonomi');
        $anggotaEkonomi = $this->buatPengguna('Anggota Bidang', $idEkonomi);

        $this->actingAs($anggotaEkonomi)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertForbidden();
    }

    public function test_tambah_program_kerja_sekretariat_berhasil(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        $response = $this->actingAs($sekretariat)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program' => 'Arsip Digital Sekretariat',
            ]));

        $response->assertRedirect(route('program-kerja.sekretariat.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_kerja', [
            'id_bidang'    => $idSekretariat,
            'nama_program' => 'Arsip Digital Sekretariat',
            'status'       => 'Diajukan',
        ]);
    }

    public function test_validasi_input_tidak_valid_ditolak(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program'    => '',
                'tanggal_mulai'   => '2026-05-10',
                'tanggal_selesai' => '2026-05-01',
                'anggaran'        => -500,
            ]))
            ->assertSessionHasErrors(['nama_program', 'tanggal_selesai', 'anggaran']);
    }

    public function test_ubah_program_perlu_revisi_mengubah_status_menjadi_diajukan(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Awal',
            'tujuan'          => 'Tujuan awal',
            'sasaran_peserta' => 'Pengurus',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-06-01',
            'tanggal_selesai' => '2026-06-02',
            'tempat'          => 'Jakarta',
            'anggaran'        => 1000000,
            'status'          => 'Perlu Revisi',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $this->actingAs($admin)
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payloadValid([
                'nama_program' => 'Proker Diperbaiki',
            ]))
            ->assertRedirect(route('program-kerja.sekretariat.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program'     => 'Proker Diperbaiki',
            'status'           => 'Diajukan',
        ]);
    }

    public function test_hapus_lunak_menolak_tanpa_konfirmasi_dan_status_disetujui(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $idDisetujui = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Disetujui',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-07-01',
            'tanggal_selesai' => '2026-07-02',
            'tempat'          => 'Jakarta',
            'anggaran'        => 500000,
            'status'          => 'Disetujui',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $idDiajukan = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Diajukan',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-07-05',
            'tanggal_selesai' => '2026-07-06',
            'tempat'          => 'Jakarta',
            'anggaran'        => 500000,
            'status'          => 'Diajukan',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDisetujui), ['konfirmasi' => true])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDiajukan), ['konfirmasi' => false])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDiajukan), ['konfirmasi' => true])
            ->assertOk();

        $this->assertNotNull(
            DB::table('program_kerja')->where('id_program_kerja', $idDiajukan)->value('dihapus_pada')
        );
    }
}