<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-035: Pengujian fitur Riwayat Perpindahan Bidang.
 */
class RiwayatPerpindahanBidangTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatBidang(string $prefix = 'Bidang'): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $prefix . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji037_' . Str::lower(Str::random(8));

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

    private function buatAnggota(int $idBidang, int $dibuatOleh): int
    {
        return DB::table('anggota')->insertGetId([
            'id_pengguna'  => null,
            'id_bidang'    => $idBidang,
            'nama_lengkap' => 'Anggota Uji ' . Str::random(6),
            'dibuat_oleh'  => $dibuatOleh,
            'created_at'   => now(),
            'updated_at'   => now(),
        ], 'id_anggota');
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('admin.anggota.riwayat'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_ditolak_403(): void
    {
        $idBidang = $this->buatBidang();
        $anggotaBiasa = $this->buatPengguna('Anggota Bidang', $idBidang);

        $this->actingAs($anggotaBiasa)
            ->get(route('admin.anggota.riwayat'))
            ->assertForbidden();
    }

    public function test_admin_dapat_melihat_riwayat_perpindahan_bidang(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidangLama = $this->buatBidang('Ekonomi');
        $bidangBaru = $this->buatBidang('Pendidikan');
        $idAnggota = $this->buatAnggota($bidangBaru, $admin->id_pengguna);

        $namaAnggota = DB::table('anggota')->where('id_anggota', $idAnggota)->value('nama_lengkap');
        $namaBidangLama = DB::table('bidang')->where('id_bidang', $bidangLama)->value('nama_bidang');
        $namaBidangBaru = DB::table('bidang')->where('id_bidang', $bidangBaru)->value('nama_bidang');

        DB::table('riwayat_perpindahan_bidang')->insert([
            'id_anggota'     => $idAnggota,
            'id_bidang_lama' => $bidangLama,
            'id_bidang_baru' => $bidangBaru,
            'tanggal_pindah' => now()->toDateString(),
            'dilakukan_oleh' => $admin->id_pengguna,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.anggota.riwayat'))
            ->assertOk()
            ->assertSee($namaAnggota)
            ->assertSee($namaBidangLama)
            ->assertSee($namaBidangBaru);

        $this->actingAs($admin)
            ->getJson(route('admin.anggota.riwayat'))
            ->assertOk()
            ->assertJsonFragment([
                'nama_anggota' => $namaAnggota,
                'bidang_lama'  => $namaBidangLama,
                'bidang_baru'  => $namaBidangBaru,
                'nama_pelaku'  => $admin->nama_pengguna,
            ]);
    }

    public function test_riwayat_diurutkan_berdasarkan_tanggal_pindah_terbaru(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidangA = $this->buatBidang('Bidang A');
        $bidangB = $this->buatBidang('Bidang B');
        $bidangC = $this->buatBidang('Bidang C');
        $idAnggota = $this->buatAnggota($bidangC, $admin->id_pengguna);

        $idLama = DB::table('riwayat_perpindahan_bidang')->insertGetId([
            'id_anggota'     => $idAnggota,
            'id_bidang_lama' => $bidangA,
            'id_bidang_baru' => $bidangB,
            'tanggal_pindah' => '2026-01-10',
            'dilakukan_oleh' => $admin->id_pengguna,
        ]);

        $idBaru = DB::table('riwayat_perpindahan_bidang')->insertGetId([
            'id_anggota'     => $idAnggota,
            'id_bidang_lama' => $bidangB,
            'id_bidang_baru' => $bidangC,
            'tanggal_pindah' => '2026-02-15',
            'dilakukan_oleh' => $admin->id_pengguna,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('admin.anggota.riwayat'))
            ->assertOk();

        $data = $response->json('riwayat.data');
        $daftarId = array_column($data, 'id_riwayat_perpindahan');

        $posisiBaru = array_search($idBaru, $daftarId, true);
        $posisiLama = array_search($idLama, $daftarId, true);

        $this->assertNotFalse($posisiBaru);
        $this->assertNotFalse($posisiLama);
        $this->assertLessThan($posisiLama, $posisiBaru);
    }

    public function test_perpindahan_bidang_otomatis_mencatat_riwayat(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidangLama = $this->buatBidang('Bidang Lama');
        $bidangBaru = $this->buatBidang('Bidang Baru');
        $idAnggota = $this->buatAnggota($bidangLama, $admin->id_pengguna);

        $this->actingAs($admin)
            ->put(route('admin.anggota.pindah-bidang', $idAnggota), [
                'id_bidang' => $bidangBaru,
            ])
            ->assertRedirect(route('admin.anggota.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('anggota', [
            'id_anggota' => $idAnggota,
            'id_bidang'  => $bidangBaru,
        ]);

        $this->assertDatabaseHas('riwayat_perpindahan_bidang', [
            'id_anggota'     => $idAnggota,
            'id_bidang_lama' => $bidangLama,
            'id_bidang_baru' => $bidangBaru,
            'dilakukan_oleh' => $admin->id_pengguna,
        ]);

        $this->assertSame(
            1,
            DB::table('riwayat_perpindahan_bidang')
                ->where('id_anggota', $idAnggota)
                ->count()
        );
    }

}
