<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-092 (B-084): validasi dan hak akses laporan realisasi yang belum ditutup
 * LaporanRealisasiTest dan UploadDokumentasiRealisasiTest.
 */
class LaporanRealisasiAksesTest extends TestCase
{
    use RefreshDatabase;

    private const ISIAN = [
        'judul_kegiatan' => 'Bakti Sosial',
        'penjelasan_singkat' => 'Kegiatan berjalan lancar.',
        'tanggal' => '2026-12-20',
    ];

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        static $urut = 0;
        $urut++;

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji ' . $urut,
            'nama_pengguna' => 'uji_realisasi_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatLaporan(int $idBidang, string $penjelasan, string $status = 'Draf'): int
    {
        return DB::table('laporan_realisasi')->insertGetId([
            'id_bidang' => $idBidang,
            'judul_kegiatan' => 'Kegiatan Uji',
            'penjelasan_singkat' => $penjelasan,
            'tanggal' => '2026-12-20',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_realisasi');
    }

    public function test_penjelasan_berisi_spasi_saja_ditolak_dengan_galat_di_kolomnya(): void
    {
        $anggota = $this->buatPengguna('Anggota Bidang', $this->buatBidang('Bidang A'));

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-realisasi.store'), ['penjelasan_singkat' => '   '] + self::ISIAN)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('penjelasan_singkat')
            ->assertJsonMissingValidationErrors(['judul_kegiatan', 'tanggal']);

        $this->assertDatabaseCount('laporan_realisasi', 0);
    }

    public function test_berkas_exe_berganti_nama_jadi_jpg_ditolak(): void
    {
        Storage::fake('local');
        $bidang = $this->buatBidang('Bidang A');
        $id = $this->buatLaporan($bidang, 'Uji berkas palsu.');

        $this->actingAs($this->buatPengguna('Anggota Bidang', $bidang))
            ->post(
                route('api.laporan-realisasi.dokumentasi.store', $id),
                ['foto' => UploadedFile::fake()->createWithContent('foto.jpg', "MZ\x90\x00\x03\x00\x00\x00")],
                ['Accept' => 'application/json']
            )
            ->assertUnprocessable();

        $this->assertDatabaseCount('dokumentasi_realisasi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_bidang_dan_pengisi_diambil_dari_akun_bukan_dari_kiriman(): void
    {
        $bidangA = $this->buatBidang('Bidang A');
        $bidangB = $this->buatBidang('Bidang B');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidangA);

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-realisasi.store'), self::ISIAN + [
                'id_bidang' => $bidangB,
                'dibuat_oleh' => 999999,
                'status' => 'Terkirim',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('laporan_realisasi', [
            'id_bidang' => $bidangA,
            'dibuat_oleh' => $anggota->id_pengguna,
            'status' => 'Draf',
        ]);
    }

    public static function peranTanpaHakTulis(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Bendahara' => ['Bendahara'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
        ];
    }

    #[DataProvider('peranTanpaHakTulis')]
    public function test_peran_tanpa_hak_tidak_bisa_menulis_atau_membuka_formulir(string $peran): void
    {
        Storage::fake('local');
        $bidang = $this->buatBidang('Bidang A');
        $id = $this->buatLaporan($bidang, 'Laporan bidang A.');
        $this->actingAs($this->buatPengguna($peran, $bidang));

        $this->get(route('laporan-realisasi.index'))->assertForbidden();
        $this->postJson(route('api.laporan-realisasi.store'), self::ISIAN)->assertForbidden();
        $this->postJson(route('api.laporan-realisasi.dokumentasi.store', $id), [
            'foto' => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'),
        ])->assertForbidden();

        $this->assertDatabaseCount('laporan_realisasi', 1);
        $this->assertDatabaseCount('dokumentasi_realisasi', 0);
    }

    public static function peranPembaca(): array
    {
        return ['Admin' => ['Admin'], 'Penasihat' => ['Penasihat']];
    }

    #[DataProvider('peranPembaca')]
    public function test_admin_dan_penasihat_dapat_membaca_semua_laporan_termasuk_draf(string $peran): void
    {
        $bidang = $this->buatBidang('Bidang A');
        $draf = $this->buatLaporan($bidang, 'Masih draf.');
        $terkirim = $this->buatLaporan($bidang, 'Sudah terkirim.', 'Terkirim');
        $this->actingAs($this->buatPengguna($peran));

        $this->getJson(route('api.laporan-realisasi.show', $draf))->assertOk();
        $this->getJson(route('api.laporan-realisasi.show', $terkirim))->assertOk();

        $daftar = $this->getJson(route('api.laporan-realisasi.index'))->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(
            [$draf, $terkirim],
            array_column($daftar, 'id_laporan_realisasi')
        );
    }

    public static function peranTanpaHakBaca(): array
    {
        return [
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Bendahara' => ['Bendahara'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
        ];
    }

    #[DataProvider('peranTanpaHakBaca')]
    public function test_peran_selain_admin_penasihat_dan_anggota_bidang_ditolak_membaca(string $peran): void
    {
        $bidang = $this->buatBidang('Bidang A');
        $id = $this->buatLaporan($bidang, 'Laporan draf.');

        $this->actingAs($this->buatPengguna($peran, $bidang))
            ->getJson(route('api.laporan-realisasi.index'))
            ->assertForbidden();

        $this->actingAs($this->buatPengguna($peran, $bidang))
            ->getJson(route('api.laporan-realisasi.show', $id))
            ->assertForbidden();
    }

    public function test_tanpa_sesi_diarahkan_ke_login_dan_api_ditolak(): void
    {
        $this->get(route('laporan-realisasi.index'))->assertRedirect(route('login'));
        $this->getJson(route('api.laporan-realisasi.index'))->assertUnauthorized();
        $this->postJson(route('api.laporan-realisasi.store'), self::ISIAN)->assertUnauthorized();

        $this->assertDatabaseCount('laporan_realisasi', 0);
    }

    public function test_daftar_di_halaman_hanya_berisi_laporan_bidang_sendiri(): void
    {
        $bidangA = $this->buatBidang('Bidang A');
        $bidangB = $this->buatBidang('Bidang B');
        $this->buatLaporan($bidangA, 'Laporan milik bidang A.');
        $this->buatLaporan($bidangB, 'Laporan milik bidang B.');

        $this->actingAs($this->buatPengguna('Anggota Bidang', $bidangA))
            ->get(route('laporan-realisasi.index'))
            ->assertOk()
            ->assertSee('Laporan milik bidang A.')
            ->assertDontSee('Laporan milik bidang B.');
    }

    public function test_simpan_tanpa_token_csrf_ditolak(): void
    {
        $anggota = $this->buatPengguna('Anggota Bidang', $this->buatBidang('Bidang A'));

        // CSRF dilewati di env "testing", jadi dipindah ke "local" agar middleware aktif.
        $this->app->detectEnvironment(fn () => 'local');

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-realisasi.store'), self::ISIAN)
            ->assertStatus(419);

        $this->assertDatabaseCount('laporan_realisasi', 0);
    }
}
