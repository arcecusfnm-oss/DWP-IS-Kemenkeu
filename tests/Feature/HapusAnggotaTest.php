<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-025 (B-027): Pengujian fitur Hapus Anggota oleh Admin.
 */
class HapusAnggotaTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatBidang(): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji025_' . Str::lower(Str::random(8));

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

    private function buatAnggota(?int $idPengguna = null, ?int $idBidang = null): int
    {
        return DB::table('anggota')->insertGetId([
            'id_pengguna'  => $idPengguna,
            'id_bidang'    => $idBidang ?? $this->buatBidang(),
            'nama_lengkap' => 'Anggota Uji ' . Str::random(6),
            'dibuat_oleh'  => $idPengguna ?? $this->buatPengguna('Admin')->id_pengguna,
            'created_at'   => now(),
            'updated_at'   => now(),
        ], 'id_anggota');
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $idAnggota = $this->buatAnggota();

        $this->delete(route('admin.anggota.destroy', $idAnggota))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_ditolak_403(): void
    {
        $idBidang = $this->buatBidang();
        $anggotaBiasa = $this->buatPengguna('Anggota Bidang', $idBidang);
        $idAnggota = $this->buatAnggota(null, $idBidang);

        $this->actingAs($anggotaBiasa)
            ->delete(route('admin.anggota.destroy', $idAnggota))
            ->assertForbidden();
    }

    public function test_admin_tidak_dapat_menghapus_tanpa_konfirmasi_server(): void
    {
        $admin = $this->buatPengguna('Admin');
        $idAnggota = $this->buatAnggota();

        $this->actingAs($admin)
            ->from(route('admin.anggota.index'))
            ->delete(route('admin.anggota.destroy', $idAnggota))
            ->assertRedirect(route('admin.anggota.index'))
            ->assertSessionHasErrors('konfirmasi_hapus');

        $this->assertNull(
            DB::table('anggota')
                ->where('id_anggota', $idAnggota)
                ->value('dihapus_pada')
        );
    }

    public function test_admin_dapat_menghapus_lunak_anggota_tanpa_menghapus_akun(): void
    {
        $admin = $this->buatPengguna('Admin');
        $idBidang = $this->buatBidang();
        $akunAnggota = $this->buatPengguna('Anggota Bidang', $idBidang);
        $idAnggota = $this->buatAnggota($akunAnggota->id_pengguna, $idBidang);

        $this->actingAs($admin)
            ->delete(route('admin.anggota.destroy', $idAnggota), [
                'konfirmasi_hapus' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'))
            ->assertSessionHas('sukses', 'Data anggota berhasil dihapus.');

        $this->assertNotNull(
            DB::table('anggota')->where('id_anggota', $idAnggota)->value('dihapus_pada')
        );

        // Akun pengguna tetap aktif dan tidak ikut terhapus
        $this->assertNull(
            DB::table('pengguna')->where('id_pengguna', $akunAnggota->id_pengguna)->value('dihapus_pada')
        );
    }

    public function test_hapus_anggota_tidak_ditemukan_atau_sudah_terhapus_mengembalikan_galat(): void
    {
        $admin = $this->buatPengguna('Admin');
        $idAnggota = $this->buatAnggota();

        // Hapus pertama
        $this->actingAs($admin)
            ->delete(route('admin.anggota.destroy', $idAnggota), [
                'konfirmasi_hapus' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        // Hapus kedua pada ID yang sama
        $this->actingAs($admin)
            ->from(route('admin.anggota.index'))
            ->delete(route('admin.anggota.destroy', $idAnggota), [
                'konfirmasi_hapus' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'))
            ->assertSessionHas('galat', 'Data anggota tidak ditemukan.');
    }

    public function test_anggota_yang_sudah_dihapus_tidak_muncul_di_daftar_anggota(): void
    {
        $admin = $this->buatPengguna('Admin');
        $idBidang = $this->buatBidang();
        $namaUnik = 'Anggota Hapus ' . Str::random(8);

        $idAnggota = DB::table('anggota')->insertGetId([
            'id_pengguna'  => null,
            'id_bidang'    => $idBidang,
            'nama_lengkap' => $namaUnik,
            'dibuat_oleh'  => $admin->id_pengguna,
            'created_at'   => now(),
            'updated_at'   => now(),
        ], 'id_anggota');

        $this->actingAs($admin)
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertSee($namaUnik);

        $this->actingAs($admin)
            ->delete(route('admin.anggota.destroy', $idAnggota), [
                'konfirmasi_hapus' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $this->actingAs($admin)
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertDontSee($namaUnik);
    }

    public function test_riwayat_perpindahan_bidang_tetap_ada_setelah_anggota_dihapus(): void
    {
        $admin = $this->buatPengguna('Admin');
        $idBidangLama = $this->buatBidang();
        $idBidangBaru = $this->buatBidang();
        $idAnggota = $this->buatAnggota(null, $idBidangBaru);

        $idRiwayat = DB::table('riwayat_perpindahan_bidang')->insertGetId([
            'id_anggota'     => $idAnggota,
            'id_bidang_lama' => $idBidangLama,
            'id_bidang_baru' => $idBidangBaru,
            'tanggal_pindah' => now(),
            'dilakukan_oleh' => $admin->id_pengguna,
            'created_at'     => now(),
            'updated_at'     => now(),
        ], 'id_riwayat_perpindahan');

        $this->actingAs($admin)
            ->delete(route('admin.anggota.destroy', $idAnggota), [
                'konfirmasi_hapus' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertDatabaseHas('riwayat_perpindahan_bidang', [
            'id_riwayat_perpindahan' => $idRiwayat,
            'id_anggota'             => $idAnggota,
            'id_bidang_lama'         => $idBidangLama,
            'id_bidang_baru'         => $idBidangBaru,
        ]);
    }
}