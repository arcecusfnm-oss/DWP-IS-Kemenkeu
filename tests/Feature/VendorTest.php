<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VendorTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $peran)
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');
        }

        static $urut = 0;
        $urut++;

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji Vendor ' . $urut,
            'nama_pengguna' => 'uji_vendor_b097_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    private function tambah(array $isian = [
        'nama_vendor' => 'Toko Uji',
        'kontak' => '081234567890',
    ])
    {
        return $this->postJson(route('api.vendor.store'), $isian);
    }

    private function buatVendor(
        string $nama,
        string $kontak = '081234567890'
    ): int {
        return DB::table('vendor')->insertGetId([
            'nama_vendor' => $nama,
            'kontak' => $kontak,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_vendor');
    }

    public function test_bendahara_dapat_menambahkan_vendor(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->tambah()
            ->assertCreated()
            ->assertJsonPath('data.nama_vendor', 'Toko Uji')
            ->assertJsonPath('data.kontak', '081234567890');

        $this->assertDatabaseHas('vendor', [
            'nama_vendor' => 'Toko Uji',
            'kontak' => '081234567890',
        ]);

        $this->assertDatabaseCount('vendor', 1);
    }

    public function test_nama_vendor_wajib_diisi(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        foreach (['', '   '] as $nama) {
            $this->tambah([
                'nama_vendor' => $nama,
                'kontak' => '081234567890',
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.nama_vendor.0',
                    'Nama vendor wajib diisi.'
                );
        }

        $this->assertDatabaseCount('vendor', 0);
    }

    public function test_kontak_vendor_wajib_diisi(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        foreach (['', '   '] as $kontak) {
            $this->tambah([
                'nama_vendor' => 'Toko Uji',
                'kontak' => $kontak,
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.kontak.0',
                    'Kontak wajib diisi.'
                );
        }

        $this->assertDatabaseCount('vendor', 0);
    }



    public function test_nama_vendor_duplikat_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));
        $this->buatVendor('Toko Uji');

        $this->tambah([
            'nama_vendor' => 'Toko Uji',
            'kontak' => '081234567890',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Data belum valid. Periksa kembali isian yang ditandai.'
            );

        $this->assertDatabaseCount('vendor', 1);
    }

    public function test_nama_vendor_melebihi_150_karakter_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->tambah([
            'nama_vendor' => str_repeat('A', 151),
            'kontak' => '081234567890',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('vendor', 0);
    }

    public function test_kontak_vendor_melebihi_100_karakter_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->tambah([
            'nama_vendor' => 'Toko Uji',
            'kontak' => str_repeat('1', 101),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('vendor', 0);
    }

    public function test_vendor_dapat_dilihat_di_daftar(): void
    {
        $this->actingAs($this->buatPengguna('Bendahara'));
        $this->buatVendor('Vendor B');
        $this->buatVendor('Vendor A');

        $this->getJson(route('api.vendor.index'))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.nama_vendor', 'Vendor A')
            ->assertJsonPath('data.1.nama_vendor', 'Vendor B');
    }

    public function test_peran_selain_bendahara_ditolak_menambahkan_vendor(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->tambah()
            ->assertForbidden();

        $this->assertDatabaseCount('vendor', 0);
    }

    public function test_peran_selain_bendahara_ditolak_melihat_vendor(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->getJson(route('api.vendor.index'))
            ->assertForbidden();
    }

    public function test_pengguna_tanpa_login_ditolak_menambahkan_vendor(): void
    {
        $this->tambah()
            ->assertUnauthorized();

        $this->assertDatabaseCount('vendor', 0);
    }

    public function test_pengguna_tanpa_login_ditolak_melihat_vendor(): void
    {
        $this->getJson(route('api.vendor.index'))
            ->assertUnauthorized();
    }
}
