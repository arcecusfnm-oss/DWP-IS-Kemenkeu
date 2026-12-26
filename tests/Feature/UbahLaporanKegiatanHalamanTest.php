<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-066 (B-081): halaman ubah laporan Draf dan tombol ubah pada status terkunci.
 */
class UbahLaporanKegiatanHalamanTest extends TestCase
{
    use RefreshDatabase;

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
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function buatPengguna(string $peran, int $idBidang, string $username): Pengguna
    {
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

    private function buatProgram(int $idBidang, int $dibuatOleh): int
    {
        return DB::table('program_kerja')->insertGetId([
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
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh): int
    {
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

    /**
     * Siapkan bidang, anggota, kegiatan, dan satu laporan dengan status tertentu.
     */
    private function siapkan(string $status = 'Draf', string $judul = 'Judul Awal'): array
    {
        $bidang  = $this->buatBidang('Bidang Ubah');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_ubah');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $kegiatan,
            'id_bidang'          => $bidang,
            'judul_kegiatan'     => $judul,
            'tanggal_kegiatan'   => now()->toDateString(),
            'penjelasan_singkat' => 'Penjelasan awal.',
            'status'             => $status,
            'dibuat_oleh'        => $anggota->id_pengguna,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], 'id_laporan_kegiatan');

        return [$anggota, $idLaporan, $kegiatan, $bidang];
    }

    public function test_halaman_ubah_draf_tampil_dengan_data_lama(): void
    {
        [$anggota, $idLaporan] = $this->siapkan('Draf', 'Judul Draf Lama');

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertOk()
            ->assertSee('Ubah Laporan Kegiatan')
            ->assertSee('Judul Draf Lama')
            ->assertSee('Penjelasan awal.');
    }

    public function test_judul_berisi_html_tampil_sebagai_teks_biasa(): void
    {
        [$anggota, $idLaporan] = $this->siapkan('Draf', '<b>tes</b>');

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertOk()
            ->assertSee('&lt;b&gt;tes&lt;/b&gt;', false)
            ->assertDontSee('value="<b>tes</b>"', false);
    }

    /**
     * @dataProvider statusTerkunci
     */
    public function test_halaman_ubah_status_terkunci_ditolak(string $status): void
    {
        [$anggota, $idLaporan] = $this->siapkan($status);

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertForbidden();
    }

    public function test_halaman_ubah_laporan_dikembalikan_dapat_dibuka(): void
    {
        [$anggota, $idLaporan] = $this->siapkan('Dikembalikan', 'Judul Revisi');

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertOk()
            ->assertSee('Ubah Laporan Kegiatan')
            ->assertSee('Judul Revisi');
    }

    public static function statusTerkunci(): array
    {
        return [
            'terkirim'  => ['Terkirim'],
            'diperiksa' => ['Diperiksa'],
        ];
    }

    public function test_halaman_ubah_laporan_bidang_lain_tidak_ditemukan(): void
    {
        [, $idLaporan] = $this->siapkan('Draf');

        $bidangLain  = $this->buatBidang('Bidang Lain');
        $anggotaLain = $this->buatPengguna('Anggota Bidang', $bidangLain, 'anggota_lain');

        $this->actingAs($anggotaLain)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertNotFound();
    }

    public function test_halaman_ubah_laporan_tidak_ada_mengembalikan_404(): void
    {
        [$anggota] = $this->siapkan('Draf');

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.ubah', 99999))
            ->assertNotFound();
    }

    public function test_halaman_ubah_tanpa_login_dialihkan(): void
    {
        [, $idLaporan] = $this->siapkan('Draf');

        $this->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertRedirect(route('login'));
    }

    /**
     * @dataProvider peranTidakBerhak
     */
    public function test_halaman_ubah_peran_selain_bidang_ditolak(string $peran): void
    {
        [, $idLaporan, , $bidang] = $this->siapkan('Draf');

        $pengguna = $this->buatPengguna($peran, $bidang, 'peran_' . strtolower(str_replace(' ', '_', $peran)));

        $this->actingAs($pengguna)
            ->get(route('laporan-kegiatan.ubah', $idLaporan))
            ->assertForbidden();
    }

    public static function peranTidakBerhak(): array
    {
        return [
            'pimpinan_bidang' => ['Pimpinan Bidang'],
            'penasihat'       => ['Penasihat'],
            'bendahara'       => ['Bendahara'],
            'admin'           => ['Admin'],
        ];
    }

    public function test_simpan_perubahan_dari_form_kembali_ke_daftar_dengan_pesan_sukses(): void
    {
        [$anggota, $idLaporan, $kegiatan] = $this->siapkan('Draf', 'Judul Lama');

        $this->actingAs($anggota)
            ->put(route('api.laporan-kegiatan.update', $idLaporan), [
                'id_kegiatan'        => $kegiatan,
                'judul_kegiatan'     => 'Judul Baru',
                'tanggal_kegiatan'   => now()->toDateString(),
                'penjelasan_singkat' => 'Penjelasan baru.',
            ])
            ->assertRedirect(route('laporan-kegiatan.index'))
            ->assertSessionHas('sukses', 'Laporan berhasil diperbarui.');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'judul_kegiatan'      => 'Judul Baru',
            'status'              => 'Draf',
        ]);
    }

    public function test_simpan_perubahan_tanggal_besok_ditolak_dan_data_tidak_berubah(): void
    {
        [$anggota, $idLaporan, $kegiatan] = $this->siapkan('Draf', 'Judul Lama');

        $this->actingAs($anggota)
            ->put(route('api.laporan-kegiatan.update', $idLaporan), [
                'id_kegiatan'        => $kegiatan,
                'judul_kegiatan'     => 'Judul Baru',
                'tanggal_kegiatan'   => now('Asia/Jakarta')->addDay()->toDateString(),
                'penjelasan_singkat' => 'Penjelasan baru.',
            ])
            ->assertSessionHasErrors('tanggal_kegiatan');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'judul_kegiatan'      => 'Judul Lama',
        ]);
    }

    public function test_halaman_daftar_memuat_tombol_ubah_di_modal_detail(): void
    {
        [$anggota] = $this->siapkan('Draf');

        $this->actingAs($anggota)
            ->get(route('laporan-kegiatan.index'))
            ->assertOk()
            ->assertSee('id="lkModalUbah"', false);
    }
}