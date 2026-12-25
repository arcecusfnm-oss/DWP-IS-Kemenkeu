<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadDokumentasiRealisasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');
    }

    private function buatPengguna(string $peran, int $idBidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->buatPeran($peran),
            'id_bidang' => $idBidang,
        ]);
    }


    private function fakeJpg(string $nama = 'dokumentasi.jpg'): UploadedFile
    {
        $bytes = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
        return UploadedFile::fake()->createWithContent($nama, $bytes);
    }

    private function fakePng(string $nama = 'dokumentasi.png'): UploadedFile
    {
        $bytes = "\x89PNG\r\n\x1A\n"
            . "\x00\x00\x00\x0DIHDR"
            . "\x00\x00\x00\x01\x00\x00\x00\x01"
            . "\x08\x02\x00\x00\x00\x90wS\xDE"
            . "\x00\x00\x00\x00IEND\xAE\x42\x60\x82";

        return UploadedFile::fake()->createWithContent($nama, $bytes);
    }

    private function fakeJpgBesar(): UploadedFile
    {
        $header = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
        $bytes = $header . str_repeat('A', 5 * 1024 * 1024 + 1);

        return UploadedFile::fake()->createWithContent('besar.jpg', $bytes);
    }

    private function buatLaporan(int $idBidang, string $status = 'Draf'): int
    {
        return DB::table('laporan_realisasi')->insertGetId([
            'id_bidang' => $idBidang,
            'penjelasan_singkat' => 'Laporan kegiatan bidang',
            'tanggal' => now()->toDateString(),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_realisasi');
    }

    public function test_anggota_bidang_dapat_mengunggah_jpg(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang A');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_jpg');
        $laporan = $this->buatLaporan($bidang);

        $file = $this->fakeJpg();

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertCreated()
            ->assertJsonPath('data.id_laporan_realisasi', $laporan)
            ->assertJsonPath('data.mime_type', 'image/jpeg');

        $data = DB::table('dokumentasi_realisasi')
            ->where('id_laporan_realisasi', $laporan)
            ->first();

        $this->assertNotNull($data);
        $this->assertSame('dokumentasi.jpg', $data->nama_file_asli);
        Storage::disk('local')->assertExists($data->path_file);
    }

    public function test_anggota_bidang_dapat_mengunggah_png(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang PNG');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_png');
        $laporan = $this->buatLaporan($bidang);

        $file = $this->fakePng();

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertCreated()
            ->assertJsonPath('data.mime_type', 'image/png');

        $data = DB::table('dokumentasi_realisasi')
            ->where('id_laporan_realisasi', $laporan)
            ->first();

        $this->assertNotNull($data);
        Storage::disk('local')->assertExists($data->path_file);
    }

    public function test_file_selain_jpg_png_ditolak(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang PDF');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_pdf');
        $laporan = $this->buatLaporan($bidang);

        $file = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('dokumentasi_realisasi', [
            'id_laporan_realisasi' => $laporan,
        ]);
    }

    public function test_file_lebih_dari_5_mb_ditolak(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang Besar');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_besar');
        $laporan = $this->buatLaporan($bidang);

        $file = $this->fakeJpgBesar();

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('dokumentasi_realisasi', [
            'id_laporan_realisasi' => $laporan,
        ]);
    }

    public function test_anggota_bidang_lain_tidak_dapat_mengunggah_dokumentasi(): void
    {
        Storage::fake('local');

        $bidangA = $this->buatBidang('Bidang A');
        $bidangB = $this->buatBidang('Bidang B');

        $user = $this->buatPengguna('Anggota Bidang', $bidangB, 'anggota_lain');
        $laporan = $this->buatLaporan($bidangA);

        $file = $this->fakeJpg();

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('dokumentasi_realisasi', [
            'id_laporan_realisasi' => $laporan,
        ]);
    }

    public function test_laporan_bukan_draf_tidak_dapat_diunggah_dokumentasinya(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang Final');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_final');
        $laporan = $this->buatLaporan($bidang, 'Diajukan');

        $file = $this->fakeJpg();

        $response = $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('dokumentasi_realisasi', [
            'id_laporan_realisasi' => $laporan,
        ]);
    }

    public function test_anggota_bidang_lain_tidak_dapat_membuka_dokumentasi(): void
    {
        Storage::fake('local');

        $bidangA = $this->buatBidang('Bidang Pemilik');
        $bidangB = $this->buatBidang('Bidang Pengakses');

        $pemilik = $this->buatPengguna('Anggota Bidang', $bidangA, 'pemilik_dok');
        $pengakses = $this->buatPengguna('Anggota Bidang', $bidangB, 'pengakses_dok');

        $laporan = $this->buatLaporan($bidangA);

        $file = $this->fakeJpg();

        $unggah = $this->actingAs($pemilik)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $file]
        );

        $unggah->assertCreated();

        $idFoto = $unggah->json('data.id_dokumentasi_realisasi');

        $response = $this->actingAs($pengakses)->get(
            "/api/laporan-realisasi/{$laporan}/dokumentasi/{$idFoto}"
        );

        $response->assertForbidden();
    }

    public function test_unggah_dokumentasi_realisasi_dicatat_di_log_keamanan(): void
    {
        Storage::fake('local');

        $bidang = $this->buatBidang('Bidang Log Upload');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_log_upload');
        $laporan = $this->buatLaporan($bidang);

        Log::shouldReceive('info')
            ->once()
            ->with('keamanan', \Mockery::on(function (array $context) use ($user): bool {
                return ($context['aksi'] ?? null) === 'Unggah dokumentasi laporan realisasi'
                    && ($context['hasil'] ?? null) === 'berhasil'
                    && ($context['pengguna'] ?? null) === \App\Support\LogKeamanan::idAnonim($user->id_pengguna)
                    && !empty($context['waktu'])
                    && isset($context['id_dokumentasi_realisasi']);
            }));

        $this->actingAs($user)->post(
            "/api/laporan-realisasi/{$laporan}/dokumentasi",
            ['foto' => $this->fakeJpg()]
        )->assertCreated();
    }


}
