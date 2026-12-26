<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-098 (B-085, US-152): tautan laporan kegiatan ke laporan realisasi. */
class TautanLaporanRealisasiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'api.laporan-kegiatan.laporan-realisasi.';

    private int $bidang;
    private Pengguna $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bidang = $this->buatBidang('Bidang A');
        $this->anggota = $this->buatPengguna('Anggota Bidang', $this->bidang);
    }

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
            'nama_pengguna' => 'uji_tautan_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatLaporanKegiatan(int $idBidang, string $status = 'Draf'): int
    {
        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji',
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Langsung',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat' => 'Aula',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $this->anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Uji',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-30',
            'deskripsi' => 'Deskripsi uji',
            'dibuat_oleh' => $this->anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang' => $idBidang,
            'judul_kegiatan' => 'Laporan Uji',
            'tanggal_kegiatan' => '2026-11-10',
            'penjelasan_singkat' => 'Penjelasan uji.',
            'status' => $status,
            'dibuat_oleh' => $this->anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    private function buatRealisasi(int $idBidang, string $judul = 'Realisasi Uji'): int
    {
        return DB::table('laporan_realisasi')->insertGetId([
            'id_bidang' => $idBidang,
            'judul_kegiatan' => $judul,
            'penjelasan_singkat' => 'Isi realisasi.',
            'tanggal' => '2026-12-20',
            'status' => 'Draf',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_realisasi');
    }

    private function tautkan(int $idLaporan, ?int $idRealisasi)
    {
        return $this->actingAs($this->anggota)->putJson(
            route(self::URL . 'update', $idLaporan),
            ['laporan_realisasi_id' => $idRealisasi]
        );
    }

    private function assertTautan(int $idLaporan, ?int $idRealisasi): void
    {
        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'laporan_realisasi_id' => $idRealisasi,
        ]);
    }

    public function test_pilihan_hanya_berisi_realisasi_bidang_sendiri(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);
        $milik = $this->buatRealisasi($this->bidang);
        $this->buatRealisasi($this->buatBidang('Bidang B'));

        $respons = $this->actingAs($this->anggota)
            ->getJson(route(self::URL . 'show', $laporan))
            ->assertOk()
            ->assertJsonPath('boleh_menautkan', true)
            ->assertJsonPath('laporan_realisasi', null);

        $this->assertSame([$milik], array_column($respons->json('pilihan'), 'id_laporan_realisasi'));
    }

    public function test_tautan_valid_tersimpan_tampil_dan_status_laporan_tetap(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang, 'Terkirim');
        $realisasi = $this->buatRealisasi($this->bidang, 'Bakti Sosial');

        $this->tautkan($laporan, $realisasi)
            ->assertOk()
            ->assertJsonPath('laporan_realisasi.id_laporan_realisasi', $realisasi);

        $this->assertTautan($laporan, $realisasi);
        $this->assertDatabaseHas('laporan_kegiatan', ['id_laporan_kegiatan' => $laporan, 'status' => 'Terkirim']);

        $this->getJson(route(self::URL . 'show', $laporan))
            ->assertOk()
            ->assertJsonPath('laporan_realisasi.judul_kegiatan', 'Bakti Sosial')
            ->assertJsonPath('laporan_realisasi.jumlah_foto', 0);
    }

    public function test_tautan_dapat_diganti_lalu_dikosongkan(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);
        $pertama = $this->buatRealisasi($this->bidang);
        $kedua = $this->buatRealisasi($this->bidang);

        $this->tautkan($laporan, $pertama)->assertOk();
        $this->tautkan($laporan, $kedua)->assertOk();
        $this->assertTautan($laporan, $kedua);

        $this->tautkan($laporan, null)->assertOk()->assertJsonPath('laporan_realisasi', null);
        $this->assertTautan($laporan, null);
    }

    public function test_realisasi_bidang_lain_ditolak_dan_tautan_lama_tetap(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);
        $milik = $this->buatRealisasi($this->bidang);
        $asing = $this->buatRealisasi($this->buatBidang('Bidang B'));
        $this->tautkan($laporan, $milik)->assertOk();

        $this->tautkan($laporan, $asing)->assertForbidden();

        $this->assertTautan($laporan, $milik);
    }

    public function test_realisasi_tidak_ada_atau_kolom_tidak_dikirim_ditolak(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);

        $this->tautkan($laporan, 999999)->assertUnprocessable();

        $this->actingAs($this->anggota)
            ->putJson(route(self::URL . 'update', $laporan), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('laporan_realisasi_id');

        $this->assertTautan($laporan, null);
    }

    public function test_laporan_kegiatan_bidang_lain_tidak_dapat_dilihat_atau_diubah(): void
    {
        $asing = $this->buatLaporanKegiatan($this->buatBidang('Bidang B'));
        $realisasi = $this->buatRealisasi($this->bidang);

        $this->tautkan($asing, $realisasi)->assertNotFound();
        $this->getJson(route(self::URL . 'show', $asing))->assertNotFound();

        $this->assertTautan($asing, null);
    }

    public static function peranTanpaHakTaut(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
        ];
    }

    #[DataProvider('peranTanpaHakTaut')]
    public function test_peran_selain_anggota_bidang_tidak_bisa_menautkan(string $peran): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);
        $realisasi = $this->buatRealisasi($this->bidang);

        $this->actingAs($this->buatPengguna($peran, $this->bidang))
            ->putJson(route(self::URL . 'update', $laporan), ['laporan_realisasi_id' => $realisasi])
            ->assertForbidden();

        $this->assertTautan($laporan, null);
    }

    public function test_admin_melihat_tautan_tanpa_pilihan_dan_draf_tersembunyi(): void
    {
        $realisasi = $this->buatRealisasi($this->bidang);
        $terkirim = $this->buatLaporanKegiatan($this->bidang, 'Terkirim');
        $draf = $this->buatLaporanKegiatan($this->bidang);
        DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $terkirim)
            ->update(['laporan_realisasi_id' => $realisasi]);

        $this->actingAs($this->buatPengguna('Admin'))
            ->getJson(route(self::URL . 'show', $terkirim))
            ->assertOk()
            ->assertJsonPath('laporan_realisasi.id_laporan_realisasi', $realisasi)
            ->assertJsonPath('boleh_menautkan', false)
            ->assertJsonPath('pilihan', []);

        $this->getJson(route(self::URL . 'show', $draf))->assertNotFound();
    }

    public function test_komponen_tautan_tampil_di_halaman_laporan_kegiatan(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);

        $this->actingAs($this->anggota)
            ->get(route('laporan-kegiatan.index'))
            ->assertOk()
            ->assertSee('window.kotakTautanRealisasi', false);

        $this->get(route('laporan-kegiatan.ubah', $laporan))
            ->assertOk()
            ->assertSee("kotakTautanRealisasi({$laporan}, { diFormulir: true })", false);
    }

    public function test_menautkan_tanpa_token_csrf_ditolak(): void
    {
        $laporan = $this->buatLaporanKegiatan($this->bidang);
        $realisasi = $this->buatRealisasi($this->bidang);

        // CSRF dilewati di env "testing", jadi dipindah ke "local" agar middleware aktif.
        $this->app->detectEnvironment(fn () => 'local');

        $this->tautkan($laporan, $realisasi)->assertStatus(419);

        $this->assertTautan($laporan, null);
    }
}
