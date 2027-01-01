<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RingkasanBidangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatAkun(string $peran, ?Bidang $bidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('password123'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::firstOrCreate(['nama_peran' => $peran])->id_peran,
            'id_bidang' => $bidang?->id_bidang,
        ]);
    }

    private function buatProgram(
        Bidang $bidang,
        int $pembuat,
        string $nama,
        string $mulai,
        string $selesai,
        int $anggaran,
        ?string $dihapus = null,
        ?string $diarsipkan = null
    ): int {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang->id_bidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Tatap muka',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'tempat' => 'Aula Uji',
            'anggaran' => $anggaran,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pembuat,
            'dihapus_pada' => $dihapus,
            'diarsipkan_pada' => $diarsipkan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatKegiatan(int $idProgram, int $pembuat, string $nama, ?string $dihapus = null): void
    {
        DB::table('kegiatan')->insert([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => $nama,
            'tanggal_mulai' => '2026-06-20',
            'tanggal_selesai' => '2026-06-21',
            'deskripsi' => 'Deskripsi uji',
            'dibuat_oleh' => $pembuat,
            'dihapus_pada' => $dihapus,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_tanpa_login_ditolak(): void
    {
        $this->getJson('/api/dasbor-bidang/ringkasan')
            ->assertUnauthorized();
    }

    public function test_pimpinan_dan_anggota_bidang_bisa_mengakses_ringkasan(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);

        foreach (['Pimpinan Bidang', 'Anggota Bidang'] as $index => $peran) {
            $akun = $this->buatAkun($peran, $bidang, 'akun.bidang.' . $index);

            $this->actingAs($akun)
                ->getJson('/api/dasbor-bidang/ringkasan?tahun=2026')
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.bidang.nama_bidang', 'Bidang Uji');
        }
    }

    public function test_ringkasan_hanya_menghitung_data_bidang_pengguna(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);
        $bidangLain = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Lain']);

        $akun = $this->buatAkun('Pimpinan Bidang', $bidang, 'pimpinan.uji');
        $akunLain = $this->buatAkun('Anggota Bidang', $bidangLain, 'anggota.lain');

        $programBerjalan = $this->buatProgram(
            $bidang, $akun->id_pengguna, 'Program Berjalan',
            '2026-06-01', '2026-06-30', 1000000
        );
        $this->buatProgram(
            $bidang, $akun->id_pengguna, 'Program Selesai',
            '2026-02-01', '2026-02-28', 2000000
        );

        $this->buatKegiatan($programBerjalan, $akun->id_pengguna, 'Kegiatan Aktif');
        $this->buatKegiatan($programBerjalan, $akun->id_pengguna, 'Kegiatan Terhapus', now()->toDateTimeString());

        $this->buatProgram(
            $bidang, $akun->id_pengguna, 'Program Diarsipkan',
            '2026-06-01', '2026-06-30', 9000000, null, now()->toDateTimeString()
        );

        $programLain = $this->buatProgram(
            $bidangLain, $akunLain->id_pengguna, 'Program Bidang Lain',
            '2026-06-01', '2026-06-30', 8000000
        );
        $this->buatKegiatan($programLain, $akunLain->id_pengguna, 'Kegiatan Bidang Lain');

        $this->actingAs($akun)
            ->getJson('/api/dasbor-bidang/ringkasan?tahun=2026')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total_program', 2)
            ->assertJsonPath('data.ringkasan.program_berjalan', 1)
            ->assertJsonPath('data.ringkasan.persentase_program_berjalan', 50)
            ->assertJsonPath('data.ringkasan.total_kegiatan', 1)
            ->assertJsonPath('data.ringkasan.total_anggaran', 3000000);
    }

    public function test_peran_di_luar_bidang_ditolak(): void
    {
        $akun = $this->buatAkun('Bendahara', null, 'bendahara.uji');

        $this->actingAs($akun)
            ->getJson('/api/dasbor-bidang/ringkasan')
            ->assertForbidden();
    }

    public function test_tahun_tidak_valid_ditolak(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);
        $akun = $this->buatAkun('Pimpinan Bidang', $bidang, 'pimpinan.tahun');

        $this->actingAs($akun)
            ->getJson('/api/dasbor-bidang/ringkasan?tahun=abc')
            ->assertUnprocessable();
    }

    public function test_ringkasan_kosong_mengembalikan_nilai_nol(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Kosong']);
        $akun = $this->buatAkun('Pimpinan Bidang', $bidang, 'pimpinan.kosong');

        $this->actingAs($akun)
            ->getJson('/api/dasbor-bidang/ringkasan?tahun=2026')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total_program', 0)
            ->assertJsonPath('data.ringkasan.program_berjalan', 0)
            ->assertJsonPath('data.ringkasan.persentase_program_berjalan', 0)
            ->assertJsonPath('data.ringkasan.total_kegiatan', 0)
            ->assertJsonPath('data.ringkasan.total_anggaran', 0);
    }
}
