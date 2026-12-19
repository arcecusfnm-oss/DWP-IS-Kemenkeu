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
 * T-097 (B-073): pengujian penambahan catatan laporan oleh Admin.
 */
class CatatanLaporanTest extends TestCase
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
        $username = 'uji097_' . Str::lower(Str::random(8));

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

    private function buatLaporan(string $status = 'Diperiksa'): int
    {
        $idBidang = $this->buatBidang('Bidang Catatan');
        $pembuat = $this->buatPengguna('Anggota Bidang', $idBidang);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Pengujian Catatan',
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
            'nama_kegiatan'    => 'Kegiatan Pengujian Catatan',
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $pembuat->id_pengguna,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'      => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => 'Laporan Pengujian Catatan',
            'tanggal_kegiatan'   => '2026-11-05',
            'penjelasan_singkat' => 'Penjelasan laporan',
            'status'             => $status,
            'dibuat_oleh'        => $pembuat->id_pengguna,
            'dikirim_pada'       => now(),
            'dikirim_oleh'       => $pembuat->id_pengguna,
            'diperiksa_pada'     => $status === 'Diperiksa' ? now() : null,
            'diperiksa_oleh'     => null,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], 'id_laporan_kegiatan');
    }

    private function tambahCatatan(Pengguna $pelaku, int $id, string $isi)
    {
        return $this->actingAs($pelaku)->postJson(
            route('api.pemeriksaan-laporan.catatan.store', ['id' => $id]),
            ['isi' => $isi]
        );
    }

    public function test_admin_berhasil_menambahkan_catatan_pada_laporan_terkirim(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan('Terkirim');
        $isi = 'Catatan untuk laporan yang baru dikirim.';

        $this->tambahCatatan($admin, $id, $isi)
            ->assertCreated()
            ->assertJsonPath('pesan', 'Catatan laporan berhasil ditambahkan.')
            ->assertJsonPath('id_laporan_kegiatan', $id);

        $catatan = DB::table('catatan_laporan')
            ->where('id_laporan_kegiatan', $id)
            ->first();

        $this->assertNotNull($catatan);
        $this->assertSame($isi, $catatan->isi);
        $this->assertSame($admin->id_pengguna, (int) $catatan->dibuat_oleh);
    }

    public function test_admin_berhasil_menambahkan_catatan_pada_laporan_diperiksa(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();
        $isi = 'Mohon lengkapi dokumentasi kegiatan.';

        $this->tambahCatatan($admin, $id, $isi)
            ->assertCreated()
            ->assertJsonPath('pesan', 'Catatan laporan berhasil ditambahkan.')
            ->assertJsonPath('id_laporan_kegiatan', $id);

        $catatan = DB::table('catatan_laporan')
            ->where('id_laporan_kegiatan', $id)
            ->first();

        $this->assertNotNull($catatan);
        $this->assertSame($isi, $catatan->isi);
        $this->assertSame($admin->id_pengguna, (int) $catatan->dibuat_oleh);
    }

    public function test_catatan_tepat_2000_karakter_diterima(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();
        $isi = str_repeat('A', 2000);

        $this->tambahCatatan($admin, $id, $isi)->assertCreated();

        $isiTersimpan = DB::table('catatan_laporan')
            ->where('id_laporan_kegiatan', $id)
            ->value('isi');

        $this->assertSame(2000, mb_strlen($isiTersimpan));
    }

    public function test_catatan_2001_karakter_ditolak_dengan_pesan_yang_jelas(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();
        $isi = str_repeat('A', 2001);

        $this->tambahCatatan($admin, $id, $isi)
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.isi.0',
                'Catatan laporan maksimal 2000 karakter'
            );

        $this->assertSame(
            0,
            DB::table('catatan_laporan')
                ->where('id_laporan_kegiatan', $id)
                ->count()
        );
    }

    public function test_catatan_dipangkas_dan_dicatat_di_log_tanpa_mencatat_isinya(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();
        $isi = 'Isi catatan rahasia pengujian';

        Log::spy();

        $this->tambahCatatan($admin, $id, '  ' . $isi . '  ')
            ->assertCreated();

        $this->assertSame(
            $isi,
            DB::table('catatan_laporan')->where('id_laporan_kegiatan', $id)->value('isi')
        );

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($admin, $id, $isi) {
                return $pesan === 'Admin menambahkan catatan laporan'
                    && $konteks['admin_id'] === $admin->id_pengguna
                    && (int) $konteks['id_laporan_kegiatan'] === $id
                    && isset($konteks['id_catatan_laporan'])
                    && ! array_key_exists('isi', $konteks)
                    && ! str_contains(json_encode($konteks), $isi);
            })
            ->once();
    }

    public static function catatanTidakValid(): array
    {
        return [
            'kosong' => [''],
            'hanya spasi' => ['   '],
            'tab dan spasi' => [" \t  "],
        ];
    }

    #[DataProvider('catatanTidakValid')]
    public function test_catatan_kosong_atau_hanya_spasi_ditolak(string $isi): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();

        $this->tambahCatatan($admin, $id, $isi)
            ->assertUnprocessable();

        $this->assertSame(
            0,
            DB::table('catatan_laporan')->where('id_laporan_kegiatan', $id)->count()
        );
    }

    public function test_catatan_pada_laporan_draf_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan('Draf');

        $this->tambahCatatan($admin, $id, 'Catatan pengujian')
            ->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Catatan hanya dapat ditambahkan pada laporan berstatus Terkirim atau Diperiksa.'
            );

        $this->assertSame(
            0,
            DB::table('catatan_laporan')->where('id_laporan_kegiatan', $id)->count()
        );
    }

    public function test_laporan_tidak_ditemukan_mengembalikan_404(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->tambahCatatan($admin, 999999, 'Catatan pengujian')
            ->assertNotFound();
    }

    public static function peranDitolak(): array
    {
        return [
            'penasihat' => ['Penasihat'],
            'pimpinan bidang' => ['Pimpinan Bidang'],
            'anggota bidang' => ['Anggota Bidang'],
            'bendahara' => ['Bendahara'],
            'penanggung jawab' => ['Penanggung Jawab'],
        ];
    }

    #[DataProvider('peranDitolak')]
    public function test_non_admin_ditolak_403(string $peran): void
    {
        $id = $this->buatLaporan();
        $akun = $this->buatPengguna($peran, $this->buatBidang('Bidang Non Admin'));

        $this->tambahCatatan($akun, $id, 'Catatan pengujian')
            ->assertForbidden();

        $this->assertSame(
            0,
            DB::table('catatan_laporan')->where('id_laporan_kegiatan', $id)->count()
        );
    }

    public function test_catatan_admin_tampil_ke_pengisi_laporan(): void
    {
        // Siapkan: Admin, laporan, dan akun pengisinya
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatLaporan();
        $pengisi = Pengguna::find(
            DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->value('dibuat_oleh')
        );

        // Jalankan: Admin memberi catatan
        $this->tambahCatatan($admin, $id, 'Mohon lengkapi foto kegiatan.')->assertCreated();

        // Cek: pengisi melihat tanda catatan baru di daftar
        $this->actingAs($pengisi)
            ->getJson(route('api.laporan-kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.ada_catatan_baru', 1);

        // Cek: isi catatan tampil saat pengisi membuka laporan
        $this->actingAs($pengisi)
            ->getJson(route('api.laporan-kegiatan.show', ['id' => $id]))
            ->assertOk()
            ->assertJsonPath('catatan.0.isi', 'Mohon lengkapi foto kegiatan.');
    }

    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $id = $this->buatLaporan();

        $this->postJson(
            route('api.pemeriksaan-laporan.catatan.store', ['id' => $id]),
            ['isi' => 'Catatan pengujian']
        )->assertUnauthorized();

        $this->assertSame(
            0,
            DB::table('catatan_laporan')->where('id_laporan_kegiatan', $id)->count()
        );
    }
}
