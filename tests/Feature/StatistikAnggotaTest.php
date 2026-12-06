<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatistikAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $namaPeran, string $username): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function buatAnggota(
        string $nama,
        ?int $idBidang,
        int $dibuatOleh,
        string $status = 'aktif',
        bool $dihapus = false
    ): void {
        DB::table('anggota')->insert([
            'nama_lengkap' => $nama,
            'nomor_telepon' => '081234567890',
            'id_bidang' => $idBidang,
            'status' => $status,
            'dibuat_oleh' => $dibuatOleh,
            'dihapus_pada' => $dihapus ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_admin_dapat_mengakses_statistik_anggota(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.statistik');

        $this->actingAs($admin)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertOk()
            ->assertJsonStructure(['statistik']);
    }

    public function test_penasihat_dapat_mengakses_statistik_anggota(): void
    {
        $penasihat = $this->buatPengguna('Penasihat', 'penasihat.statistik');

        $this->actingAs($penasihat)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertOk()
            ->assertJsonStructure(['statistik']);
    }

    public function test_role_selain_admin_dan_penasihat_ditolak(): void
    {
        foreach (['Pimpinan Bidang', 'Anggota Bidang'] as $i => $namaPeran) {
            $akun = $this->buatPengguna($namaPeran, 'role.statistik.' . $i);

            $this->actingAs($akun)
                ->getJson(route('api.statistik.anggota-per-bidang'))
                ->assertForbidden();
        }
    }

    public function test_tamu_tidak_dapat_mengakses_statistik(): void
    {
        $this->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertUnauthorized();
    }

    public function test_statistik_hanya_menghitung_anggota_aktif_yang_belum_dihapus(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.hitung');
        $ekonomi = Bidang::firstOrCreate(['nama_bidang' => 'Ekonomi']);
        $pendidikan = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan']);
        $kosong = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Kosong']);

        $this->buatAnggota('Ani', $ekonomi->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Budi', $ekonomi->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Anggota Nonaktif', $ekonomi->id_bidang, $admin->id_pengguna, 'nonaktif');
        $this->buatAnggota('Anggota Terhapus', $ekonomi->id_bidang, $admin->id_pengguna, 'aktif', true);
        $this->buatAnggota('Citra', $pendidikan->id_bidang, $admin->id_pengguna);

        $respons = $this->actingAs($admin)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertOk();

        $data = collect($respons->json('statistik'))
            ->keyBy('nama_bidang');

        $this->assertSame(2, (int) $data['Ekonomi']['jumlah_anggota']);
        $this->assertSame(1, (int) $data['Pendidikan']['jumlah_anggota']);
        $this->assertSame(0, (int) $data['Bidang Kosong']['jumlah_anggota']);
        $this->assertCount(3, $data);
    }

        // ===== T-020: tambahan helper =====

    private function idAnggota(string $nama): int
    {
        return (int) DB::table('anggota')->where('nama_lengkap', $nama)->value('id_anggota');
    }

    private function jumlahDariStatistik(int $idBidang): int
    {
        $baris = collect(
            $this->getJson(route('api.statistik.anggota-per-bidang'))
                ->assertOk()
                ->json('statistik')
        )->firstWhere('id_bidang', $idBidang);

        $this->assertNotNull($baris, 'Bidang tidak ada di respons statistik.');

        return (int) $baris['jumlah_anggota'];
    }

    // ===== T-020: konsistensi, pindah, hapus, Bendahara, isi respons =====

    public function test_bendahara_ditolak(): void
    {
        $bendahara = $this->buatPengguna('Bendahara', 'bendahara.statistik');

        $this->actingAs($bendahara)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertForbidden();
    }

    public function test_jumlah_sama_dengan_jumlah_baris_daftar_anggota_bidang(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.konsisten');
        $a = Bidang::create(['nama_bidang' => 'Bidang Alfa']);
        $b = Bidang::create(['nama_bidang' => 'Bidang Beta']);

        foreach (range(1, 4) as $i) {
            $this->buatAnggota("Alfa $i", $a->id_bidang, $admin->id_pengguna);
        }
        foreach (range(1, 2) as $i) {
            $this->buatAnggota("Beta $i", $b->id_bidang, $admin->id_pengguna);
        }

        $this->actingAs($admin);

        $totalDaftarA = $this->getJson(route('admin.anggota.index', ['bidang' => $a->id_bidang]))
            ->assertOk()->json('anggota.total');
        $totalDaftarB = $this->getJson(route('admin.anggota.index', ['bidang' => $b->id_bidang]))
            ->assertOk()->json('anggota.total');

        $this->assertSame($totalDaftarA, $this->jumlahDariStatistik($a->id_bidang));
        $this->assertSame($totalDaftarB, $this->jumlahDariStatistik($b->id_bidang));
    }

    public function test_anggota_dipindah_berkurang_di_bidang_lama_dan_bertambah_di_bidang_baru(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.pindah');
        $lama = Bidang::create(['nama_bidang' => 'Bidang Lama']);
        $baru = Bidang::create(['nama_bidang' => 'Bidang Baru']);

        $this->buatAnggota('Yang Dipindah', $lama->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Tetap 1', $lama->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Tetap 2', $lama->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Sudah di Baru', $baru->id_bidang, $admin->id_pengguna);

        $this->actingAs($admin);

        $this->assertSame(3, $this->jumlahDariStatistik($lama->id_bidang));
        $this->assertSame(1, $this->jumlahDariStatistik($baru->id_bidang));

        $this->put(route('admin.anggota.pindah-bidang', $this->idAnggota('Yang Dipindah')), [
            'id_bidang' => $baru->id_bidang,
        ])->assertRedirect(route('admin.anggota.index'));

        $this->assertSame(2, $this->jumlahDariStatistik($lama->id_bidang));
        $this->assertSame(2, $this->jumlahDariStatistik($baru->id_bidang));
    }

    public function test_anggota_dihapus_lewat_endpoint_tidak_lagi_dihitung(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.hapus');
        $bidang = Bidang::create(['nama_bidang' => 'Bidang Hapus']);

        $this->buatAnggota('Akan Dihapus', $bidang->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Tetap A', $bidang->id_bidang, $admin->id_pengguna);
        $this->buatAnggota('Tetap B', $bidang->id_bidang, $admin->id_pengguna);

        $this->actingAs($admin);

        $this->assertSame(3, $this->jumlahDariStatistik($bidang->id_bidang));

        $this->delete(route('admin.anggota.destroy', $this->idAnggota('Akan Dihapus')), [
            'konfirmasi_hapus' => '1',
        ])->assertRedirect(route('admin.anggota.index'));

        $this->assertSame(2, $this->jumlahDariStatistik($bidang->id_bidang));
    }

    public function test_respons_hanya_berisi_nama_bidang_dan_angka_tanpa_data_pribadi(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin.isi');
        $penasihat = $this->buatPengguna('Penasihat', 'penasihat.isi');
        $bidang = Bidang::create(['nama_bidang' => 'Bidang Privasi']);

        $this->buatAnggota('Ny. Nama Rahasia', $bidang->id_bidang, $admin->id_pengguna);

        $respons = $this->actingAs($penasihat)
            ->getJson(route('api.statistik.anggota-per-bidang'))
            ->assertOk();

        $mentah = $respons->getContent();
        $this->assertStringNotContainsString('Nama Rahasia', $mentah);
        $this->assertStringNotContainsString('081234567890', $mentah);

        foreach ($respons->json('statistik') as $baris) {
            $this->assertEqualsCanonicalizing(
                ['id_bidang', 'nama_bidang', 'jumlah_anggota'],
                array_keys($baris)
            );
        }
    }
}
