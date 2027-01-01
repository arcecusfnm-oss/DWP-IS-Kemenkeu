<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * B-058 T-019: feature test unggah foto dokumentasi laporan (US-129).
 *
 * Yang dicek: JPG, PNG, terlalu besar, tipe palsu, bidang lain.
 */
class UnggahDokumentasiLaporanTest extends TestCase
{
    use RefreshDatabase;

    // Beberapa byte pertama file asli, supaya dikenali sebagai JPG atau PNG.
    private const ISI_JPG = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00";
    private const ISI_PNG = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR";

    private Pengguna $anggota;
    private int $idLaporan;

    // Sebelum tiap test: satu anggota dengan satu laporan Draf.
    protected function setUp(): void
    {
        parent::setUp();

        // Disk palsu, jadi foto test tidak masuk ke folder proyek.
        Storage::fake('local');

        $this->anggota = $this->buatAnggota('Bidang Uji T019', 'anggota_foto019');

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
            'status'      => 'Draf',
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

    private function unggah(string $namaFile, string $isi, ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->anggota)->postJson(
            route('api.laporan-kegiatan.dokumentasi.store', $this->idLaporan),
            ['foto' => UploadedFile::fake()->createWithContent($namaFile, $isi)]
        );
    }

    private function pastikanTidakAdaFoto(): void
    {
        $this->assertDatabaseCount('dokumentasi_laporan', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ---------- 1. JPG ----------

    public function test_foto_jpg_berhasil_diunggah(): void
    {
        $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();

        $this->assertDatabaseHas('dokumentasi_laporan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'mime_type'           => 'image/jpeg',
        ]);
        $this->assertTrue(Storage::disk('local')->exists(DB::table('dokumentasi_laporan')->value('path_file')));
    }

    // ---------- 2. PNG ----------

    public function test_foto_png_berhasil_diunggah(): void
    {
        $this->unggah('foto.png', self::ISI_PNG)->assertCreated();

        $this->assertDatabaseHas('dokumentasi_laporan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'mime_type'           => 'image/png',
        ]);
        $this->assertTrue(Storage::disk('local')->exists(DB::table('dokumentasi_laporan')->value('path_file')));
    }

    // ---------- 3. Terlalu besar ----------

    public function test_foto_lebih_dari_5_mb_ditolak(): void
    {
        $isiBesar = self::ISI_JPG . str_repeat('a', 5 * 1024 * 1024);

        $this->unggah('besar.jpg', $isiBesar)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['foto' => 'Ukuran foto maksimal 5 MB.']);

        $this->pastikanTidakAdaFoto();
    }

    // ---------- 4. Tipe palsu ----------

    public function test_file_teks_yang_diganti_nama_jadi_jpg_ditolak(): void
    {
        $this->unggah('palsu.jpg', 'ini cuma teks, bukan foto')
            ->assertStatus(422)
            ->assertJsonValidationErrors('foto');

        $this->pastikanTidakAdaFoto();
    }

    // ---------- 5. Bidang lain ----------

    public function test_bidang_lain_tidak_bisa_mengunggah(): void
    {
        $orangLain = $this->buatAnggota('Bidang Lain T019', 'lain_foto019');

        $this->unggah('foto.jpg', self::ISI_JPG, $orangLain)->assertNotFound();

        $this->pastikanTidakAdaFoto();
    }

    // ---------- 6. Akses buka dokumentasi ----------

    public function test_pemilik_bidang_dapat_membuka_foto_draf(): void
    {
        $unggah = $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();
        $idFoto = $unggah->json('foto.id_dokumentasi_laporan');

        $this->actingAs($this->anggota)
            ->get(route('api.laporan-kegiatan.dokumentasi.buka', [
                'id' => $this->idLaporan,
                'idFoto' => $idFoto,
            ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_bidang_lain_tidak_dapat_membuka_foto_draf(): void
    {
        $unggah = $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();
        $idFoto = $unggah->json('foto.id_dokumentasi_laporan');
        $orangLain = $this->buatAnggota('Bidang Lain Buka', 'anggota_buka_lain');

        $this->actingAs($orangLain)
            ->get(route('api.laporan-kegiatan.dokumentasi.buka', [
                'id' => $this->idLaporan,
                'idFoto' => $idFoto,
            ]))
            ->assertNotFound();
    }

    public function test_foto_yang_dihapus_tidak_dapat_dibuka_lagi(): void
    {
        $unggah = $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();
        $idFoto = $unggah->json('foto.id_dokumentasi_laporan');
        $path = DB::table('dokumentasi_laporan')
            ->where('id_dokumentasi_laporan', $idFoto)
            ->value('path_file');

        $this->actingAs($this->anggota)
            ->deleteJson(route('api.laporan-kegiatan.dokumentasi.hapus', [
                'id' => $this->idLaporan,
                'idFoto' => $idFoto,
            ]))
            ->assertOk();

        $this->assertDatabaseMissing('dokumentasi_laporan', [
            'id_dokumentasi_laporan' => $idFoto,
        ]);
        Storage::disk('local')->assertMissing($path);

        $this->actingAs($this->anggota)
            ->get(route('api.laporan-kegiatan.dokumentasi.buka', [
                'id' => $this->idLaporan,
                'idFoto' => $idFoto,
            ]))
            ->assertNotFound();
    }

    public function test_foto_tidak_dapat_dihapus_setelah_laporan_dikirim(): void
    {
        $unggah = $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();
        $idFoto = $unggah->json('foto.id_dokumentasi_laporan');
        $path = DB::table('dokumentasi_laporan')
            ->where('id_dokumentasi_laporan', $idFoto)
            ->value('path_file');

        DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $this->idLaporan)
            ->update(['status' => 'Terkirim']);

        $this->actingAs($this->anggota)
            ->deleteJson(route('api.laporan-kegiatan.dokumentasi.hapus', [
                'id' => $this->idLaporan,
                'idFoto' => $idFoto,
            ]))
            ->assertStatus(422);

        $this->assertDatabaseHas('dokumentasi_laporan', [
            'id_dokumentasi_laporan' => $idFoto,
        ]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_foto_dari_laporan_lain_tidak_dapat_dihapus(): void
    {
        $unggah = $this->unggah('foto.jpg', self::ISI_JPG)->assertCreated();
        $idFoto = $unggah->json('foto.id_dokumentasi_laporan');

        $this->actingAs($this->anggota)
            ->deleteJson(route('api.laporan-kegiatan.dokumentasi.hapus', [
                'id' => $this->idLaporan + 999,
                'idFoto' => $idFoto,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('dokumentasi_laporan', [
            'id_dokumentasi_laporan' => $idFoto,
        ]);
    }

}