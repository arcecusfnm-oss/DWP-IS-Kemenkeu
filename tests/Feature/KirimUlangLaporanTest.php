<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-083 T-162: feature test kirim ulang laporan Dikembalikan.
 */
class KirimUlangLaporanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $anggota;
    private Pengguna $admin;
    private int $idBidang;
    private int $idKegiatan;
    private int $idLaporan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = $this->buatBidang('Bidang Kirim Ulang T162');

        $this->anggota = $this->buatPengguna(
            'Anggota Bidang',
            $this->idBidang,
            'anggota_kirim_ulang_t162'
        );

        $this->admin = $this->buatPengguna(
            'Admin',
            null,
            'admin_kirim_ulang_t162'
        );

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $this->idBidang,
            'nama_program'    => 'Program Uji Kirim Ulang',
            'tujuan'          => 'Tujuan program',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Aula',
            'anggaran'        => 1000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $this->anggota->id_pengguna,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $this->idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Uji Kirim Ulang',
            'tanggal_mulai'    => '2026-11-10',
            'tanggal_selesai'  => '2026-11-12',
            'deskripsi'        => 'Deskripsi kegiatan',
            'dibuat_oleh'      => $this->anggota->id_pengguna,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        $this->idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $this->idKegiatan,
            'id_bidang'          => $this->idBidang,
            'judul_kegiatan'     => 'Judul Revisi T162',
            'tanggal_kegiatan'   => '2026-11-10',
            'penjelasan_singkat' => 'Penjelasan hasil revisi.',
            'status'             => 'Dikembalikan',
            'catatan'             => 'Mohon diperbaiki.',
            'dibuat_oleh'         => $this->anggota->id_pengguna,
            'created_at'          => now(),
            'updated_at'          => now(),
        ], 'id_laporan_kegiatan');
    }

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPengguna(
        string $peran,
        ?int $idBidang,
        string $username
    ): Pengguna {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $idBidang,
        ]);
    }

    private function kirimUlang(Pengguna $pengguna, ?int $idLaporan = null)
    {
        return $this->actingAs($pengguna)->postJson(
            route('api.laporan-kegiatan.kirim-ulang', $idLaporan ?? $this->idLaporan)
        );
    }

    public function test_anggota_bidang_berhasil_mengirim_ulang_laporan(): void
    {
        $this->kirimUlang($this->anggota)
            ->assertOk()
            ->assertJsonPath('status', 'Terkirim');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'status'              => 'Terkirim',
            'dikirim_oleh'        => $this->anggota->id_pengguna,
        ]);
    }

    public function test_status_selain_dikembalikan_ditolak(): void
    {
        foreach (['Draf', 'Terkirim', 'Diperiksa'] as $status) {
            DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $this->idLaporan)
                ->update(['status' => $status]);

            $this->kirimUlang($this->anggota)
                ->assertStatus(422)
                ->assertJsonPath(
                    'pesan',
                    'Hanya laporan berstatus Dikembalikan yang dapat dikirim ulang.'
                );

            $this->assertDatabaseHas('laporan_kegiatan', [
                'id_laporan_kegiatan' => $this->idLaporan,
                'status'              => $status,
            ]);
        }
    }

    public function test_bidang_lain_tidak_bisa_mengirim_ulang_laporan(): void
    {
        $bidangLain = $this->buatBidang('Bidang Lain Kirim Ulang T162');

        $anggotaLain = $this->buatPengguna(
            'Anggota Bidang',
            $bidangLain,
            'anggota_lain_kirim_ulang_t162'
        );

        $this->kirimUlang($anggotaLain)->assertNotFound();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'status'              => 'Dikembalikan',
        ]);
    }

    public function test_kolom_wajib_kosong_menolak_kirim_ulang(): void
    {
        foreach ([
            'judul_kegiatan',
            'tanggal_kegiatan',
            'penjelasan_singkat',
        ] as $kolom) {
            DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $this->idLaporan)
                ->update([$kolom => null]);

            $this->kirimUlang($this->anggota)->assertStatus(422);

            $this->assertDatabaseHas('laporan_kegiatan', [
                'id_laporan_kegiatan' => $this->idLaporan,
                'status'              => 'Dikembalikan',
            ]);

            // Pulihkan kolom untuk menguji kolom wajib berikutnya.
            DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $this->idLaporan)
                ->update([
                    'judul_kegiatan'     => 'Judul Revisi T162',
                    'tanggal_kegiatan'   => '2026-11-10',
                    'penjelasan_singkat' => 'Penjelasan hasil revisi.',
                ]);
        }
    }

    public function test_admin_tidak_bisa_mengirim_ulang_laporan(): void
    {
        $this->kirimUlang($this->admin)->assertForbidden();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'status'              => 'Dikembalikan',
        ]);
    }
}
