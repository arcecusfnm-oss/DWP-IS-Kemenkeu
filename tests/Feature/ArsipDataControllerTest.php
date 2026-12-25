<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ArsipDataControllerTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $nonAdmin;
    private int $idProgramArsip;
    private int $idProgramAktif;
    private int $idLaporanArsip;
    private int $idLaporanAktif;

    protected function setUp(): void
    {
        parent::setUp();

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji Arsip T083',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $this->admin = $this->buatPengguna('Admin', 'admin_t083', null);
        $this->nonAdmin = $this->buatPengguna(
            'Anggota Bidang',
            'anggota_t083',
            $idBidang
        );

        $this->idProgramArsip = $this->buatProgram(
            $idBidang,
            $this->admin->id_pengguna,
            'Program Kerja Diarsipkan',
            now()->subYear()
        );

        $this->idProgramAktif = $this->buatProgram(
            $idBidang,
            $this->admin->id_pengguna,
            'Program Kerja Belum Diarsipkan',
            null
        );

        $idKegiatanArsip = $this->buatKegiatan(
            $this->idProgramArsip,
            $this->admin->id_pengguna,
            'Kegiatan Arsip'
        );

        $idKegiatanAktif = $this->buatKegiatan(
            $this->idProgramAktif,
            $this->admin->id_pengguna,
            'Kegiatan Aktif'
        );

        $this->idLaporanArsip = $this->buatLaporan(
            $idBidang,
            $idKegiatanArsip,
            $this->admin->id_pengguna,
            'Laporan Kegiatan Diarsipkan',
            now()->subYear()
        );

        $this->idLaporanAktif = $this->buatLaporan(
            $idBidang,
            $idKegiatanAktif,
            $this->admin->id_pengguna,
            'Laporan Kegiatan Belum Diarsipkan',
            null
        );
    }

    private function buatPengguna(
        string $namaPeran,
        string $username,
        ?int $idBidang
    ): Pengguna {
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
            'nama_lengkap' => 'Pengguna ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Password123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($idPengguna);
    }

    private function buatProgram(
        int $idBidang,
        int $idPembuat,
        string $nama,
        $diarsipkanPada
    ): int {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'dibuat_oleh' => $idPembuat,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan pengujian T-083',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Rapat',
            'tempat' => 'Ruang Uji',
            'anggaran' => 500000,
            'tanggal_mulai' => '2024-01-10',
            'tanggal_selesai' => '2024-02-01',
            'diarsipkan_pada' => $diarsipkanPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(
        int $idProgram,
        int $idPembuat,
        string $nama
    ): int {
        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => $nama,
            'tanggal_mulai' => '2024-01-20',
            'tanggal_selesai' => '2024-01-20',
            'deskripsi' => 'Deskripsi pengujian T-083',
            'dibuat_oleh' => $idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function buatLaporan(
        int $idBidang,
        int $idKegiatan,
        int $idPembuat,
        string $judul,
        $diarsipkanPada
    ): int {
        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang' => $idBidang,
            'judul_kegiatan' => $judul,
            'tanggal_kegiatan' => '2024-01-20',
            'penjelasan_singkat' => 'Penjelasan pengujian T-083',
            'status' => 'Diperiksa',
            'dibuat_oleh' => $idPembuat,
            'diarsipkan_pada' => $diarsipkanPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    public function test_admin_dapat_melihat_daftar_arsip_data(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.arsip-data.index'));

        $response->assertOk()
            ->assertViewIs('admin.arsip-data.index')
            ->assertSee('Program Kerja Diarsipkan')
            ->assertSee('Laporan Kegiatan Diarsipkan')
            ->assertDontSee('Program Kerja Belum Diarsipkan')
            ->assertDontSee('Laporan Kegiatan Belum Diarsipkan');
    }

    public function test_admin_dapat_melihat_detail_program_kerja_arsip(): void
    {
        $response = $this->actingAs($this->admin)->get(
            route('admin.arsip-data.detail', [
                'jenis' => 'program-kerja',
                'id' => $this->idProgramArsip,
            ])
        );

        $response->assertOk()
            ->assertViewIs('admin.arsip-data.detail')
            ->assertSee('Program Kerja Diarsipkan');
    }

    public function test_admin_dapat_melihat_detail_laporan_kegiatan_arsip(): void
    {
        $response = $this->actingAs($this->admin)->get(
            route('admin.arsip-data.detail', [
                'jenis' => 'laporan-kegiatan',
                'id' => $this->idLaporanArsip,
            ])
        );

        $response->assertOk()
            ->assertViewIs('admin.arsip-data.detail')
            ->assertSee('Laporan Kegiatan Diarsipkan');
    }

    public function test_data_yang_belum_diarsipkan_tidak_dapat_dilihat_di_detail_arsip(): void
    {
        $this->actingAs($this->admin)->get(
            route('admin.arsip-data.detail', [
                'jenis' => 'program-kerja',
                'id' => $this->idProgramAktif,
            ])
        )->assertNotFound();

        $this->actingAs($this->admin)->get(
            route('admin.arsip-data.detail', [
                'jenis' => 'laporan-kegiatan',
                'id' => $this->idLaporanAktif,
            ])
        )->assertNotFound();
    }

    public function test_non_admin_ditolak_dan_aksesnya_dicatat_di_log(): void
    {
        Log::spy();

        $this->actingAs($this->nonAdmin)
            ->get(route('admin.arsip-data.index'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');

        Log::shouldHaveReceived('warning')->withArgs(function (
            $message,
            $context
        ) {
            return $message === 'Akses daftar/detail arsip data ditolak.'
                && ($context['peran'] ?? null) === 'Anggota Bidang';
        })->once();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('admin.arsip-data.index'))
            ->assertRedirect('/login');
    }
}
