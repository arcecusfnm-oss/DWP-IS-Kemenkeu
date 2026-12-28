<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RekapLaporanSemesterApiTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idPembuat;
    private int $idKegiatan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Rekap API',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $pembuat = $this->buatPengguna('Anggota Bidang', 'pembuat_rekap_api');
        $this->idPembuat = (int) $pembuat->getKey();

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->idBidang,
            'dibuat_oleh' => $this->idPembuat,
            'nama_program' => 'Program Rekap API',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Seminar',
            'tempat' => 'Aula',
            'anggaran' => 1000000,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'Disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $this->idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Rekap API',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'deskripsi' => 'Kegiatan uji',
            'dibuat_oleh' => $this->idPembuat,
            'dihapus_pada' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function buatPengguna(string $namaPeran, string $username): Pengguna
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
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $this->idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($idPengguna);
    }

    private function buatLaporan(string $status, string $tanggal): int
    {
        return DB::table('laporan_kegiatan')->insertGetId([
            'id_bidang' => $this->idBidang,
            'id_kegiatan' => $this->idKegiatan,
            'judul_kegiatan' => "Laporan {$status} {$tanggal}",
            'tanggal_kegiatan' => $tanggal,
            'penjelasan_singkat' => 'Ringkasan pengujian',
            'status' => $status,
            'dibuat_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    public function test_rekap_semester_memuat_status_terkirim_dan_diperiksa_saja(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_rekap_api');

        $idTerkirim = $this->buatLaporan('Terkirim', '2026-01-15');
        $idDiperiksa = $this->buatLaporan('Diperiksa', '2026-06-30');

        $this->buatLaporan('Draf', '2026-03-10');
        $this->buatLaporan('Dikembalikan', '2026-04-10');

        // Di luar semester 1.
        $this->buatLaporan('Terkirim', '2026-07-01');

        // Di luar tahun terpilih.
        $this->buatLaporan('Diperiksa', '2025-12-31');

        Log::spy();

        $response = $this->actingAs($admin)->getJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 2026,
                'semester' => 1,
            ])
        );

        $response->assertOk()
            ->assertJsonPath('tahun', 2026)
            ->assertJsonPath('semester', 1)
            ->assertJsonPath('periode_mulai', '2026-01-01')
            ->assertJsonPath('periode_selesai', '2026-06-30')
            ->assertJsonPath('mode', 'baca_saja')
            ->assertJsonPath('total', 2);

        $ids = collect($response->json('data'))
            ->pluck('id_laporan_kegiatan')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertEqualsCanonicalizing(
            [$idTerkirim, $idDiperiksa],
            $ids
        );

        Log::shouldHaveReceived('info')
            ->withArgs(function ($message, $context) use ($admin) {
                return $message === 'laporan_kegiatan.rekap_semester_baca'
                    && ($context['tahun'] ?? null) === 2026
                    && ($context['semester'] ?? null) === 1
                    && ($context['jumlah_laporan'] ?? null) === 2
                    && ($context['dilihat_oleh'] ?? null) === $admin->id_pengguna;
            })
            ->once();
    }

    public function test_penasehat_dapat_mengakses_rekap_semester(): void
    {
        $penasehat = $this->buatPengguna('Penasihat', 'penasihat_rekap_api');

        $this->buatLaporan('Terkirim', '2026-08-01');

        $this->actingAs($penasehat)->getJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 2026,
                'semester' => 2,
            ])
        )->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('periode_mulai', '2026-07-01')
            ->assertJsonPath('periode_selesai', '2026-12-31');
    }

    public function test_pengguna_dengan_role_lain_ditolak(): void
    {
        $anggota = $this->buatPengguna('Anggota Bidang', 'anggota_rekap_api');

        $this->actingAs($anggota)->getJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 2026,
                'semester' => 1,
            ])
        )->assertForbidden();
    }

    public function test_tamu_tidak_dapat_mengakses_rekap_semester(): void
    {
        $this->getJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 2026,
                'semester' => 1,
            ])
        )->assertUnauthorized();
    }

    public function test_validasi_tahun_dan_semester(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_rekap_validasi');

        $this->actingAs($admin)->getJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 1900,
                'semester' => 3,
            ])
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['tahun', 'semester']);
    }

    public function test_penasehat_tidak_dapat_membuat_rekap_semester(): void
    {
        $penasehat = $this->buatPengguna(
            'Penasihat',
            'penasihat_rekap_tidak_bisa_membuat'
        );

        $response = $this->actingAs($penasehat)->postJson(
            route('api.laporan-kegiatan.rekap-semester', [
                'tahun' => 2026,
                'semester' => 1,
            ])
        );

        $response->assertStatus(405);
    }

}
