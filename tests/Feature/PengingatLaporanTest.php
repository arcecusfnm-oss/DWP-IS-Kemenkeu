<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-015 (B-115, US-150): feature test pengingat batas pengiriman laporan.
 * Memakai tahun 2037 agar tidak bercampur dengan data lain di basis data uji.
 */
class PengingatLaporanTest extends TestCase
{
    use DatabaseTransactions;

    private const TGL_KEGIATAN = '2037-03-10';
    private const HARI_KE_7 = '2037-03-17';
    private const HARI_KE_14 = '2037-03-24';
    private const JENIS = 'pengingat_laporan_hari_7';

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujiingat_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatBidang(): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Pengingat ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Satu bidang pemilik beserta pimpinan, anggota, program, dan kegiatan. */
    private function siapkan(array $ubahKegiatan = []): array
    {
        $bidang = $this->buatBidang();
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $bidang);
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang);

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Pengingat',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => '2037-01-01',
            'tanggal_selesai' => '2037-12-31',
            'tempat' => 'Aula Pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pimpinan->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan ' . Str::random(6),
            'tanggal_mulai' => self::TGL_KEGIATAN,
            'tanggal_selesai' => self::TGL_KEGIATAN,
            'deskripsi' => 'Deskripsi pengujian',
            'dibuat_oleh' => $pimpinan->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubahKegiatan), 'id_kegiatan');

        return compact('bidang', 'pimpinan', 'anggota', 'kegiatan');
    }

    private function buatLaporan(array $data, string $status): void
    {
        DB::table('laporan_kegiatan')->insert([
            'id_kegiatan' => $data['kegiatan'],
            'id_bidang' => $data['bidang'],
            'judul_kegiatan' => 'Laporan Pengujian',
            'tanggal_kegiatan' => self::TGL_KEGIATAN,
            'penjelasan_singkat' => 'Penjelasan pengujian',
            'status' => $status,
            'dibuat_oleh' => $data['pimpinan']->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function jalankan(string $tanggal = self::HARI_KE_7): void
    {
        $this->artisan('notifikasi:agenda-harian', ['--tanggal' => $tanggal])
            ->assertSuccessful();
    }

    private function pengingat(int $idKegiatan)
    {
        return Notifikasi::where('id_kegiatan', $idKegiatan)->where('jenis', self::JENIS);
    }

    private function penerima(int $idKegiatan): array
    {
        return $this->pengingat($idKegiatan)->orderBy('id_pengguna')->pluck('id_pengguna')->all();
    }

    public function test_pengingat_muncul_tepat_pada_hari_ke_7(): void
    {
        $data = $this->siapkan();

        foreach (['2037-03-16', '2037-03-18'] as $bukanHariKe7) {
            $this->jalankan($bukanHariKe7);
            $this->assertSame(0, $this->pengingat($data['kegiatan'])->count());
        }

        $this->jalankan();

        $this->assertSame(
            [$data['pimpinan']->id_pengguna, $data['anggota']->id_pengguna],
            $this->penerima($data['kegiatan'])
        );
    }

    public function test_batas_pengiriman_adalah_hari_ke_14(): void
    {
        $data = $this->siapkan();

        $this->jalankan();

        $notif = $this->pengingat($data['kegiatan'])->firstOrFail();

        $this->assertSame(self::HARI_KE_14, Carbon::parse($notif->tanggal_target)->toDateString());
        $this->assertStringContainsString(self::HARI_KE_14, $notif->pesan);
    }

    public function test_laporan_terkirim_tidak_menghasilkan_pengingat(): void
    {
        $data = $this->siapkan();
        $this->buatLaporan($data, 'Terkirim');

        $this->jalankan();

        $this->assertSame(0, $this->pengingat($data['kegiatan'])->count());
    }

    public function test_laporan_masih_draf_tetap_diingatkan(): void
    {
        $data = $this->siapkan();
        $this->buatLaporan($data, 'Draf');

        $this->jalankan();

        $this->assertSame(2, $this->pengingat($data['kegiatan'])->count());
    }

    public function test_pengingat_tidak_ganda_saat_perintah_diulang(): void
    {
        $data = $this->siapkan();

        $this->jalankan();
        $this->jalankan();

        $this->assertSame(2, $this->pengingat($data['kegiatan'])->count());
    }

    public function test_bidang_lain_dan_admin_tidak_menerima(): void
    {
        $data = $this->siapkan();
        $bidangLain = $this->buatBidang();
        $bukanPenerima = [
            $this->buatPengguna('Pimpinan Bidang', $bidangLain),
            $this->buatPengguna('Anggota Bidang', $bidangLain),
            $this->buatPengguna('Admin'),
        ];

        $this->jalankan();

        foreach ($bukanPenerima as $pengguna) {
            $this->assertNotContains($pengguna->id_pengguna, $this->penerima($data['kegiatan']));

            $daftar = $this->actingAs($pengguna)
                ->getJson(route('notifikasi.index'))
                ->assertOk()
                ->json('data');

            $this->assertNotContains($data['kegiatan'], array_column($daftar, 'id_kegiatan'));
        }
    }

    public function test_kegiatan_yang_dihapus_tidak_diingatkan(): void
    {
        $data = $this->siapkan(['dihapus_pada' => now()]);

        $this->jalankan();

        $this->assertSame(0, $this->pengingat($data['kegiatan'])->count());
    }

        public function test_laporan_diperiksa_tidak_menghasilkan_pengingat(): void
    {
        $data = $this->siapkan();
        $this->buatLaporan($data, 'Diperiksa');

        $this->jalankan();

        $this->assertSame(0, $this->pengingat($data['kegiatan'])->count());
    }

    
    public function test_daftar_laporan_menampilkan_sisa_hari(): void
    {
        $data = $this->siapkan();
        $this->buatLaporan($data, 'Draf');

        foreach (['2037-03-17' => 7, '2037-03-24' => 0, '2037-03-26' => -2] as $hariIni => $sisa) {
            Carbon::setTestNow($hariIni . ' 12:00:00');
            $this->actingAs($data['anggota'])
                ->getJson(route('api.laporan-kegiatan.index'))
                ->assertOk()
                ->assertJsonPath('data.0.sisa_hari', $sisa);
        }

        DB::table('laporan_kegiatan')->where('id_kegiatan', $data['kegiatan'])->update(['status' => 'Terkirim']);
        $this->getJson(route('api.laporan-kegiatan.index'))->assertJsonPath('data.0.sisa_hari', null);
        Carbon::setTestNow();
    }
}