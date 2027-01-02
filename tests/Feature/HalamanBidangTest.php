<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-170 (B-023 / US-010, US-051): feature test halaman khusus setiap bidang.
 * Satu kelompok skenario per Acceptance Criteria B-023 (AC 1-6).
 */
class HalamanBidangTest extends TestCase
{
    use RefreshDatabase;

    private int $urutan = 0;

    // ---------- Helper ----------

    private function buatBidang(string $nama, ?int $idPenanggungJawab = null): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang'                => $nama,
            'id_penanggung_jawab_sistem' => $idPenanggungJawab,
            'created_at'                 => now(),
            'updated_at'                 => now(),
        ], 'id_bidang');
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran = 'Anggota Bidang', ?int $idBidang = null): Pengguna
    {
        $username = 'uji170_' . (++$this->urutan);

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

    private function buatAnggota(int $idBidang, string $nama, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('anggota')->insertGetId(array_merge([
            'nama_lengkap'   => $nama,
            'nama_panggilan' => explode(' ', $nama)[0],
            'nomor_telepon'  => '081234567890',
            'id_bidang'      => $idBidang,
            'status'         => 'aktif',
            'dibuat_oleh'    => $dibuatOleh,
            'created_at'     => now(),
            'updated_at'     => now(),
        ], $ubah), 'id_anggota');
    }

    private function buatProgramKerja(int $idBidang, string $namaProgram, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang'       => $idBidang,
            'nama_program'    => $namaProgram,
            'tujuan'          => 'Tujuan ' . $namaProgram,
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 3000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $dibuatOleh,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], $ubah), 'id_program_kerja');
    }

    private function buatLaporanKegiatan(
        int $idBidang,
        int $idProgram,
        string $judul,
        string $status,
        int $dibuatOleh
    ): int {
        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan ' . $judul,
            'tanggal_mulai'    => '2026-11-12',
            'tanggal_selesai'  => '2026-11-15',
            'deskripsi'        => 'Deskripsi kegiatan.',
            'dibuat_oleh'      => $dibuatOleh,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => $judul,
            'tanggal_kegiatan'   => '2026-11-14',
            'penjelasan_singkat' => 'Ringkasan ' . $judul,
            'status'             => $status,
            'dibuat_oleh'        => $dibuatOleh,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], 'id_laporan_kegiatan');
    }

    private function bukaBidang(Pengguna $pelaku, int $idBidang)
    {
        return $this->actingAs($pelaku)
            ->getJson(route('api.bidang.show', ['idBidang' => $idBidang]));
    }

    // ---------- AC 1: setiap bidang punya halaman sendiri, termasuk bidang baru ----------

    public function test_ac1_setiap_bidang_termasuk_bidang_baru_memiliki_halaman_sendiri(): void
    {
        $idPendidikan = $this->buatBidang('Pendidikan');
        $idSosialBaru = $this->buatBidang('Sosial Budaya Baru');
        $pengguna     = $this->buatPengguna('Anggota Bidang', $idPendidikan);

        $this->bukaBidang($pengguna, $idPendidikan)
            ->assertOk()
            ->assertJsonPath('bidang.id_bidang', $idPendidikan)
            ->assertJsonPath('bidang.nama_bidang', 'Pendidikan');

        $this->bukaBidang($pengguna, $idSosialBaru)
            ->assertOk()
            ->assertJsonPath('bidang.id_bidang', $idSosialBaru)
            ->assertJsonPath('bidang.nama_bidang', 'Sosial Budaya Baru');
    }

    // ---------- AC 2: memuat program kerja, laporan kegiatan, dan daftar anggota ----------

    public function test_ac2_halaman_memuat_program_kerja_laporan_kegiatan_dan_daftar_anggota_bidang(): void
    {
        $idEkonomi = $this->buatBidang('Ekonomi');
        $idLain    = $this->buatBidang('Pendidikan');
        $pengguna  = $this->buatPengguna('Anggota Bidang', $idEkonomi);

        $progEkonomi = $this->buatProgramKerja($idEkonomi, 'Pelatihan UMKM', $pengguna->id_pengguna);
        $this->buatLaporanKegiatan($idEkonomi, $progEkonomi, 'Laporan Bazar UMKM', 'Terkirim', $pengguna->id_pengguna);
        $this->buatAnggota($idEkonomi, 'Siti Aminah', $pengguna->id_pengguna);

        // Data bidang lain tidak boleh tercampur
        $progLain = $this->buatProgramKerja($idLain, 'Seminar Pendidikan', $pengguna->id_pengguna);
        $this->buatLaporanKegiatan($idLain, $progLain, 'Laporan Seminar Pendidikan', 'Terkirim', $pengguna->id_pengguna);
        $this->buatAnggota($idLain, 'Rina Kartika', $pengguna->id_pengguna);

        $res = $this->bukaBidang($pengguna, $idEkonomi)
            ->assertOk()
            ->assertJsonCount(1, 'program_kerja.data')
            ->assertJsonPath('program_kerja.data.0.nama_program', 'Pelatihan UMKM')
            ->assertJsonCount(1, 'laporan_kegiatan.data')
            ->assertJsonPath('laporan_kegiatan.data.0.judul_kegiatan', 'Laporan Bazar UMKM')
            ->assertJsonCount(1, 'anggota.data')
            ->assertJsonPath('anggota.data.0.nama_lengkap', 'Siti Aminah');

        $isi = $res->getContent();
        $this->assertStringNotContainsString('Seminar Pendidikan', $isi);
        $this->assertStringNotContainsString('Laporan Seminar Pendidikan', $isi);
        $this->assertStringNotContainsString('Rina Kartika', $isi);
    }

    // ---------- AC 3: penanggung jawab sistem tampil atau 'Belum ditetapkan' ----------

    public function test_ac3_nama_penanggung_jawab_sistem_tampil_jika_sudah_ditetapkan(): void
    {
        $idBidang = $this->buatBidang('Sekretariat');
        $admin    = $this->buatPengguna('Admin', null);
        $idPj     = $this->buatAnggota($idBidang, 'Dewi Lestari', $admin->id_pengguna);

        DB::table('bidang')
            ->where('id_bidang', $idBidang)
            ->update(['id_penanggung_jawab_sistem' => $idPj]);

        $this->bukaBidang($admin, $idBidang)
            ->assertOk()
            ->assertJsonPath('penanggung_jawab_sistem', 'Dewi Lestari');
    }

    public function test_ac3_penanggung_jawab_sistem_tampil_belum_ditetapkan_jika_kosong_atau_nonaktif(): void
    {
        $idKosong   = $this->buatBidang('Bidang Tanpa PJ');
        $idNonaktif = $this->buatBidang('Bidang PJ Nonaktif');
        $admin      = $this->buatPengguna('Admin', null);

        $idAnggotaNonaktif = $this->buatAnggota($idNonaktif, 'Mantan Anggota', $admin->id_pengguna, [
            'status' => 'nonaktif',
        ]);
        DB::table('bidang')
            ->where('id_bidang', $idNonaktif)
            ->update(['id_penanggung_jawab_sistem' => $idAnggotaNonaktif]);

        $this->bukaBidang($admin, $idKosong)
            ->assertOk()
            ->assertJsonPath('penanggung_jawab_sistem', 'Belum ditetapkan');

        $this->bukaBidang($admin, $idNonaktif)
            ->assertOk()
            ->assertJsonPath('penanggung_jawab_sistem', 'Belum ditetapkan');
    }

    // ---------- AC 4: tanpa alamat & tanggal lahir; laporan Draf bidang lain tidak tampil ----------

    public function test_ac4_daftar_anggota_tidak_menampilkan_alamat_dan_tanggal_lahir(): void
    {
        $idBidang = $this->buatBidang('Pendidikan');
        $pengguna = $this->buatPengguna('Anggota Bidang', $idBidang);

        $this->buatAnggota($idBidang, 'Nadia Putri', $pengguna->id_pengguna, [
            'nomor_telepon' => '089988776655',
        ]);

        $res = $this->bukaBidang($pengguna, $idBidang)->assertOk();

        $anggotaPertama = $res->json('anggota.data.0');
        $this->assertSame('Nadia Putri', $anggotaPertama['nama_lengkap']);
        $this->assertArrayNotHasKey('alamat', $anggotaPertama);
        $this->assertArrayNotHasKey('tanggal_lahir', $anggotaPertama);
        $this->assertArrayNotHasKey('nomor_telepon', $anggotaPertama);
        $this->assertStringNotContainsString('089988776655', $res->getContent());
    }

    public function test_ac4_laporan_draf_bidang_lain_tidak_tampil_tetapi_tampil_di_bidang_sendiri(): void
    {
        $idPendidikan = $this->buatBidang('Pendidikan');
        $idEkonomi    = $this->buatBidang('Ekonomi');

        $anggotaPendidikan = $this->buatPengguna('Anggota Bidang', $idPendidikan);
        $anggotaEkonomi    = $this->buatPengguna('Anggota Bidang', $idEkonomi);
        $penasihat         = $this->buatPengguna('Penasihat', null);

        $program = $this->buatProgramKerja($idPendidikan, 'Program Literasi', $anggotaPendidikan->id_pengguna);
        $this->buatLaporanKegiatan($idPendidikan, $program, 'Laporan Draf Rahasia', 'Draf', $anggotaPendidikan->id_pengguna);
        $this->buatLaporanKegiatan($idPendidikan, $program, 'Laporan Resmi Terkirim', 'Terkirim', $anggotaPendidikan->id_pengguna);

        // Anggota bidang lain & Penasihat (tanpa bidang) tidak melihat laporan Draf
        foreach ([$anggotaEkonomi, $penasihat] as $pengamat) {
            $resLain = $this->bukaBidang($pengamat, $idPendidikan)
                ->assertOk()
                ->assertJsonCount(1, 'laporan_kegiatan.data')
                ->assertJsonPath('laporan_kegiatan.data.0.judul_kegiatan', 'Laporan Resmi Terkirim');

            $this->assertStringNotContainsString('Laporan Draf Rahasia', $resLain->getContent());
        }

        // Anggota bidang sendiri melihat Draf dan Terkirim
        $this->bukaBidang($anggotaPendidikan, $idPendidikan)
            ->assertOk()
            ->assertJsonCount(2, 'laporan_kegiatan.data');
    }

    // ---------- AC 5: ID bidang tidak ada (404) & bagian kosong diberi pesan informasi ----------

    public function test_ac5_id_bidang_tidak_ada_mengembalikan_404(): void
    {
        $pengguna = $this->buatPengguna('Anggota Bidang', $this->buatBidang('Pendidikan'));

        $this->bukaBidang($pengguna, 99999)
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Bidang tidak ditemukan.');
    }

    public function test_ac5_bagian_kosong_diberi_pesan_informasi(): void
    {
        $idBidangKosong = $this->buatBidang('Bidang Baru Kosong');
        $pengguna       = $this->buatPengguna('Admin', null);

        $this->bukaBidang($pengguna, $idBidangKosong)
            ->assertOk()
            ->assertJsonCount(0, 'program_kerja.data')
            ->assertJsonPath('program_kerja.pesan', 'Belum ada program kerja untuk bidang ini.')
            ->assertJsonCount(0, 'laporan_kegiatan.data')
            ->assertJsonPath('laporan_kegiatan.pesan', 'Belum ada laporan kegiatan untuk bidang ini.')
            ->assertJsonCount(0, 'anggota.data')
            ->assertJsonPath('anggota.pesan', 'Belum ada anggota aktif untuk bidang ini.');
    }

    // ---------- AC 6: hanya dapat dibuka pengguna yang sudah masuk ----------

    public function test_ac6_tanpa_sesi_ditolak_401_atau_diarahkan_ke_login(): void
    {
        $idBidang = $this->buatBidang('Pendidikan');

        $this->getJson(route('api.bidang.show', ['idBidang' => $idBidang]))
            ->assertUnauthorized();

        $this->get(route('api.bidang.show', ['idBidang' => $idBidang]))
            ->assertRedirect(route('login'));
    }

    public static function semuaPeran(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penasihat'        => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang'  => ['Pimpinan Bidang'],
            'Anggota Bidang'   => ['Anggota Bidang'],
            'Sekretariat'      => ['Sekretariat'],
            'Bendahara'        => ['Bendahara'],
        ];
    }

    #[DataProvider('semuaPeran')]
    public function test_ac6_semua_peran_yang_sudah_masuk_dapat_membuka_halaman_bidang(string $peran): void
    {
        $idBidang = $this->buatBidang('Pendidikan');
        $akun     = $this->buatPengguna($peran, $peran === 'Anggota Bidang' ? $idBidang : null);

        $this->bukaBidang($akun, $idBidang)
            ->assertOk()
            ->assertJsonPath('bidang.id_bidang', $idBidang);
    }
}