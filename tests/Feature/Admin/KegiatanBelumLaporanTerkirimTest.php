<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class KegiatanBelumLaporanTerkirimTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji075_' . Str::lower(Str::random(8));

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

    private function buatProgram(int $idBidang, int $pembuat): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji ' . Str::random(6),
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => now()->subYear()->toDateString(),
            'tanggal_selesai' => now()->addYear()->toDateString(),
            'tempat' => 'Tempat pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(
        int $idProgram,
        int $pembuat,
        string $nama,
        string $tanggalSelesai,
        ?string $dihapusPada = null
    ): int {
        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => $nama,
            'tanggal_mulai' => date('Y-m-d', strtotime($tanggalSelesai . ' -2 days')),
            'tanggal_selesai' => $tanggalSelesai,
            'deskripsi' => 'Deskripsi kegiatan pengujian',
            'dibuat_oleh' => $pembuat,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function buatLaporan(int $idKegiatan, int $idBidang, string $status): int
    {
        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang' => $idBidang,
            'judul_kegiatan' => 'Laporan ' . $status . ' ' . Str::random(6),
            'tanggal_kegiatan' => now()->subDays(5)->toDateString(),
            'penjelasan_singkat' => 'Penjelasan singkat pengujian',
            'status' => $status,
            'diarsipkan_pada' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    public function test_admin_melihat_kegiatan_lampau_yang_belum_memiliki_laporan_terkirim(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang('Bidang Uji B075');
        $program = $this->buatProgram($bidang, $admin->id_pengguna);

        $idTanpaLaporan = $this->buatKegiatan(
            $program,
            $admin->id_pengguna,
            'Kegiatan Tanpa Laporan',
            now()->subDays(3)->toDateString()
        );

        $idLaporanDraf = $this->buatKegiatan(
            $program,
            $admin->id_pengguna,
            'Kegiatan Laporan Draf',
            now()->subDays(2)->toDateString()
        );
        $this->buatLaporan($idLaporanDraf, $bidang, 'Draf');

        $idLaporanTerkirim = $this->buatKegiatan(
            $program,
            $admin->id_pengguna,
            'Kegiatan Laporan Terkirim',
            now()->subDay()->toDateString()
        );
        $this->buatLaporan($idLaporanTerkirim, $bidang, 'Terkirim');

        $idMasaDepan = $this->buatKegiatan(
            $program,
            $admin->id_pengguna,
            'Kegiatan Masa Depan',
            now()->addDays(2)->toDateString()
        );

        $idTerhapus = $this->buatKegiatan(
            $program,
            $admin->id_pengguna,
            'Kegiatan Terhapus',
            now()->subDays(4)->toDateString(),
            now()->toDateTimeString()
        );

        $response = $this->actingAs($admin)
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'));

        $response->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonFragment(['id_kegiatan' => $idTanpaLaporan])
            ->assertJsonFragment(['id_kegiatan' => $idLaporanDraf])
            ->assertJsonFragment(['nama_bidang' => DB::table('bidang')->where('id_bidang', $bidang)->value('nama_bidang')])
            ->assertJsonMissing(['id_kegiatan' => $idLaporanTerkirim])
            ->assertJsonMissing(['id_kegiatan' => $idMasaDepan])
            ->assertJsonMissing(['id_kegiatan' => $idTerhapus]);
    }

    public function test_hanya_admin_bisa_mengakses_endpoint(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->actingAs($penasihat)
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertForbidden();
    }

    public function test_tamu_tidak_bisa_mengakses_endpoint(): void
    {
        $this->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertUnauthorized();
    }
}
