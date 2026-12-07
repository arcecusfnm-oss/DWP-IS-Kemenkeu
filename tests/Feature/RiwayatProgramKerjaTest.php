<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-082 (B-043): Pengujian riwayat program kerja berdasarkan tahun jadwal.
 * Fokus: akses semua peran yang login, filter tahun, eksklusi data terhapus,
 * validasi parameter tahun, kondisi kosong, dan akses tanpa sesi.
 */
class RiwayatProgramKerjaTest extends TestCase
{
    use DatabaseTransactions;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji82_' . Str::lower(Str::random(8));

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

    private function buatProgram(
        int $idBidang,
        int $pembuat,
        string $nama,
        string $mulai,
        string $selesai,
        $dihapusPada = null
    ): void {
        DB::table('program_kerja')->insert([
            'id_bidang'        => $idBidang,
            'dibuat_oleh'      => $pembuat,
            'nama_program'     => $nama,
            'tujuan'           => 'Tujuan ' . $nama,
            'sasaran_peserta'  => 'Anggota DWP',
            'metode'           => 'Luring',
            'tempat'           => 'Jakarta',
            'tanggal_mulai'    => $mulai,
            'tanggal_selesai'  => $selesai,
            'anggaran'         => 1000000,
            'status'           => 'Disetujui',
            'dihapus_pada'     => $dihapusPada,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('program-kerja.riwayat'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_login_dapat_melihat_riwayat_dan_filter_tahun(): void
    {
        $idBidang = $this->buatBidang('Ekonomi');
        $pengguna = $this->buatPengguna('Anggota Bidang', $idBidang);

        $this->buatProgram($idBidang, $pengguna->id_pengguna, 'Proker Tahun 2024', '2024-02-01', '2024-03-01');
        $this->buatProgram($idBidang, $pengguna->id_pengguna, 'Proker Tahun 2025', '2025-05-10', '2025-06-10');
        $this->buatProgram($idBidang, $pengguna->id_pengguna, 'Proker Dihapus 2024', '2024-04-01', '2024-04-15', now());

        $response = $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2024]));

        $response->assertOk()
            ->assertSee('Proker Tahun 2024')
            ->assertDontSee('Proker Tahun 2025')
            ->assertDontSee('Proker Dihapus 2024');
    }

    public function test_program_lintas_tahun_muncul_di_tahun_selesai(): void
    {
        $idBidang = $this->buatBidang('Pendidikan');
        $pengguna = $this->buatPengguna('Anggota Bidang', $idBidang);

        $this->buatProgram($idBidang, $pengguna->id_pengguna, 'Proker Lintas Tahun', '2024-12-15', '2025-01-20');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Proker Lintas Tahun');
    }

    public function test_riwayat_memuat_program_bidang_lain_dalam_mode_baca(): void
    {
        $bidangSaya = $this->buatBidang('Pendidikan');
        $bidangLain = $this->buatBidang('Kesehatan');
        $pengguna   = $this->buatPengguna('Anggota Bidang', $bidangSaya);

        $this->buatProgram($bidangSaya, $pengguna->id_pengguna, 'Proker Bidang Saya 2025', '2025-03-03', '2025-11-28');
        $this->buatProgram($bidangLain, $pengguna->id_pengguna, 'Proker Bidang Lain 2025', '2025-03-10', '2025-03-14');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Proker Bidang Saya 2025')
            ->assertSee('Proker Bidang Lain 2025');
    }

    /**
     * @dataProvider perananTanpaBidang
     */
    public function test_peran_tanpa_bidang_melihat_program_semua_bidang(string $peran): void
    {
        $bidangA  = $this->buatBidang('Pendidikan');
        $bidangB  = $this->buatBidang('Kesehatan');
        $pengguna = $this->buatPengguna($peran);

        $this->buatProgram($bidangA, $pengguna->id_pengguna, 'Proker Bidang A 2025', '2025-03-03', '2025-11-28');
        $this->buatProgram($bidangB, $pengguna->id_pengguna, 'Proker Bidang B 2025', '2025-04-01', '2025-04-05');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Proker Bidang A 2025')
            ->assertSee('Proker Bidang B 2025')
            ->assertDontSee('Data tidak ditemukan');
    }

    /**
     * @dataProvider perananTanpaBidang
     */
    public function test_peran_tanpa_bidang_tidak_melihat_program_terhapus(string $peran): void
    {
        $idBidang = $this->buatBidang('Pendidikan');
        $pengguna = $this->buatPengguna($peran);

        $this->buatProgram($idBidang, $pengguna->id_pengguna, 'Proker Dihapus 2025', '2025-03-03', '2025-11-28', now());

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertDontSee('Proker Dihapus 2025');
    }

    public static function perananTanpaBidang(): array
    {
        return [
            'admin'     => ['Admin'],
            'penasihat' => ['Penasihat'],
            'bendahara' => ['Bendahara'],
        ];
    }

    public function test_parameter_tahun_tidak_valid_ditolak_validasi(): void
    {
        $pengguna = $this->buatPengguna('Admin');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 'abcd']))
            ->assertSessionHasErrors('tahun');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 1999]))
            ->assertSessionHasErrors('tahun');
    }

    public function test_tahun_tanpa_data_tetap_tampil_tanpa_error(): void
    {
        $pengguna = $this->buatPengguna('Admin');

        $this->actingAs($pengguna)
            ->get(route('program-kerja.riwayat', ['tahun' => 2099]))
            ->assertOk();
    }
}
