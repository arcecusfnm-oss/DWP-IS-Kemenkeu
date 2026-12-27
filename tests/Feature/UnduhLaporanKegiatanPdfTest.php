<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnduhLaporanKegiatanPdfTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idPembuat;
    private int $idProgram;
    private int $idKegiatan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Pendidikan T073',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $pembuat = $this->buatPenggunaDenganPeran('Anggota Bidang', 'pembuat_t073');
        $this->idPembuat = (int) $pembuat->getKey();

        $this->idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->idBidang,
            'dibuat_oleh' => $this->idPembuat,
            'nama_program' => 'Program Kerja T073',
            'tujuan' => 'Tujuan program uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Seminar',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 1000000,
            'tanggal_mulai' => '2026-01-10',
            'tanggal_selesai' => '2026-12-20',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $this->idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $this->idProgram,
            'nama_kegiatan' => 'Kegiatan Uji T073',
            'tanggal_mulai' => '2026-03-15',
            'tanggal_selesai' => '2026-03-15',
            'deskripsi' => 'Deskripsi kegiatan uji T073',
            'dibuat_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function buatPenggunaDenganPeran(string $namaPeran, string $username): Pengguna
    {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $namaPeran)
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => $namaPeran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');
        }

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => "Pengguna {$username}",
            'nama_pengguna' => $username,
            'kata_sandi_hash' => bcrypt('Password123!'),
            'status' => 'aktif',
            'id_peran' => $idPeran,
            'id_bidang' => $this->idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($idPengguna);
    }

    private function insertLaporan(array $overrides = []): int
    {
        return DB::table('laporan_kegiatan')->insertGetId(array_merge([
            'id_bidang' => $this->idBidang,
            'id_kegiatan' => $this->idKegiatan,
            'judul_kegiatan' => 'Laporan Kegiatan Semester 1',
            'tanggal_kegiatan' => '2026-03-15',
            'penjelasan_singkat' => 'Ringkasan kegiatan uji',
            'status' => 'Diperiksa',
            'dibuat_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides), 'id_laporan_kegiatan');
    }

    public function test_tamu_tidak_dapat_mengunduh_pdf_rekap_semester(): void
    {
        $response = $this->get('/laporan-kegiatan/rekap-semester/pdf?tahun=2026&semester=1');

        $response->assertRedirect('/login');
    }

    public function test_validasi_parameter_tahun_dan_semester_wajib_valid(): void
    {
        $user = $this->buatPenggunaDenganPeran('Admin', 'admin_t073_val');

        $response = $this->actingAs($user)->get('/laporan-kegiatan/rekap-semester/pdf?tahun=1900&semester=3');

        $response->assertSessionHasErrors(['tahun', 'semester']);
    }

    public function test_pengguna_berhak_dapat_mengunduh_pdf_rekap_semester(): void
    {
        Log::spy();

        $user = $this->buatPenggunaDenganPeran('Admin', 'admin_t073_pdf');

        $this->insertLaporan([
            'judul_kegiatan' => 'Seminar Literasi Keuangan',
            'tanggal_kegiatan' => '2026-04-10',
            'status' => 'Diperiksa',
        ]);

        // Seharusnya tidak masuk karena semester 2
        $this->insertLaporan([
            'judul_kegiatan' => 'Kegiatan Semester Dua',
            'tanggal_kegiatan' => '2026-08-15',
            'status' => 'Diperiksa',
        ]);

        // Masuk: Terkirim ikut direkap, sama seperti di layar
        $this->insertLaporan([
            'judul_kegiatan' => 'Kegiatan Terkirim',
            'tanggal_kegiatan' => '2026-05-01',
            'status' => 'Terkirim',
        ]);

        // Seharusnya tidak masuk karena masih Draf
        $this->insertLaporan([
            'judul_kegiatan' => 'Kegiatan Draf',
            'tanggal_kegiatan' => '2026-05-02',
            'status' => 'Draf',
        ]);

        $response = $this->actingAs($user)->get('/laporan-kegiatan/rekap-semester/pdf?tahun=2026&semester=1');

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'rekap-laporan-kegiatan-2026-semester-1.pdf',
            (string) $response->headers->get('content-disposition')
        );

        $content = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'laporan_kegiatan.rekap_semester_pdf'
                && ($context['tahun'] ?? null) === 2026
                && ($context['semester'] ?? null) === 1
                && ($context['jumlah_laporan'] ?? null) === 2;
        });
    }

    public function test_rekap_semester_kosong_tetap_menghasilkan_pdf(): void
    {
        Log::spy();

        $user = $this->buatPenggunaDenganPeran('Admin', 'admin_t073_kosong');

        Pdf::shouldReceive('loadHTML')
            ->once()
            ->withArgs(fn ($html) => str_contains($html, 'Data tidak ditemukan')
                && str_contains($html, 'Total laporan: 0'))
            ->andReturnSelf();

        Pdf::shouldReceive('setPaper')
            ->once()
            ->with('a4', 'portrait')
            ->andReturnSelf();

        Pdf::shouldReceive('download')
            ->once()
            ->with('rekap-laporan-kegiatan-2026-semester-2.pdf')
            ->andReturn(response('pdf'));

        $response = $this->actingAs($user)
            ->get('/laporan-kegiatan/rekap-semester/pdf?tahun=2026&semester=2');

        $response->assertOk();
        $this->assertSame('pdf', $response->getContent());

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'laporan_kegiatan.rekap_semester_pdf'
                && ($context['tahun'] ?? null) === 2026
                && ($context['semester'] ?? null) === 2
                && ($context['jumlah_laporan'] ?? null) === 0;
        });
    }

    public function test_role_selain_admin_dan_penasihat_mendapat_403_rekap_semester_pdf(): void
    {
        $user = $this->buatPenggunaDenganPeran('Bendahara', 'bendahara_t073_rekap');

        $this->actingAs($user)
            ->get('/laporan-kegiatan/rekap-semester/pdf?tahun=2026&semester=1')
            ->assertForbidden();
    }

    public function test_tamu_tidak_dapat_mengunduh_pdf_laporan_bidang(): void
    {
        $idLaporan = $this->insertLaporan();

        $response = $this->get("/api/laporan-kegiatan/{$idLaporan}/pdf");

        $response->assertUnauthorized();
    }

    public function test_bidang_pemilik_dapat_mengunduh_pdf_laporan(): void
    {
        $user = Pengguna::findOrFail($this->idPembuat);
        $idLaporan = $this->insertLaporan([
            'judul_kegiatan' => 'Laporan PDF Bidang Pemilik',
            'penjelasan_singkat' => 'Isi laporan untuk pengujian PDF.',
            'status' => 'Diperiksa',
        ]);

        $response = $this->actingAs($user)
            ->get("/api/laporan-kegiatan/{$idLaporan}/pdf");

        $response->assertStatus(200);
        $this->assertStringContainsString(
            "laporan-kegiatan-{$idLaporan}.pdf",
            (string) $response->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_bidang_lain_tidak_dapat_mengunduh_pdf_laporan(): void
    {
        $idBidangLain = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Lain T073',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $idLaporan = $this->insertLaporan([
            'id_bidang' => $idBidangLain,
        ]);

        $user = Pengguna::findOrFail($this->idPembuat);

        $response = $this->actingAs($user)
            ->get("/api/laporan-kegiatan/{$idLaporan}/pdf");

        $response->assertStatus(404);
        $response->assertJson([
            'pesan' => 'Laporan tidak ditemukan.',
        ]);
    }

    public function test_pimpinan_bidang_pemilik_dapat_mengunduh(): void
    {
        $pimpinan = $this->buatPenggunaDenganPeran('Pimpinan Bidang', 'pimpinan_t073');
        $idLaporan = $this->insertLaporan();

        $response = $this->actingAs($pimpinan)->get("/api/laporan-kegiatan/{$idLaporan}/pdf");

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_id_laporan_yang_tidak_ada_tidak_menghasilkan_berkas(): void
    {
        $response = $this->actingAs(Pengguna::findOrFail($this->idPembuat))
            ->get('/api/laporan-kegiatan/999999/pdf');

        $response->assertNotFound()
            ->assertJson(['pesan' => 'Laporan tidak ditemukan.'])
            ->assertHeaderMissing('content-disposition');
    }

    public function test_draf_bidang_lain_tidak_dapat_diunduh(): void
    {
        $idBidangLain = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Draf T073',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
        $idLaporan = $this->insertLaporan(['id_bidang' => $idBidangLain, 'status' => 'Draf']);

        $this->actingAs(Pengguna::findOrFail($this->idPembuat))
            ->get("/api/laporan-kegiatan/{$idLaporan}/pdf")
            ->assertNotFound()
            ->assertHeaderMissing('content-disposition');
    }

    public function test_peran_selain_bidang_mendapat_403(): void
    {
        $idLaporan = $this->insertLaporan();

        foreach (['Admin', 'Sekretariat', 'Bendahara', 'Penasihat'] as $i => $peran) {
            $user = $this->buatPenggunaDenganPeran($peran, "peran_t073_{$i}");

            $this->actingAs($user)
                ->get("/api/laporan-kegiatan/{$idLaporan}/pdf")
                ->assertForbidden();
        }
    }

    public function test_foto_dokumentasi_ikut_masuk_ke_pdf(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('dokumentasi/foto-t073.png', 'isi-foto');
        $idLaporan = $this->insertLaporan(['judul_kegiatan' => 'Laporan Berfoto']);

        DB::table('dokumentasi_laporan')->insert([
            'id_laporan_kegiatan' => $idLaporan,
            'nama_file_asli' => 'foto-t073.png',
            'path_file' => 'dokumentasi/foto-t073.png',
            'ukuran_file' => 8,
            'mime_type' => 'image/png',
            'diunggah_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Teks dan gambar di dalam PDF termampatkan, jadi yang diperiksa data untuk templatnya.
        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(fn ($view, $data) => $view === 'laporan-kegiatan.pdf'
                && $data['laporan']->judul_kegiatan === 'Laporan Berfoto'
                && count($data['foto']) === 1
                && $data['foto'][0]['data_uri'] === 'data:image/png;base64,' . base64_encode('isi-foto'))
            ->andReturnSelf();
        Pdf::shouldReceive('setPaper')->andReturnSelf();
        Pdf::shouldReceive('download')->andReturn(response('pdf'));

        $this->actingAs(Pengguna::findOrFail($this->idPembuat))
            ->get("/api/laporan-kegiatan/{$idLaporan}/pdf")
            ->assertOk();
    }
}
