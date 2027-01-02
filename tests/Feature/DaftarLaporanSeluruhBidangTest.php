<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-088 (B-056): Pengujian daftar laporan kegiatan seluruh bidang.
 * Fokus: kolom yang dikembalikan, Draf tersembunyi, dan akses per peran.
 */
class DaftarLaporanSeluruhBidangTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji88_' . Str::lower(Str::random(8));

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

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    /** Kegiatan dari program Disetujui milik bidang tertentu. */
    private function buatKegiatan(int $idBidang, int $dibuatOleh, string $nama): int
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
            'nama_kegiatan'    => $nama,
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');
    }

    /** Laporan langsung diisi lewat DB supaya status apa pun bisa dibuat. */
    private function buatLaporan(int $idBidang, int $idKegiatan, int $pembuat, string $judul, string $status): void
    {
        DB::table('laporan_kegiatan')->insert([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => $judul,
            'tanggal_kegiatan'   => '2026-11-05',
            'penjelasan_singkat' => 'Penjelasan ' . $judul,
            'status'             => $status,
            'dibuat_oleh'        => $pembuat,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    }

    private function lihat(Pengguna $pelaku, array $query = [])
    {
        return $this->actingAs($pelaku)
            ->getJson(route('api.laporan-kegiatan.seluruh-bidang.index', $query));
    }

    public function test_respons_memuat_kolom_yang_dibutuhkan_tabel(): void
    {
        $idBidang  = $this->buatBidang('Bidang Kolom');
        $penasihat = $this->buatPengguna('Penasihat');
        $idKeg     = $this->buatKegiatan($idBidang, $penasihat->id_pengguna, 'Kegiatan Kolom');
        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, 'Laporan Kolom', 'Terkirim');

        $res = $this->lihat($penasihat, ['id_bidang' => $idBidang])
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonStructure([
                'data' => [[
                    'id_laporan_kegiatan', 'judul_kegiatan', 'tanggal_kegiatan',
                    'penjelasan_singkat', 'status', 'dikirim_pada', 'diperiksa_pada',
                    'id_bidang', 'nama_bidang', 'nama_kegiatan',
                ]],
                'daftar_bidang',
                'daftar_status',
            ]);

        $baris = $res->json('data.0');
        $this->assertSame('Laporan Kolom', $baris['judul_kegiatan']);
        $this->assertSame('Kegiatan Kolom', $baris['nama_kegiatan']);
        $this->assertSame('Terkirim', $baris['status']);
        $this->assertSame($idBidang, (int) $baris['id_bidang']);
        $this->assertStringStartsWith('Bidang Kolom', $baris['nama_bidang']);
    }

    public function test_halaman_menampilkan_kolom_tabel(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->actingAs($penasihat)
            ->get(route('laporan-kegiatan.seluruh-bidang'))
            ->assertOk()
            ->assertSee('Judul Laporan')
            ->assertSee('Bidang')
            ->assertSee('Penjelasan')
            ->assertSee('Tanggal Kegiatan')
            ->assertSee('Status');
    }

    public function test_laporan_draf_tidak_tampil_dan_status_lain_tampil(): void
    {
        $idBidang  = $this->buatBidang('Bidang Draf');
        $penasihat = $this->buatPengguna('Penasihat');
        $idKeg     = $this->buatKegiatan($idBidang, $penasihat->id_pengguna, 'Kegiatan Draf');

        foreach (['Draf', 'Terkirim', 'Dikembalikan', 'Diperiksa'] as $status) {
            $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, 'Laporan ' . $status, $status);
        }

        $judul = collect(
            $this->lihat($penasihat, ['id_bidang' => $idBidang])
                ->assertOk()
                ->assertJsonPath('total', 3)
                ->json('data')
        )->pluck('judul_kegiatan')->all();

        $this->assertNotContains('Laporan Draf', $judul);
        $this->assertEqualsCanonicalizing(
            ['Laporan Terkirim', 'Laporan Dikembalikan', 'Laporan Diperiksa'],
            $judul
        );
    }

    public function test_filter_status_draf_ditolak_validasi(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->lihat($penasihat, ['status' => 'Draf'])
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Filter tidak valid.')
            ->assertJsonPath('galat.status.0', 'Status tidak valid');
    }

    public function test_laporan_dari_banyak_bidang_tampil_bersama(): void
    {
        $bidangA   = $this->buatBidang('Bidang Banyak A');
        $bidangB   = $this->buatBidang('Bidang Banyak B');
        $penasihat = $this->buatPengguna('Penasihat');

        $this->buatLaporan($bidangA, $this->buatKegiatan($bidangA, $penasihat->id_pengguna, 'Keg A'), $penasihat->id_pengguna, 'Laporan Banyak A', 'Terkirim');
        $this->buatLaporan($bidangB, $this->buatKegiatan($bidangB, $penasihat->id_pengguna, 'Keg B'), $penasihat->id_pengguna, 'Laporan Banyak B', 'Diperiksa');

        $judul = collect($this->lihat($penasihat)->assertOk()->json('data'))
            ->pluck('judul_kegiatan')
            ->all();

        $this->assertContains('Laporan Banyak A', $judul);
        $this->assertContains('Laporan Banyak B', $judul);
    }

    public static function peranDiizinkan(): array
    {
        return [
            'penasihat' => ['Penasihat'],
            'admin'     => ['Admin'],
            'penanggung jawab' => ['Penanggung Jawab'],
            'ketua dwp'        => ['Ketua DWP'],
        ];
    }

    #[DataProvider('peranDiizinkan')]
    public function test_penasihat_dan_admin_dapat_mengakses(string $peran): void
    {
        $this->lihat($this->buatPengguna($peran))->assertOk();
    }

    public static function peranDitolak(): array
    {
        return [
            'pimpinan bidang'  => ['Pimpinan Bidang'],
            'anggota bidang'   => ['Anggota Bidang'],
            'bendahara'        => ['Bendahara'],
        ];
    }

    #[DataProvider('peranDitolak')]
    public function test_peran_lain_ditolak_403(string $peran): void
    {
        $idBidang = $this->buatBidang('Bidang Peran Ditolak');

        $this->lihat($this->buatPengguna($peran, $idBidang))->assertForbidden();
    }

    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.laporan-kegiatan.seluruh-bidang.index'))
            ->assertUnauthorized();

        $this->get(route('laporan-kegiatan.seluruh-bidang'))
            ->assertRedirect(route('login'));
    }
}