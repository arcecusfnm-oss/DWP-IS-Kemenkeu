<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-125 (B-055): Pengujian halaman Riwayat Laporan Kegiatan.
 * Fokus: akses tanpa sesi, akses pengguna login, dan kondisi tahun kosong.
 */
class HalamanRiwayatLaporanTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(string $peran): Pengguna
    {
        $username = 'uji125_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => null,
        ]);
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('laporan-kegiatan.riwayat'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_login_dapat_membuka_halaman_riwayat(): void
    {
        $pengguna = $this->buatPengguna('Admin');

        $this->actingAs($pengguna)
            ->get(route('laporan-kegiatan.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Laporan Kegiatan');
    }

    public function test_tahun_tanpa_laporan_menampilkan_data_tidak_ditemukan(): void
    {
        $pengguna = $this->buatPengguna('Admin');

        $this->actingAs($pengguna)
            ->get(route('laporan-kegiatan.riwayat', ['tahun' => 2030]))
            ->assertOk()
            ->assertSee('Data tidak ditemukan');
    }
}