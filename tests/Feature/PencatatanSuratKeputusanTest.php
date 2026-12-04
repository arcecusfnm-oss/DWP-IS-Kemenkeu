<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PencatatanSuratKeputusanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $peran = Peran::firstOrCreate(['nama_peran' => 'Admin']);

        $this->admin = Pengguna::create([
            'nama_lengkap' => 'Admin Pengujian',
            'nama_pengguna' => 'admin_sk_lengkap',
            'kata_sandi_hash' => 'Rahasia#12345',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $peran->id_peran,
            'id_bidang' => null,
        ]);

        $this->actingAs($this->admin);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'nomor_sk' => 'SK-UJI-001/2026',
            'tanggal' => '2026-12-01',
            'perihal' => 'Penetapan pengurus',
            'status_penetapan' => 'sudah',
        ], $override);
    }

    private function catat(array $override = [])
    {
        return $this->postJson(
            route('api.surat-keputusan.store'),
            $this->payload($override)
        );
    }

    public function test_semua_pilihan_status_penetapan_dapat_disimpan(): void
    {
        foreach (['sudah', 'belum', 'batal'] as $status) {
            $this->catat([
                'nomor_sk' => 'SK-' . strtoupper($status) . '/2026',
                'status_penetapan' => $status,
            ])->assertCreated()
              ->assertJsonPath('id_surat_keputusan', fn ($id) => is_numeric($id));
        }

        $this->assertSame(3, DB::table('surat_keputusan')->count());

        foreach (['sudah', 'belum', 'batal'] as $status) {
            $this->assertDatabaseHas('surat_keputusan', [
                'status_penetapan' => $status,
            ]);
        }
    }

    public function test_nomor_sk_maksimal_100_karakter(): void
    {
        $this->catat([
            'nomor_sk' => str_repeat('A', 100),
        ])->assertCreated();

        $this->catat([
            'nomor_sk' => str_repeat('B', 101),
        ])->assertStatus(422)
          ->assertJsonValidationErrors('nomor_sk');

        $this->assertSame(1, DB::table('surat_keputusan')->count());
    }

    public function test_perihal_maksimal_255_karakter(): void
    {
        $this->catat([
            'perihal' => str_repeat('A', 255),
        ])->assertCreated();

        $this->catat([
            'nomor_sk' => 'SK-UJI-002/2026',
            'perihal' => str_repeat('B', 256),
        ])->assertStatus(422)
          ->assertJsonValidationErrors('perihal');

        $this->assertSame(1, DB::table('surat_keputusan')->count());
    }

    public function test_tanggal_harus_menggunakan_format_tahun_bulan_hari(): void
    {
        foreach (['01-12-2026', '2026/12/01', '2026-02-30'] as $tanggal) {
            $this->catat([
                'nomor_sk' => 'SK-' . md5($tanggal),
                'tanggal' => $tanggal,
            ])->assertStatus(422)
              ->assertJsonValidationErrors('tanggal');
        }

        $this->assertSame(0, DB::table('surat_keputusan')->count());
    }

    public function test_daftar_sk_diurutkan_dari_tanggal_terbaru(): void
    {
        $this->catat([
            'nomor_sk' => 'SK-LAMA/2026',
            'tanggal' => '2026-10-01',
        ])->assertCreated();

        $this->catat([
            'nomor_sk' => 'SK-BARU/2026',
            'tanggal' => '2026-12-01',
        ])->assertCreated();

        $this->catat([
            'nomor_sk' => 'SK-TENGAH/2026',
            'tanggal' => '2026-11-01',
        ])->assertCreated();

        $response = $this->getJson(route('api.surat-keputusan.index'));

        $response->assertOk()
            ->assertJsonPath('data.0.nomor_sk', 'SK-BARU/2026')
            ->assertJsonPath('data.1.nomor_sk', 'SK-TENGAH/2026')
            ->assertJsonPath('data.2.nomor_sk', 'SK-LAMA/2026');
    }

    public function test_daftar_sk_hanya_mengembalikan_kolom_yang_diperlukan(): void
    {
        $this->catat()->assertCreated();

        $response = $this->getJson(route('api.surat-keputusan.index'));

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id_surat_keputusan',
                        'nomor_sk',
                        'tanggal',
                        'perihal',
                        'status_penetapan',
                    ],
                ],
            ]);

        $data = $response->json('data.0');

        $this->assertArrayNotHasKey('dibuat_oleh', $data);
        $this->assertArrayNotHasKey('created_at', $data);
        $this->assertArrayNotHasKey('updated_at', $data);
    }

    public function test_pencatatan_menyimpan_identitas_pembuat_yang_login(): void
    {
        $response = $this->catat();

        $response->assertCreated();

        $this->assertDatabaseHas('surat_keputusan', [
            'nomor_sk' => 'SK-UJI-001/2026',
            'dibuat_oleh' => $this->admin->id_pengguna,
        ]);
    }
}
