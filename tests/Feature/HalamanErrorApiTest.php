<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-118: alamat /api/ yang dibuka di browser menampilkan halaman error,
 * sedangkan permintaan dari kode tetap mendapat JSON.
 */
class HalamanErrorApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', 'Admin')->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Admin', 'created_at' => now(), 'updated_at' => now(),
            ], 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => 'Admin Uji Error',
            'nama_pengguna' => 'admin_uji_error',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    public function test_dibuka_di_browser_menampilkan_halaman(): void
    {
        $url = route('api.keuangan.transaksi.cari');

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($this->admin())->get($url)
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertDontSee('HttpException');

        $this->get('/api/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_kode_error_lain_memakai_halaman_aplikasi(): void
    {
        // /logout hanya menerima POST, jadi membukanya di browser menghasilkan 405.
        $this->get('/logout')
            ->assertStatus(405)
            ->assertSee('Cara akses tidak didukung')
            ->assertDontSee('MethodNotAllowed');
    }

    public function test_permintaan_dari_kode_tetap_json(): void
    {
        $url = route('api.keuangan.transaksi.cari');

        $this->getJson($url)->assertUnauthorized();

        $admin = $this->admin();

        $this->actingAs($admin)->getJson($url)
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki hak akses.');

        // fetch() tanpa header Accept khusus
        $this->actingAs($admin)->get($url, ['Accept' => '*/*'])
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/json');
    }
}
