<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-082 T-158: feature test catatan Sekretariat pada laporan (US-135).
 *
 * Yang dicek: baru, terbaca, kosong, bidang lain.
 */
class CatatanSekretariatTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $anggota;
    private int $idLaporan;

    // Sebelum tiap test: satu anggota dengan satu laporan.
    protected function setUp(): void
    {
        parent::setUp();

        $this->anggota = $this->buatAnggota('Bidang Uji T158', 'anggota_catatan158');

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $this->anggota->id_bidang,
            'nama_program'    => 'Program Uji',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Aula',
            'anggaran'        => 1000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $this->anggota->id_pengguna,
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Uji',
            'tanggal_mulai'    => '2026-11-10',
            'tanggal_selesai'  => '2026-11-12',
            'deskripsi'        => 'Deskripsi',
            'dibuat_oleh'      => $this->anggota->id_pengguna,
        ], 'id_kegiatan');

        $this->idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang'   => $this->anggota->id_bidang,
            'status'      => 'Diperiksa',
            'dibuat_oleh' => $this->anggota->id_pengguna,
        ], 'id_laporan_kegiatan');
    }

    // ---------- Fungsi bantu ----------

    private function buatAnggota(string $namaBidang, string $username): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', 'Anggota Bidang')->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => 'Anggota Bidang']);

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => DB::table('bidang')->insertGetId(['nama_bidang' => $namaBidang]),
        ]);
    }

    private function buatCatatan(): void
    {
        DB::table('catatan_laporan')->insert([
            'id_laporan_kegiatan' => $this->idLaporan,
            'isi'                 => 'Catatan dari Sekretariat.',
            'dibuat_oleh'         => $this->anggota->id_pengguna,
            'created_at'          => now(),
        ]);
    }

    private function bukaDaftar(Pengguna $pelaku)
    {
        return $this->actingAs($pelaku)->getJson(route('api.laporan-kegiatan.index'));
    }

    private function bukaDetail(Pengguna $pelaku)
    {
        return $this->actingAs($pelaku)->getJson(route('api.laporan-kegiatan.show', $this->idLaporan));
    }

    // ---------- 1. Baru ----------

    public function test_catatan_baru_ditandai_di_daftar(): void
    {
        $this->buatCatatan();

        $this->bukaDaftar($this->anggota)
            ->assertOk()
            ->assertJsonPath('data.0.ada_catatan_baru', 1);
    }

    // ---------- 2. Terbaca ----------

    public function test_catatan_jadi_terbaca_setelah_laporan_dibuka(): void
    {
        $this->buatCatatan();

        $this->bukaDetail($this->anggota)
            ->assertOk()
            ->assertJsonPath('catatan.0.isi', 'Catatan dari Sekretariat.');

        // Waktu baca terisi, dan tanda "baru" hilang dari daftar
        $this->assertNotNull(DB::table('catatan_laporan')->value('dibaca_pada'));
        $this->bukaDaftar($this->anggota)->assertJsonPath('data.0.ada_catatan_baru', 0);
    }

    public function test_timestamp_catatan_dikirim_dengan_timezone_utc(): void
    {
        $this->buatCatatan();

        $response = $this->bukaDetail($this->anggota)->assertOk();
        $createdAt = $response->json('catatan.0.created_at');

        $this->assertIsString($createdAt);
        $this->assertStringEndsWith('+00:00', $createdAt);
    }

    // ---------- 3. Kosong ----------

    public function test_laporan_tanpa_catatan(): void
    {
        $this->bukaDaftar($this->anggota)
            ->assertOk()
            ->assertJsonPath('data.0.ada_catatan_baru', 0);

        $this->bukaDetail($this->anggota)
            ->assertOk()
            ->assertJsonCount(0, 'catatan');
    }

    // ---------- 4. Bidang lain ----------

    public function test_bidang_lain_tidak_bisa_melihat_catatan(): void
    {
        $this->buatCatatan();
        $orangLain = $this->buatAnggota('Bidang Lain T158', 'lain_catatan158');

        $this->bukaDetail($orangLain)->assertNotFound();
        $this->bukaDaftar($orangLain)->assertOk()->assertJsonCount(0, 'data');

        // Catatan tetap belum terbaca
        $this->assertNull(DB::table('catatan_laporan')->value('dibaca_pada'));
    }
}