<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-080 (B-105): feature test arsip data lama (endpoint T-078).
 *
 * Skenario: data lewat batas berpindah dan data baru tidak (AC 1),
 * daftar biasa menyembunyikan arsip (AC 2), jalankan ulang tidak
 * menggandakan (AC 3), tanpa data (AC 4), non-Admin (AC 5).
 * Tambahan: riwayat tetap benar (AC 6), tanpa CSRF (AC 7), dan tanpa sesi.
 *
 * Mandiri: peran, bidang, akun, dan data dibuat di dalam test.
 * RefreshDatabase, pola yang sama dengan AnggotaBidangSayaTest (T-54).
 */
class ArsipDataLamaTest extends TestCase
{
    use RefreshDatabase;

    // Waktu dibekukan, jadi batas usia arsip (1 tahun) selalu 2025-12-24.
    private const SEKARANG = '2026-12-24 10:00:00';

    private const TANGGAL_LAMA = '2024-06-15';

    private const TANGGAL_BARU = '2026-06-15';

    private Bidang $ekonomi;

    private Pengguna $admin;

    // ---------------------------------------------------------------- setup

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::SEKARANG));

        $this->ekonomi = $this->bidang('Ekonomi');
        $this->admin   = $this->buatAkun('Admin', null);
    }

    private function buatAkun(string $namaPeran, ?int $idBidang): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);
        $username = 'uji_' . uniqid();

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap'           => 'Akun ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => Hash::make('Rahasia123!'),
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran'               => $peran->id_peran,
            'id_bidang'              => $idBidang,
            'created_at'             => now(),
            'updated_at'             => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function bidang(string $nama): Bidang
    {
        return Bidang::firstOrCreate(['nama_bidang' => $nama]);
    }

    /**
     * Satu program kerja, satu kegiatan, dan satu laporan pada tanggal yang sama.
     */
    private function buatData(string $nama, string $tanggal, array $ubahProgram = []): array
    {
        $waktu = ['created_at' => now(), 'updated_at' => now()];

        $idProgram = DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang'       => $this->ekonomi->id_bidang,
            'nama_program'    => 'Program ' . $nama,
            'tujuan'          => 'Tujuan uji T-080',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Rapat',
            'tanggal_mulai'   => $tanggal,
            'tanggal_selesai' => $tanggal,
            'tempat'          => 'Ruang Rapat',
            'anggaran'        => 500000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $this->admin->id_pengguna,
        ], $waktu, $ubahProgram), 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan ' . $nama,
            'tanggal_mulai'    => $tanggal,
            'tanggal_selesai'  => $tanggal,
            'deskripsi'        => 'Deskripsi uji T-080',
            'dibuat_oleh'      => $this->admin->id_pengguna,
        ] + $waktu, 'id_kegiatan');

        $idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $idKegiatan,
            'id_bidang'          => $this->ekonomi->id_bidang,
            'judul_kegiatan'     => 'Laporan ' . $nama,
            'tanggal_kegiatan'   => $tanggal,
            'penjelasan_singkat' => 'Penjelasan uji T-080',
            'status'             => 'Diperiksa',
            'dibuat_oleh'        => $this->admin->id_pengguna,
        ] + $waktu, 'id_laporan_kegiatan');

        return ['program' => $idProgram, 'laporan' => $idLaporan];
    }

    private function jalankanArsip(array $data = [])
    {
        return $this->actingAs($this->admin)->postJson(route('admin.arsip-data-lama'), $data);
    }

    private function arsipProgram(int $id): ?string
    {
        return DB::table('program_kerja')->where('id_program_kerja', $id)->value('diarsipkan_pada');
    }

    private function arsipLaporan(int $id): ?string
    {
        return DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)->value('diarsipkan_pada');
    }

    // ------------------------------------------------- AC 1: data lewat batas berpindah

    public function test_data_lewat_batas_diarsipkan_dan_data_baru_tidak(): void
    {
        $lama = $this->buatData('Lama', self::TANGGAL_LAMA);
        $baru = $this->buatData('Baru', self::TANGGAL_BARU);

        $this->jalankanArsip()
            ->assertOk()
            ->assertJsonPath('batas_tanggal', '2025-12-24')
            ->assertJsonPath('jumlah_program_kerja_diarsipkan', 1)
            ->assertJsonPath('jumlah_laporan_diarsipkan', 1);

        $this->assertNotNull($this->arsipProgram($lama['program']));
        $this->assertNotNull($this->arsipLaporan($lama['laporan']));
        $this->assertNull($this->arsipProgram($baru['program']));
        $this->assertNull($this->arsipLaporan($baru['laporan']));
    }

    public function test_data_tepat_satu_tahun_belum_diarsipkan(): void
    {
        $lewatSehari = $this->buatData('Lewat Sehari', '2025-12-23');
        $tepatBatas  = $this->buatData('Tepat Batas', '2025-12-24');

        $this->jalankanArsip()->assertOk();

        $this->assertNotNull($this->arsipProgram($lewatSehari['program']));
        $this->assertNotNull($this->arsipLaporan($lewatSehari['laporan']));
        $this->assertNull($this->arsipProgram($tepatBatas['program']));
        $this->assertNull($this->arsipLaporan($tepatBatas['laporan']));
    }

    public function test_program_kerja_yang_sudah_dihapus_tidak_ikut_diarsipkan(): void
    {
        $dihapus = $this->buatData('Dihapus', self::TANGGAL_LAMA, ['dihapus_pada' => now()]);

        $this->jalankanArsip(['jenis' => 'program_kerja'])
            ->assertOk()
            ->assertJsonPath('jumlah_program_kerja_diarsipkan', 0);

        $this->assertNull($this->arsipProgram($dihapus['program']));
    }

    // ------------------------------------------------- AC 2: daftar biasa menyembunyikan arsip

    #[DataProvider('daftarBiasa')]
    public function test_data_terarsip_tidak_tampil_pada_daftar_biasa(
        string $rute,
        string $namaPeran,
        ?string $namaBidang,
        string $kolom,
        string $awalan
    ): void {
        $this->buatData('Lama', self::TANGGAL_LAMA);
        $this->buatData('Baru', self::TANGGAL_BARU);

        $akun = $this->buatAkun($namaPeran, $namaBidang ? $this->bidang($namaBidang)->id_bidang : null);

        $isiDaftar = fn (): array => collect(
            $this->actingAs($akun)->getJson(route($rute))->assertOk()->json('data')
        )->pluck($kolom)->all();

        // Sebelum arsip, keduanya tampil.
        $sebelum = $isiDaftar();
        $this->assertContains($awalan . ' Lama', $sebelum);
        $this->assertContains($awalan . ' Baru', $sebelum);

        $this->jalankanArsip()->assertOk();

        // Setelah arsip, hanya data baru yang tampil.
        $sesudah = $isiDaftar();
        $this->assertNotContains($awalan . ' Lama', $sesudah);
        $this->assertContains($awalan . ' Baru', $sesudah);
    }

    // ------------------------------------------------- AC 3: jalankan ulang dan log arsip

    public function test_jalankan_ulang_tidak_menggandakan_atau_menghilangkan_data(): void
    {
        $lama = $this->buatData('Lama', self::TANGGAL_LAMA);
        $this->buatData('Baru', self::TANGGAL_BARU);

        $this->jalankanArsip()->assertOk();
        $waktuProgram = $this->arsipProgram($lama['program']);
        $waktuLaporan = $this->arsipLaporan($lama['laporan']);

        $this->travel(1)->hours();

        $this->jalankanArsip()
            ->assertOk()
            ->assertJsonPath('jumlah_program_kerja_diarsipkan', 0)
            ->assertJsonPath('jumlah_laporan_diarsipkan', 0);

        // Jumlah baris tetap dan waktu arsip pertama tidak tertimpa.
        $this->assertDatabaseCount('program_kerja', 2);
        $this->assertDatabaseCount('laporan_kegiatan', 2);
        $this->assertSame($waktuProgram, $this->arsipProgram($lama['program']));
        $this->assertSame($waktuLaporan, $this->arsipLaporan($lama['laporan']));
    }

    public function test_setiap_arsip_dicatat_di_log_arsip_beserta_jumlahnya(): void
    {
        $this->buatData('Lama', self::TANGGAL_LAMA);

        $this->jalankanArsip()->assertOk();
        $this->jalankanArsip()->assertOk();

        $log = DB::table('log_arsip')->orderBy('id_log_arsip')->get();

        $this->assertCount(2, $log);
        $this->assertSame([1, 0], $log->pluck('jumlah_program_kerja')->map(fn ($n) => (int) $n)->all());
        $this->assertSame([1, 0], $log->pluck('jumlah_laporan_kegiatan')->map(fn ($n) => (int) $n)->all());
        $this->assertSame($this->admin->id_pengguna, (int) $log[0]->dijalankan_oleh);
    }

    // ------------------------------------------------- AC 4: tidak ada data

    public function test_tanpa_data_lewat_batas_menampilkan_pesan(): void
    {
        $baru = $this->buatData('Baru', self::TANGGAL_BARU);

        $this->jalankanArsip()
            ->assertOk()
            ->assertJsonPath('pesan', 'Tidak ada data untuk diarsipkan');

        $this->assertNull($this->arsipProgram($baru['program']));
        $this->assertNull($this->arsipLaporan($baru['laporan']));
    }

    // ------------------------------------------------- AC 5: pembatasan peran dan tanpa sesi

    #[DataProvider('peranTidakBerhak')]
    public function test_peran_selain_admin_ditolak_403(string $namaPeran): void
    {
        $lama = $this->buatData('Lama', self::TANGGAL_LAMA);
        $akun = $this->buatAkun($namaPeran, $this->ekonomi->id_bidang);

        $this->actingAs($akun)
            ->postJson(route('admin.arsip-data-lama'))
            ->assertForbidden();

        $this->assertNull($this->arsipProgram($lama['program']));
        $this->assertDatabaseCount('log_arsip', 0);
    }

    public function test_tanpa_sesi_ditolak_dan_diarahkan_ke_halaman_masuk(): void
    {
        $this->postJson(route('admin.arsip-data-lama'))->assertUnauthorized();

        $this->post(route('admin.arsip-data-lama'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('log_arsip', 0);
    }

    // ------------------------------------------------- AC 6: riwayat tetap benar

    #[DataProvider('riwayat')]
    public function test_riwayat_tetap_sama_setelah_arsip(string $rute, string $kolom, string $nama): void
    {
        $this->buatData('Lama', self::TANGGAL_LAMA);
        $akun = $this->buatAkun('Anggota Bidang', $this->ekonomi->id_bidang);

        $isiRiwayat = fn (): array => $this->actingAs($akun)
            ->getJson(route($rute, ['tahun' => 2024]))
            ->assertOk()
            ->json('data');

        $sebelum = $isiRiwayat();
        $this->assertSame([$nama], array_column($sebelum, $kolom));

        $this->jalankanArsip()->assertOk();

        $this->assertSame($sebelum, $isiRiwayat());
    }

    // ------------------------------------------------- AC 7: CSRF

    public function test_tanpa_token_csrf_ditolak_419(): void
    {
        $lama = $this->buatData('Lama', self::TANGGAL_LAMA);

        // CSRF dilewati otomatis saat env testing, aktifkan dengan env local.
        $this->app['env'] = 'local';

        $this->actingAs($this->admin)
            ->post(route('admin.arsip-data-lama'))
            ->assertStatus(419);

        $this->assertNull($this->arsipProgram($lama['program']));
        $this->assertDatabaseCount('log_arsip', 0);
    }

    // ------------------------------------------------- T-079: halaman dan ringkasan

    public function test_ringkasan_sama_dengan_hasil_arsip_dan_tidak_mengubah_data(): void
    {
        $lama = $this->buatData('Lama', self::TANGGAL_LAMA);
        $this->buatData('Baru', self::TANGGAL_BARU);

        $this->actingAs($this->admin)
            ->getJson(route('admin.arsip-data-lama.ringkasan'))
            ->assertOk()
            ->assertExactJson([
                'batas_tanggal'           => '2025-12-24',
                'jumlah_program_kerja'    => 1,
                'jumlah_laporan_kegiatan' => 1,
            ]);

        $this->assertNull($this->arsipProgram($lama['program']));
        $this->assertDatabaseCount('log_arsip', 0);

        $this->jalankanArsip()
            ->assertJsonPath('jumlah_program_kerja_diarsipkan', 1)
            ->assertJsonPath('jumlah_laporan_diarsipkan', 1);
    }

    public function test_batas_tanggal_mengikuti_tanggal_wib(): void
    {
        // 24 Desember 18.00 UTC = 25 Desember 01.00 WIB.
        $this->travelTo(Carbon::parse('2026-12-24 18:00:00'));

        $this->actingAs($this->admin)
            ->getJson(route('admin.arsip-data-lama.ringkasan'))
            ->assertOk()
            ->assertJsonPath('batas_tanggal', '2025-12-25');

        $this->jalankanArsip()->assertJsonPath('batas_tanggal', '2025-12-25');
    }

    public function test_admin_dapat_membuka_halaman_arsipkan_data(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.arsip-data-lama.index'))
            ->assertOk()
            ->assertSee('Arsip Data Lama');
    }

    #[DataProvider('peranTidakBerhak')]
    public function test_peran_selain_admin_tidak_dapat_membuka_halaman_dan_ringkasan(string $namaPeran): void
    {
        $akun = $this->buatAkun($namaPeran, $this->ekonomi->id_bidang);

        $this->actingAs($akun)->get(route('admin.arsip-data-lama.index'))->assertForbidden();
        $this->actingAs($akun)->getJson(route('admin.arsip-data-lama.ringkasan'))->assertForbidden();
    }

    // ------------------------------------------------- data provider

    public static function daftarBiasa(): array
    {
        return [
            'program kerja bidang saya'    => ['program-kerja.bidang-saya', 'Anggota Bidang', 'Ekonomi', 'nama_program', 'Program'],
            'program kerja bidang lain'    => ['program-kerja.bidang-lain', 'Anggota Bidang', 'Pendidikan', 'nama_program', 'Program'],
            'program kerja seluruh bidang' => ['admin.program-kerja.index', 'Admin', null, 'nama_program', 'Program'],
            'laporan bidang saya'          => ['api.laporan-kegiatan.index', 'Anggota Bidang', 'Ekonomi', 'judul_kegiatan', 'Laporan'],
            'laporan bidang lain'          => ['api.laporan-kegiatan.bidang-lain', 'Anggota Bidang', 'Pendidikan', 'judul_kegiatan', 'Laporan'],
            'laporan seluruh bidang'       => ['api.laporan-kegiatan.seluruh-bidang.index', 'Admin', null, 'judul_kegiatan', 'Laporan'],
        ];
    }

    public static function peranTidakBerhak(): array
    {
        return [
            'Penasihat'       => ['Penasihat'],
            'Bendahara'       => ['Bendahara'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang'  => ['Anggota Bidang'],
        ];
    }

    public static function riwayat(): array
    {
        return [
            'program kerja' => ['program-kerja.riwayat', 'nama_program', 'Program Lama'],
            'laporan'       => ['api.laporan-kegiatan.riwayat', 'judul_kegiatan', 'Laporan Lama'],
        ];
    }
}
