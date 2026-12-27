<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-163 (B-075): skenario yang belum ditutup KegiatanBelumLaporanTerkirimTest. */
class KegiatanBelumDilaporkanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->buatPengguna('Admin');
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        static $urut = 0;
        $urut++;

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji ' . $urut,
            'nama_pengguna' => 'uji_belum_lapor_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    /** @return array{0:int,1:int} id kegiatan dan id bidang */
    private function buatKegiatan(string $namaBidang = 'Bidang A', int $selesaiHariLalu = 3): array
    {
        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => $namaBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji',
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Langsung',
            'tanggal_mulai' => now()->subYear()->toDateString(),
            'tanggal_selesai' => now()->addYear()->toDateString(),
            'tempat' => 'Aula',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $this->admin->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $selesai = now('Asia/Jakarta')->subDays($selesaiHariLalu)->toDateString();

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan ' . $namaBidang,
            'tanggal_mulai' => $selesai,
            'tanggal_selesai' => $selesai,
            'deskripsi' => 'Deskripsi uji',
            'dibuat_oleh' => $this->admin->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        return [$idKegiatan, $idBidang];
    }

    private function buatLaporan(int $idKegiatan, int $idBidang, string $status): int
    {
        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang' => $idBidang,
            'judul_kegiatan' => 'Laporan Uji',
            'tanggal_kegiatan' => now()->subDays(3)->toDateString(),
            'penjelasan_singkat' => 'Penjelasan uji.',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    private function idYangMuncul(): array
    {
        $respons = $this->actingAs($this->admin)
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertOk();

        return array_column($respons->json('data'), 'id_kegiatan');
    }

    public function test_laporan_dikembalikan_tetap_dihitung_belum_dilaporkan(): void
    {
        [$kegiatan, $bidang] = $this->buatKegiatan();
        $this->buatLaporan($kegiatan, $bidang, 'Dikembalikan');

        $this->assertSame([$kegiatan], $this->idYangMuncul());
    }

    public function test_kegiatan_hilang_dari_daftar_setelah_laporan_dikirim(): void
    {
        [$kegiatan, $bidang] = $this->buatKegiatan();
        $laporan = $this->buatLaporan($kegiatan, $bidang, 'Draf');
        $this->assertSame([$kegiatan], $this->idYangMuncul());

        DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $laporan)
            ->update(['status' => 'Terkirim']);

        $this->assertSame([], $this->idYangMuncul());
    }

    public function test_kegiatan_yang_selesai_hari_ini_belum_muncul(): void
    {
        $this->buatKegiatan('Bidang A', 0);

        $this->assertSame([], $this->idYangMuncul());
    }

    public function test_setiap_baris_memuat_nama_tanggal_dan_bidang_terurut_tanggal(): void
    {
        $this->buatKegiatan('Bidang Baru', 2);
        $this->buatKegiatan('Bidang Lama', 10);

        $this->actingAs($this->admin)
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.nama_bidang', 'Bidang Lama')
            ->assertJsonPath('data.0.nama_kegiatan', 'Kegiatan Bidang Lama')
            ->assertJsonPath('data.1.nama_bidang', 'Bidang Baru')
            ->assertJsonStructure(['data' => [['tanggal_mulai', 'tanggal_selesai']]]);
    }

    public function test_data_kosong_mengembalikan_daftar_kosong(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);
    }

    public static function peranTanpaHak(): array
    {
        return [
            'Bendahara' => ['Bendahara'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranTanpaHak')]
    public function test_peran_selain_admin_ditolak(string $peran): void
    {
        $this->actingAs($this->buatPengguna($peran))
            ->getJson(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'))
            ->assertForbidden();
    }

    public function test_halaman_admin_kegiatan_belum_dilaporkan_tampil_dengan_kolom_dan_empty_state(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.kegiatan-belum-dilaporkan.index'))
            ->assertOk()
            ->assertSee('Kegiatan Belum Dilaporkan')
            ->assertSee('NAMA KEGIATAN')
            ->assertSee('TANGGAL MULAI')
            ->assertSee('TANGGAL SELESAI')
            ->assertSee('BIDANG')
            ->assertSee('STATUS LAPORAN')
            ->assertSee('Data tidak ditemukan');
    }

    public function test_halaman_kegiatan_belum_dilaporkan_hanya_dapat_diakses_admin(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'))
            ->get(route('admin.kegiatan-belum-dilaporkan.index'))
            ->assertForbidden();
    }

    public function test_laporan_diperiksa_tidak_muncul(): void
    {

        [$kegiatan, $bidang] = $this->buatKegiatan();
        $this->buatLaporan($kegiatan, $bidang, 'Diperiksa');

        $this->assertSame([], $this->idYangMuncul());
    }

    public function test_laporan_diperiksa_yang_diarsipkan_tidak_membuat_kegiatan_muncul(): void
    {
        [$kegiatan, $bidang] = $this->buatKegiatan();
        $laporan = $this->buatLaporan($kegiatan, $bidang, 'Diperiksa');

        DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $laporan)
            ->update(['diarsipkan_pada' => now()]);

        $this->assertSame([], $this->idYangMuncul());
    }

}
