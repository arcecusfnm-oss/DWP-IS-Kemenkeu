<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-140 (B-098, US-190): ubah data vendor. */
class UbahVendorTest extends TestCase
{
    use RefreshDatabase;

    private const BARU = ['nama_vendor' => 'Toko Baru', 'kontak' => '081200000002'];

    private function buatPengguna(string $peran): Pengguna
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
            'nama_pengguna' => 'uji_vendor_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    private function buatVendor(string $nama = 'Toko Lama'): int
    {
        return DB::table('vendor')->insertGetId([
            'nama_vendor' => $nama,
            'kontak' => '081200000001',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_vendor');
    }

    private function ubah(int $id, array $isian = self::BARU)
    {
        return $this->putJson(route('api.vendor.update', $id), $isian);
    }

    private function assertVendorTetap(int $id): void
    {
        $this->assertDatabaseHas('vendor', [
            'id_vendor' => $id,
            'nama_vendor' => 'Toko Lama',
            'kontak' => '081200000001',
        ]);
    }

    public function test_bendahara_dapat_mengubah_nama_dan_kontak(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->ubah($id)
            ->assertOk()
            ->assertJsonPath('data.id_vendor', $id)
            ->assertJsonPath('data.nama_vendor', 'Toko Baru');

        $this->assertDatabaseHas('vendor', ['id_vendor' => $id] + self::BARU);
        $this->assertDatabaseCount('vendor', 1);
    }

    public function test_kontak_dapat_diubah_tanpa_mengganti_nama(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->ubah($id, ['nama_vendor' => 'Toko Lama', 'kontak' => '081299999999'])->assertOk();

        $this->assertDatabaseHas('vendor', ['id_vendor' => $id, 'kontak' => '081299999999']);
    }

    public function test_nama_kosong_atau_spasi_ditolak_dengan_pesan_jelas(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));

        foreach (['', '   '] as $nama) {
            $this->ubah($id, ['nama_vendor' => $nama, 'kontak' => '081200000002'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.nama_vendor.0', 'Nama vendor wajib diisi.');
        }

        $this->assertVendorTetap($id);
    }

    public function test_nama_milik_vendor_lain_ditolak(): void
    {
        $id = $this->buatVendor();
        $this->buatVendor('Toko Baru');
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->ubah($id)
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_vendor.0', 'Nama vendor sudah ada.');

        $this->assertVendorTetap($id);
    }

    public function test_id_vendor_tidak_ada_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->ubah(999999)
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Vendor tidak ditemukan.');

        $this->assertDatabaseCount('vendor', 0);
    }

    public static function peranBukanBendahara(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranBukanBendahara')]
    public function test_selain_bendahara_ditolak(string $peran): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna($peran));

        $this->ubah($id)->assertForbidden();

        $this->assertVendorTetap($id);
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $id = $this->buatVendor();

        $this->ubah($id)->assertUnauthorized();
        $this->get(route('keuangan.vendor.index'))->assertRedirect(route('login'));

        $this->assertVendorTetap($id);
    }

    public function test_nama_baru_tampil_di_pilihan_formulir_pengeluaran(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));
        $this->ubah($id)->assertOk();

        $this->get(route('keuangan.pengeluaran.create'))
            ->assertOk()
            ->assertSee('Toko Baru')
            ->assertDontSee('Toko Lama');
    }

    public function test_log_perubahan_hanya_memuat_nama_kolom_bukan_isinya(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));
        Log::spy();

        $this->ubah($id)->assertOk();

        Log::shouldHaveReceived('info')->withArgs(function (string $pesan, array $konteks) {
            return ($konteks['aksi'] ?? null) === 'ubah_vendor'
                && ($konteks['kolom_berubah'] ?? null) === ['nama_vendor', 'kontak']
                && ! str_contains(json_encode($konteks), 'Toko Baru')
                && ! str_contains(json_encode($konteks), self::BARU['kontak']);
        })->once();
    }

    public function test_ubah_tanpa_token_csrf_ditolak(): void
    {
        $id = $this->buatVendor();
        $this->actingAs($this->buatPengguna('Bendahara'));

        // CSRF dilewati di env "testing", jadi dipindah ke "local" agar middleware aktif.
        $this->app->detectEnvironment(fn () => 'local');

        $this->ubah($id)->assertStatus(419);

        $this->assertVendorTetap($id);
    }
}
