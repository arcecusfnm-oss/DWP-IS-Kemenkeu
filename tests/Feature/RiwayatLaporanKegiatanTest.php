<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-126 (B-055): Pengujian riwayat laporan kegiatan.
 * Fokus: filter tahun, kondisi kosong, Draf tersembunyi, dan akses tanpa sesi.
 */
class RiwayatLaporanKegiatanTest extends TestCase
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
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji126_' . Str::lower(Str::random(8));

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

    /** Kegiatan dari program Disetujui milik bidang tertentu. */
    private function buatKegiatan(int $idBidang, int $dibuatOleh): int
    {
        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Pengujian',
            'tujuan'          => 'Tujuan program test',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelaksanaan langsung',
            'tanggal_mulai'   => '2025-01-01',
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
            'tanggal_mulai'    => '2025-02-01',
            'tanggal_selesai'  => '2025-02-28',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');
    }

    /** Laporan diisi lewat DB supaya status dan tanggal apa pun bisa dibuat. */
    private function buatLaporan(int $idBidang, int $idKegiatan, int $pembuat, string $judul, string $status, string $tanggal = '2025-06-10'): void
    {
        DB::table('laporan_kegiatan')->insert([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => $judul,
            'tanggal_kegiatan'   => $tanggal,
            'penjelasan_singkat' => 'Penjelasan ' . $judul,
            'status'             => $status,
            'dibuat_oleh'        => $pembuat,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    }

    /** Token unik dipakai sebagai kata pencarian supaya data lama di DB lokal tidak ikut. */
    private function token(): string
    {
        return 'rw' . Str::lower(Str::random(8));
    }

    private function lihat(Pengguna $pelaku, array $query = [])
    {
        return $this->actingAs($pelaku)
            ->getJson(route('api.laporan-kegiatan.riwayat', $query));
    }

    private function daftarJudul($res): array
    {
        return collect($res->json('data'))->pluck('judul_kegiatan')->all();
    }

    public function test_filter_tahun_hanya_menampilkan_laporan_tahun_dipilih(): void
    {
        $token     = $this->token();
        $idBidang  = $this->buatBidang('Bidang Tahun');
        $penasihat = $this->buatPengguna('Penasihat');
        $idKeg     = $this->buatKegiatan($idBidang, $penasihat->id_pengguna);

        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Tahun 2024", 'Terkirim', '2024-05-10');
        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Tahun 2025", 'Terkirim', '2025-05-10');

        $res = $this->lihat($penasihat, ['tahun' => 2025, 'cari' => $token])
            ->assertOk()
            ->assertJsonPath('tahun', 2025)
            ->assertJsonPath('total', 1);

        $this->assertSame(["$token Tahun 2025"], $this->daftarJudul($res));

        $res = $this->lihat($penasihat, ['tahun' => 2024, 'cari' => $token])->assertOk();

        $this->assertSame(["$token Tahun 2024"], $this->daftarJudul($res));
    }

    public function test_tahun_bawaan_adalah_tahun_lalu(): void
    {
        $token     = $this->token();
        $tahunLalu = now()->year - 1;
        $idBidang  = $this->buatBidang('Bidang Bawaan');
        $penasihat = $this->buatPengguna('Penasihat');
        $idKeg     = $this->buatKegiatan($idBidang, $penasihat->id_pengguna);

        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Tahun Lalu", 'Terkirim', "$tahunLalu-06-10");
        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Tahun Ini", 'Terkirim', now()->year . '-01-05');

        $res = $this->lihat($penasihat, ['cari' => $token])
            ->assertOk()
            ->assertJsonPath('tahun', $tahunLalu);

        $this->assertSame(["$token Tahun Lalu"], $this->daftarJudul($res));
    }

    public function test_tahun_tanpa_laporan_menampilkan_data_kosong(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->lihat($penasihat, ['tahun' => 2099])
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Data tidak ditemukan');

        $this->actingAs($penasihat)
            ->get(route('laporan-kegiatan.riwayat', ['tahun' => 2099]))
            ->assertOk()
            ->assertSee('Data tidak ditemukan');
    }

    public function test_tahun_tidak_valid_ditolak_validasi(): void
    {
        $penasihat = $this->buatPengguna('Penasihat');

        $this->lihat($penasihat, ['tahun' => 'abcd'])
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Filter tidak valid.')
            ->assertJsonPath('galat.tahun.0', 'Tahun harus berupa angka.');

        $this->lihat($penasihat, ['tahun' => 1999])
            ->assertUnprocessable()
            ->assertJsonPath('galat.tahun.0', 'Tahun di luar rentang yang diperbolehkan.');
    }

    public static function peranLihatNonDraf(): array
    {
        return [
            'admin'     => ['Admin'],
            'penasihat' => ['Penasihat'],
        ];
    }

    #[DataProvider('peranLihatNonDraf')]
    public function test_draf_tersembunyi_untuk_admin_dan_penasihat(string $peran): void
    {
        $token    = $this->token();
        $idBidang = $this->buatBidang('Bidang Draf');
        $pelaku   = $this->buatPengguna($peran);
        $idKeg    = $this->buatKegiatan($idBidang, $pelaku->id_pengguna);

        foreach (['Draf', 'Terkirim', 'Dikembalikan', 'Diperiksa'] as $status) {
            $this->buatLaporan($idBidang, $idKeg, $pelaku->id_pengguna, "$token $status", $status);
        }

        $res = $this->lihat($pelaku, ['tahun' => 2025, 'cari' => $token])
            ->assertOk()
            ->assertJsonPath('total', 3);

        $judul = $this->daftarJudul($res);

        $this->assertNotContains("$token Draf", $judul);
        $this->assertEqualsCanonicalizing(
            ["$token Terkirim", "$token Dikembalikan", "$token Diperiksa"],
            $judul
        );
    }

    public function test_anggota_melihat_draf_bidang_sendiri_tetapi_bukan_bidang_lain(): void
    {
        $token    = $this->token();
        $bidangA  = $this->buatBidang('Bidang Sendiri');
        $bidangB  = $this->buatBidang('Bidang Lain');
        $anggota  = $this->buatPengguna('Anggota Bidang', $bidangA);
        $kegA     = $this->buatKegiatan($bidangA, $anggota->id_pengguna);
        $kegB     = $this->buatKegiatan($bidangB, $anggota->id_pengguna);

        $this->buatLaporan($bidangA, $kegA, $anggota->id_pengguna, "$token A Draf", 'Draf');
        $this->buatLaporan($bidangA, $kegA, $anggota->id_pengguna, "$token A Dikembalikan", 'Dikembalikan');
        $this->buatLaporan($bidangB, $kegB, $anggota->id_pengguna, "$token B Draf", 'Draf');
        $this->buatLaporan($bidangB, $kegB, $anggota->id_pengguna, "$token B Dikembalikan", 'Dikembalikan');
        $this->buatLaporan($bidangB, $kegB, $anggota->id_pengguna, "$token B Terkirim", 'Terkirim');
        $this->buatLaporan($bidangB, $kegB, $anggota->id_pengguna, "$token B Diperiksa", 'Diperiksa');

        $res = $this->lihat($anggota, ['tahun' => 2025, 'cari' => $token])
            ->assertOk()
            ->assertJsonPath('total', 4);

        $this->assertEqualsCanonicalizing(
            ["$token A Draf", "$token A Dikembalikan", "$token B Terkirim", "$token B Diperiksa"],
            $this->daftarJudul($res)
        );
    }

    public function test_halaman_riwayat_menampilkan_laporan_dan_menyembunyikan_draf(): void
    {
        $token     = $this->token();
        $idBidang  = $this->buatBidang('Bidang Halaman');
        $penasihat = $this->buatPengguna('Penasihat');
        $idKeg     = $this->buatKegiatan($idBidang, $penasihat->id_pengguna);

        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Terkirim", 'Terkirim');
        $this->buatLaporan($idBidang, $idKeg, $penasihat->id_pengguna, "$token Draf", 'Draf');

        $this->actingAs($penasihat)
            ->get(route('laporan-kegiatan.riwayat', ['tahun' => 2025, 'cari' => $token]))
            ->assertOk()
            ->assertSee("$token Terkirim")
            ->assertDontSee("$token Draf");
    }


    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.laporan-kegiatan.riwayat'))
            ->assertUnauthorized();

        $this->get(route('laporan-kegiatan.riwayat'))
            ->assertRedirect(route('login'));
    }
}