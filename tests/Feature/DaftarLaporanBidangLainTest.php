<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-083 (B-054 / US-006): pengujian daftar laporan kegiatan bidang lain.
 * Skenario: daftar bidang lain, hanya Terkirim dan Diperiksa, bidang kosong,
 *           tidak ada jalur tambah/ubah/hapus, ubah laporan bidang lain ditolak, tanpa sesi.
 */
class DaftarLaporanBidangLainTest extends TestCase
{
    use RefreshDatabase;

    private int $urutan = 0;

    // ---------- Helper ----------

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang): Pengguna
    {
        $username = 'uji083_' . (++$this->urutan);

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

    /** Satu bidang beserta satu Anggota Bidang di dalamnya: [id bidang, anggota]. */
    private function siapkanBidang(string $nama): array
    {
        $idBidang = $this->buatBidang($nama);

        return [$idBidang, $this->buatPengguna('Anggota Bidang', $idBidang)];
    }

    /** Satu laporan lengkap (beserta program kerja dan kegiatannya) dengan status tertentu. */
    private function buatLaporan(Pengguna $pembuat, string $status, string $judul): int
    {
        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $pembuat->id_bidang,
            'nama_program'    => 'Program ' . $judul,
            'tujuan'          => 'Tujuan uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelaksanaan langsung',
            'tanggal_mulai'   => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Tempat uji',
            'anggaran'        => 1000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $pembuat->id_pengguna,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan'    => 'Kegiatan ' . $judul,
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi uji.',
            'dibuat_oleh'      => $pembuat->id_pengguna,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $kegiatan,
            'id_bidang'          => $pembuat->id_bidang,
            'judul_kegiatan'     => $judul,
            'tanggal_kegiatan'   => '2026-11-10',
            'penjelasan_singkat' => 'Penjelasan ' . $judul,
            'status'             => $status,
            'dibuat_oleh'        => $pembuat->id_pengguna,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], 'id_laporan_kegiatan');
    }

    private function daftar(Pengguna $pelaku, array $filter = [])
    {
        return $this->actingAs($pelaku)
            ->getJson(route('api.laporan-kegiatan.bidang-lain', $filter));
    }

    /** Judul laporan pada respons, diurutkan agar tidak bergantung pada urutan tampil. */
    private function judul($respons): array
    {
        $judul = collect($respons->json('data'))->pluck('judul_kegiatan')->all();
        sort($judul);

        return $judul;
    }

    private function baris(int $idLaporan): object
    {
        return DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $idLaporan)->first();
    }

    // ---------- 1. Daftar bidang lain (AC 1) ----------

    public function test_daftar_laporan_setiap_bidang_lain_dapat_dibuka(): void
    {
        [$bidangA, $anggotaA] = $this->siapkanBidang('Bidang Saya');
        [$bidangB, $pembuatB] = $this->siapkanBidang('Bidang B');
        [$bidangC, $pembuatC] = $this->siapkanBidang('Bidang C');

        $this->buatLaporan($anggotaA, 'Terkirim', 'Laporan A');
        $this->buatLaporan($pembuatB, 'Terkirim', 'Laporan B');
        $this->buatLaporan($pembuatC, 'Diperiksa', 'Laporan C');

        $semua = $this->daftar($anggotaA)
            ->assertOk()
            ->assertJsonPath('pesan', null);

        $this->assertSame(['Laporan B', 'Laporan C'], $this->judul($semua));

        $idBidangPilihan = collect($semua->json('daftar_bidang'))->pluck('id_bidang')->all();
        $this->assertEqualsCanonicalizing([$bidangB, $bidangC], $idBidangPilihan);

        $this->assertSame(
            ['Laporan B'],
            $this->judul($this->daftar($anggotaA, ['id_bidang' => $bidangB])->assertOk())
        );
        $this->assertSame(
            ['Laporan C'],
            $this->judul($this->daftar($anggotaA, ['id_bidang' => $bidangC])->assertOk())
        );
    }

    public function test_laporan_bidang_sendiri_tidak_ikut_tampil(): void
    {
        [$bidangA, $anggotaA] = $this->siapkanBidang('Bidang Saya');

        $this->buatLaporan($anggotaA, 'Terkirim', 'Laporan A');

        $this->daftar($anggotaA)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('pesan', 'Belum ada laporan');
    }

    public function test_filter_bidang_sendiri_atau_bidang_tidak_ada_ditolak(): void
    {
        [$bidangA, $anggotaA] = $this->siapkanBidang('Bidang Saya');

        $this->daftar($anggotaA, ['id_bidang' => $bidangA])
            ->assertStatus(422)
            ->assertJsonPath('galat.id_bidang.0', 'Bidang tidak valid');

        $this->daftar($anggotaA, ['id_bidang' => 99999])
            ->assertStatus(422)
            ->assertJsonPath('galat.id_bidang.0', 'Bidang tidak valid');
    }

    public static function peranYangLogin(): array
    {
        return [
            'Admin'           => ['Admin'],
            'Penasihat'       => ['Penasihat'],
            'Bendahara'       => ['Bendahara'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang'  => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranYangLogin')]
    public function test_semua_peran_yang_login_dapat_melihat_laporan_bidang_lain(string $peran): void
    {
        [$bidangA] = $this->siapkanBidang('Bidang Saya');
        [, $pembuatB] = $this->siapkanBidang('Bidang B');

        $this->buatLaporan($pembuatB, 'Terkirim', 'Laporan B');

        $akun = $this->buatPengguna($peran, $bidangA);

        $this->assertSame(['Laporan B'], $this->judul($this->daftar($akun)->assertOk()));
    }

    // ---------- 2. Hanya Terkirim dan Diperiksa (AC 3) ----------

    public function test_hanya_laporan_terkirim_dan_diperiksa_yang_tampil(): void
    {
        [, $anggotaA]         = $this->siapkanBidang('Bidang Saya');
        [$bidangB, $pembuatB] = $this->siapkanBidang('Bidang B');

        $this->buatLaporan($pembuatB, 'Draf', 'Laporan Draf');
        $this->buatLaporan($pembuatB, 'Terkirim', 'Laporan Terkirim');
        $this->buatLaporan($pembuatB, 'Dikembalikan', 'Laporan Dikembalikan');
        $this->buatLaporan($pembuatB, 'Diperiksa', 'Laporan Diperiksa');

        $this->assertSame(
            ['Laporan Diperiksa', 'Laporan Terkirim'],
            $this->judul($this->daftar($anggotaA)->assertOk())
        );

        $this->assertSame(
            ['Laporan Terkirim'],
            $this->judul($this->daftar($anggotaA, ['status' => 'Terkirim'])->assertOk())
        );

        $this->assertSame(
            ['Laporan Diperiksa'],
            $this->judul($this->daftar($anggotaA, ['status' => 'Diperiksa'])->assertOk())
        );
    }

    public function test_filter_status_draf_atau_dikembalikan_ditolak(): void
    {
        [, $anggotaA]         = $this->siapkanBidang('Bidang Saya');
        [$bidangB, $pembuatB] = $this->siapkanBidang('Bidang B');

        $this->buatLaporan($pembuatB, 'Draf', 'Laporan Draf');
        $this->buatLaporan($pembuatB, 'Dikembalikan', 'Laporan Dikembalikan');

        foreach (['Draf', 'Dikembalikan'] as $status) {
            $this->daftar($anggotaA, ['status' => $status])
                ->assertStatus(422)
                ->assertJsonPath('galat.status.0', 'Status tidak valid');
        }
    }

    // ---------- 3. Bidang tanpa laporan (AC 4) ----------

    public function test_bidang_tanpa_laporan_menampilkan_belum_ada_laporan(): void
    {
        [, $anggotaA]               = $this->siapkanBidang('Bidang Saya');
        [$bidangKosong]             = $this->siapkanBidang('Bidang Kosong');
        [$bidangHanyaDraf, $pembuat] = $this->siapkanBidang('Bidang Hanya Draf');

        $this->buatLaporan($pembuat, 'Draf', 'Laporan Draf');
        $this->buatLaporan($pembuat, 'Dikembalikan', 'Laporan Dikembalikan');

        foreach ([$bidangKosong, $bidangHanyaDraf] as $idBidang) {
            $this->daftar($anggotaA, ['id_bidang' => $idBidang])
                ->assertOk()
                ->assertJsonCount(0, 'data')
                ->assertJsonPath('pesan', 'Belum ada laporan');
        }
    }

    // ---------- 4. Tidak ada jalur tambah, ubah, hapus (AC 2) ----------

    public function test_endpoint_bidang_lain_hanya_baca(): void
    {
        [, $anggotaA] = $this->siapkanBidang('Bidang Saya');

        $this->actingAs($anggotaA);

        $this->postJson('/api/laporan-kegiatan/bidang-lain', [])->assertStatus(405);
        $this->putJson('/api/laporan-kegiatan/bidang-lain', [])->assertStatus(405);
        $this->deleteJson('/api/laporan-kegiatan/bidang-lain')->assertStatus(405);
    }

    // ---------- 5. Ubah laporan bidang lain dan tanpa sesi (AC 5) ----------

    public function test_ubah_laporan_bidang_lain_ditolak_dan_data_tidak_berubah(): void
    {
        [, $anggotaA]  = $this->siapkanBidang('Bidang Saya');
        [, $pembuatB]  = $this->siapkanBidang('Bidang B');

        $id         = $this->buatLaporan($pembuatB, 'Draf', 'Laporan B Draf');
        $idKegiatan = $this->baris($id)->id_kegiatan;

        $this->actingAs($anggotaA)
            ->putJson(route('api.laporan-kegiatan.update', ['id' => $id]), [
                'id_kegiatan'        => $idKegiatan,
                'judul_kegiatan'     => 'Judul diubah paksa',
                'tanggal_kegiatan'   => '2026-11-11',
                'penjelasan_singkat' => 'Penjelasan diubah paksa',
            ])
            ->assertNotFound();

        $baris = $this->baris($id);
        $this->assertSame('Laporan B Draf', $baris->judul_kegiatan);
        $this->assertSame('Penjelasan Laporan B Draf', $baris->penjelasan_singkat);
        $this->assertSame('Draf', $baris->status);
    }

    public function test_kirim_laporan_bidang_lain_ditolak_dan_status_tidak_berubah(): void
    {
        [, $anggotaA] = $this->siapkanBidang('Bidang Saya');
        [, $pembuatB] = $this->siapkanBidang('Bidang B');

        $id = $this->buatLaporan($pembuatB, 'Draf', 'Laporan B Draf');

        $this->actingAs($anggotaA)
            ->postJson(route('api.laporan-kegiatan.kirim', ['id' => $id]))
            ->assertNotFound();

        $baris = $this->baris($id);
        $this->assertSame('Draf', $baris->status);
        $this->assertNull($baris->dikirim_pada);
    }

    public function test_tanpa_sesi_ditolak_dan_data_tidak_berubah(): void
    {
        [, $pembuatB] = $this->siapkanBidang('Bidang B');

        $id         = $this->buatLaporan($pembuatB, 'Draf', 'Laporan B Draf');
        $idKegiatan = $this->baris($id)->id_kegiatan;

        $this->getJson(route('api.laporan-kegiatan.bidang-lain'))->assertUnauthorized();

        $this->putJson(route('api.laporan-kegiatan.update', ['id' => $id]), [
            'id_kegiatan'    => $idKegiatan,
            'judul_kegiatan' => 'Judul diubah tanpa sesi',
        ])->assertUnauthorized();

        $this->assertSame('Laporan B Draf', $this->baris($id)->judul_kegiatan);
    }
}
