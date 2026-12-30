<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DasborDataTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Akun Uji',
            'nama_pengguna' => 'akun_uji',
            'kata_sandi_hash' => Hash::make('password123'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::firstOrCreate(['nama_peran' => $peran])->id_peran,
        ]);
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->getJson('/api/dasbor')->assertUnauthorized();
    }

    public function test_data_kosong_menampilkan_pesan_dan_menu_sesuai_peran(): void
    {
        $this->actingAs($this->akun('Bendahara'))
            ->getJson('/api/dasbor')
            ->assertOk()
            ->assertJsonPath('acara_mendatang.pesan', 'Belum ada acara mendatang.')
            ->assertJsonPath('kegiatan_terbaru.pesan', 'Belum ada kegiatan terbaru.')
            ->assertJsonFragment(['label' => 'Pemasukan'])
            ->assertJsonMissing(['label' => 'Kelola Akun']);
    }
}