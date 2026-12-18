<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-045 (B-057): Pengujian daftar laporan kegiatan bidang saya.
 * Fokus: isolasi antar bidang, kondisi kosong, dan akses tanpa sesi.
 */
class DaftarLaporanBidangSayaTest extends TestCase
{
    use DatabaseTransactions;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function buatPengguna(string $peran, int $idBidang): Pengguna
    {
        $username = 'uji45_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => $idBidang,
        ]);
    }

    private function buatKegiatan(int $idBidang, int $dibuatOleh): int
    {
        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Pengujian',
            'tujuan'          => 'Tujuan program test',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelaksanaan langsung',
            'tanggal_mulai'   => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Tempat pengujian',
            'anggaran'        => 1000000,
            'keterangan'      => null,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $dibuatOleh,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Pengujian',
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');
    }

    private function buatLaporan(Pengguna $pengguna, string $judul): int
    {
        $idKegiatan = $this->buatKegiatan($pengguna->id_bidang, $pengguna->id_pengguna);

        return (int) $this->actingAs($pengguna)
            ->postJson(route('api.laporan-kegiatan.store'), [
                'id_kegiatan'        => $idKegiatan,
                'judul_kegiatan'     => $judul,
                'tanggal_kegiatan'   => now()->toDateString(),
                'penjelasan_singkat' => 'Penjelasan untuk ' . $judul,
            ])
            ->assertCreated()
            ->json('id_laporan_kegiatan');
    }

    public function test_pimpinan_hanya_melihat_laporan_bidang_sendiri(): void
    {
        $bidangA   = $this->buatBidang('Bidang Isolasi A');
        $bidangB   = $this->buatBidang('Bidang Isolasi B');
        $pimpinanA = $this->buatPengguna('Pimpinan Bidang', $bidangA);
        $pimpinanB = $this->buatPengguna('Pimpinan Bidang', $bidangB);

        $this->buatLaporan($pimpinanA, 'Laporan Milik Bidang A');
        $this->buatLaporan($pimpinanB, 'Laporan Milik Bidang B');

        $judul = collect(
            $this->actingAs($pimpinanA)
                ->getJson(route('api.laporan-kegiatan.index'))
                ->assertOk()
                ->json('data')
        )->pluck('judul_kegiatan')->all();

        $this->assertSame(['Laporan Milik Bidang A'], $judul);
    }

    public function test_bidang_tanpa_laporan_menampilkan_daftar_kosong(): void
    {
        $bidang   = $this->buatBidang('Bidang Kosong');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $bidang);

        $this->actingAs($pimpinan)
            ->getJson(route('api.laporan-kegiatan.index'))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($pimpinan)
            ->get(route('laporan-kegiatan.index'))
            ->assertOk();
    }

    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.laporan-kegiatan.index'))
            ->assertUnauthorized();

        $this->get(route('laporan-kegiatan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pimpinan_tidak_dapat_mengakses_laporan_bidang_lain_lewat_parameter_id_bidang(): void
    {
        $bidangA   = $this->buatBidang('Bidang Parameter A');
        $bidangB   = $this->buatBidang('Bidang Parameter B');
        $pimpinanA = $this->buatPengguna('Pimpinan Bidang', $bidangA);
        $pimpinanB = $this->buatPengguna('Pimpinan Bidang', $bidangB);

        $this->buatLaporan($pimpinanA, 'Laporan Milik A');
        $this->buatLaporan($pimpinanB, 'Laporan Rahasia B');

        $response = $this->actingAs($pimpinanA)
            ->getJson(route('api.laporan-kegiatan.index', ['id_bidang' => $bidangB]))
            ->assertOk();

        $judul = collect($response->json('data'))->pluck('judul_kegiatan')->all();

        $this->assertNotContains('Laporan Rahasia B', $judul);
        $this->assertSame(['Laporan Milik A'], $judul);
    }

    public function test_pimpinan_tidak_dapat_mengakses_laporan_bidang_lain_lewat_id(): void
    {
        $bidangA   = $this->buatBidang('Bidang ID A');
        $bidangB   = $this->buatBidang('Bidang ID B');
        $pimpinanA = $this->buatPengguna('Pimpinan Bidang', $bidangA);
        $pimpinanB = $this->buatPengguna('Pimpinan Bidang', $bidangB);

        $idLaporanB = $this->buatLaporan($pimpinanB, 'Laporan Privat Bidang B');

        $this->actingAs($pimpinanA)
            ->getJson(route('api.laporan-kegiatan.show', $idLaporanB))
            ->assertNotFound();
    }
}