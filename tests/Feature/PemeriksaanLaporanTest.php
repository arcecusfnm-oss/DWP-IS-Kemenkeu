<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-072 (B-060): Pengujian pemeriksaan laporan kegiatan oleh Admin.
 * Fokus: pemeriksaan berhasil, status salah ditolak, dan akses non-Admin.
 */
class PemeriksaanLaporanTest extends TestCase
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
        $username = 'uji72_' . Str::lower(Str::random(8));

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

    /** Buat satu laporan dengan status tertentu, kembalikan id-nya. */
    private function buatLaporan(string $status): int
    {
        $idBidang = $this->buatBidang('Bidang Periksa');
        $pembuat  = $this->buatPengguna('Anggota Bidang', $idBidang);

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
            'dibuat_oleh'     => $pembuat->id_pengguna,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Pengujian',
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $pembuat->id_pengguna,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => 'Laporan Periksa ' . $status,
            'tanggal_kegiatan'   => '2026-11-05',
            'penjelasan_singkat' => 'Penjelasan laporan',
            'status'             => $status,
            'dibuat_oleh'        => $pembuat->id_pengguna,
            'dikirim_pada'       => $status === 'Draf' ? null : now(),
            'dikirim_oleh'       => $status === 'Draf' ? null : $pembuat->id_pengguna,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], 'id_laporan_kegiatan');
    }

    private function periksa(Pengguna $pelaku, int $id)
    {
        return $this->actingAs($pelaku)
            ->postJson(route('api.pemeriksaan-laporan.periksa', ['id' => $id]));
    }

    private function kembalikan(Pengguna $pelaku, int $id, array $data = [])
    {
        return $this->actingAs($pelaku)->postJson(
            route('api.pemeriksaan-laporan.kembalikan', ['id' => $id]),
            $data
        );
    }

    public function test_admin_berhasil_menandai_laporan_terkirim_menjadi_diperiksa(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id    = $this->buatLaporan('Terkirim');

        $this->periksa($admin, $id)
            ->assertOk()
            ->assertJsonPath('pesan', 'Laporan ditandai Diperiksa.')
            ->assertJsonPath('id_laporan_kegiatan', $id)
            ->assertJsonPath('status', 'Diperiksa');

        $laporan = DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->first();

        $this->assertSame('Diperiksa', $laporan->status);
        $this->assertSame($admin->id_pengguna, (int) $laporan->diperiksa_oleh);
        $this->assertNotNull($laporan->diperiksa_pada);
    }

    public function test_pemeriksaan_tercatat_di_log_tanpa_isi_laporan(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id    = $this->buatLaporan('Terkirim');
        Log::spy();

        $this->periksa($admin, $id)->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($admin, $id) {
                return $pesan === 'Laporan kegiatan diperiksa'
                    && $konteks['pemeriksa_id'] === $admin->id_pengguna
                    && (int) $konteks['id_laporan_kegiatan'] === $id
                    && isset($konteks['dicatat_pada'])
                    && ! array_key_exists('penjelasan_singkat', $konteks)
                    && ! array_key_exists('judul_kegiatan', $konteks);
            })
            ->once();
    }

    public function test_laporan_yang_sudah_diperiksa_tidak_hilang_dari_antrean_lain(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id    = $this->buatLaporan('Terkirim');

        $this->periksa($admin, $id)->assertOk();

        $this->actingAs($admin)
            ->getJson(route('api.pemeriksaan-laporan.show', ['id' => $id]))
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');
    }

    public function test_admin_berhasil_mengembalikan_laporan_terkirim(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan('Terkirim');
        $catatan = '  Mohon lengkapi dokumentasi kegiatan.  ';

        $this->kembalikan($admin, $id, ['catatan' => $catatan])
            ->assertOk()
            ->assertJsonPath('pesan', 'Laporan berhasil dikembalikan.')
            ->assertJsonPath('id_laporan_kegiatan', $id)
            ->assertJsonPath('status', 'Dikembalikan');

        $laporan = DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->first();

        $this->assertSame('Dikembalikan', $laporan->status);
        $this->assertSame(trim($catatan), $laporan->catatan);
        $this->assertSame($admin->id_pengguna, (int) $laporan->dikembalikan_oleh);
        $this->assertNotNull($laporan->dikembalikan_pada);
    }

    public function test_alasan_pengembalian_kosong_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan('Terkirim');

        $this->kembalikan($admin, $id, ['catatan' => '   '])
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Alasan pengembalian laporan wajib diisi.');

        $laporan = DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->first();

        $this->assertSame('Terkirim', $laporan->status);
        $this->assertNull($laporan->dikembalikan_oleh);
        $this->assertNull($laporan->dikembalikan_pada);
    }

    public function test_laporan_selain_terkirim_tidak_dapat_dikembalikan(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan('Diperiksa');

        $this->kembalikan($admin, $id, ['catatan' => 'Perlu perbaikan.'])
            ->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Hanya laporan berstatus Terkirim yang dapat dikembalikan.'
            );

        $laporan = DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->first();

        $this->assertSame('Diperiksa', $laporan->status);
        $this->assertNull($laporan->dikembalikan_oleh);
    }

    public function test_pengembalian_laporan_tidak_ditemukan(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->kembalikan($admin, 999999, ['catatan' => 'Perlu perbaikan.'])
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');
    }

    public static function statusSalah(): array
    {
        return [
            'draf'         => ['Draf'],
            'dikembalikan' => ['Dikembalikan'],
            'diperiksa'    => ['Diperiksa'],
        ];
    }

    #[DataProvider('statusSalah')]
    public function test_status_selain_terkirim_ditolak_dan_tidak_berubah(string $status): void
    {
        $admin = $this->buatPengguna('Admin');
        $id    = $this->buatLaporan($status);

        $this->periksa($admin, $id)
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Hanya laporan berstatus Terkirim yang dapat ditandai Diperiksa.');

        $laporan = DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->first();

        $this->assertSame($status, $laporan->status);
        $this->assertNull($laporan->diperiksa_oleh);
    }

    public function test_laporan_tidak_ditemukan_mengembalikan_404(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->periksa($admin, 999999)
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');
    }

    public static function peranDitolak(): array
    {
        return [
            'penasihat'        => ['Penasihat'],
            'pimpinan bidang'  => ['Pimpinan Bidang'],
            'anggota bidang'   => ['Anggota Bidang'],
            'bendahara'        => ['Bendahara'],
            'penanggung jawab' => ['Penanggung Jawab'],
        ];
    }

    #[DataProvider('peranDitolak')]
    public function test_non_admin_ditolak_403_dan_status_tidak_berubah(string $peran): void
    {
        $id    = $this->buatLaporan('Terkirim');
        $akun  = $this->buatPengguna($peran, $this->buatBidang('Bidang Non Admin'));

        $this->periksa($akun, $id)->assertForbidden();

        $laporan = DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->first();

        $this->assertSame('Terkirim', $laporan->status);
        $this->assertNull($laporan->diperiksa_oleh);
    }

    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $id = $this->buatLaporan('Terkirim');

        $this->postJson(route('api.pemeriksaan-laporan.periksa', ['id' => $id]))
            ->assertUnauthorized();

        $this->assertSame(
            'Terkirim',
            DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->value('status')
        );
    }
}