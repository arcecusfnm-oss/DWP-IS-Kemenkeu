<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** T-003 (B-120): tes dasar halaman dasbor. */
class DasborHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Akun ' . $peran,
            'nama_pengguna' => 'dasbor_' . substr(md5($peran), 0, 8),
            'kata_sandi_hash' => Hash::make('password123'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::firstOrCreate(['nama_peran' => $peran])->id_peran,
        ]);
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('dasbor.index'))->assertRedirect(route('login'));
    }

    public function test_tiga_bagian_dan_pesan_kosong_tampil(): void
    {
        foreach (['Bendahara', 'Penasihat', 'Ketua DWP', 'Penanggung Jawab'] as $peran) {
            $this->actingAs($this->akun($peran))
                ->get(route('dasbor.index'))
                ->assertOk()
                ->assertSee('Acara Mendatang')
                ->assertSee('Kegiatan Terbaru')
                ->assertSee('Tautan Menu')
                ->assertSee('Belum ada acara mendatang.')
                ->assertSee('Belum ada kegiatan terbaru.');
        }
    }

    public function test_admin_memakai_dasbor_admin_dengan_bagian_yang_sama(): void
    {
        $admin = $this->akun('Admin');

        $this->actingAs($admin)->get(route('dasbor.index'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Acara Mendatang')
            ->assertSee('Kegiatan Terbaru')
            ->assertSee('Tautan Menu');
    }

    public function test_bendahara_masuk_ke_dasbor(): void
    {
        $bendahara = $this->akun('Bendahara');

        $this->post('/login', ['username' => $bendahara->nama_pengguna, 'password' => 'password123'])
            ->assertRedirect(route('dasbor.index'));
    }
}
