<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LaporanRealisasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');
    }

    private function buatPengguna(string $peran, int $idBidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->buatPeran($peran),
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatLaporan(int $idBidang, int $dibuatOleh, string $status = 'Draf'): int
    {
        return DB::table('laporan_realisasi')->insertGetId([
            'id_bidang' => $idBidang,
            'dibuat_oleh' => $dibuatOleh,
            'judul_kegiatan' => 'Kegiatan Pengujian',
            'penjelasan_singkat' => 'Laporan realisasi pengujian.',
            'tanggal' => '2026-12-20',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_realisasi');
    }

    public function test_anggota_bidang_dapat_menyimpan_laporan_realisasi(): void
    {
        $bidang = $this->buatBidang('Bidang Simpan Realisasi');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'realisasi_simpan');

        $response = $this->actingAs($anggota)->postJson(
            route('api.laporan-realisasi.store'),
            [
                'judul_kegiatan' => 'Pelaksanaan Program Kerja',
                'penjelasan_singkat' => 'Pelaksanaan kegiatan berjalan dengan baik.',
                'tanggal' => '2026-12-20',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('message', 'Laporan realisasi berhasil disimpan.')
            ->assertJsonPath('data.id_bidang', $bidang)
            ->assertJsonPath('data.dibuat_oleh', $anggota->id_pengguna)
            ->assertJsonPath('data.judul_kegiatan', 'Pelaksanaan Program Kerja')
            ->assertJsonPath('data.status', 'Draf');

        $this->assertDatabaseHas('laporan_realisasi', [
            'id_bidang' => $bidang,
            'dibuat_oleh' => $anggota->id_pengguna,
            'judul_kegiatan' => 'Pelaksanaan Program Kerja',
                'penjelasan_singkat' => 'Pelaksanaan kegiatan berjalan dengan baik.',
            'tanggal' => '2026-12-20',
            'status' => 'Draf',
        ]);
    }

    public function test_penjelasan_singkat_dan_tanggal_wajib_diisi(): void
    {
        $bidang = $this->buatBidang('Bidang Validasi Realisasi');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'realisasi_validasi');

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-realisasi.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'judul_kegiatan',
                'penjelasan_singkat',
                'tanggal',
            ]);

        $this->assertDatabaseCount('laporan_realisasi', 0);
    }

    public function test_anggota_bidang_dapat_melihat_daftar_laporan_bidangnya(): void
    {
        $bidangA = $this->buatBidang('Bidang Daftar Realisasi A');
        $bidangB = $this->buatBidang('Bidang Daftar Realisasi B');

        $anggotaA = $this->buatPengguna('Anggota Bidang', $bidangA, 'realisasi_daftar_a');
        $anggotaB = $this->buatPengguna('Anggota Bidang', $bidangB, 'realisasi_daftar_b');

        $idA = $this->buatLaporan($bidangA, $anggotaA->id_pengguna);
        $this->buatLaporan($bidangB, $anggotaB->id_pengguna);

        $response = $this->actingAs($anggotaA)
            ->getJson(route('api.laporan-realisasi.index'))
            ->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame(
            $idA,
            $response->json('data.0.id_laporan_realisasi')
        );
    }

    public function test_anggota_bidang_dapat_melihat_detail_laporan_bidangnya(): void
    {
        $bidang = $this->buatBidang('Bidang Detail Realisasi');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'realisasi_detail');

        $idLaporan = $this->buatLaporan($bidang, $anggota->id_pengguna);

        $this->actingAs($anggota)
            ->getJson(route('api.laporan-realisasi.show', $idLaporan))
            ->assertOk()
            ->assertJsonPath('data.id_laporan_realisasi', $idLaporan)
            ->assertJsonPath('data.id_bidang', $bidang)
            ->assertJsonStructure([
                'data',
                'dokumentasi',
            ]);
    }

    public function test_anggota_bidang_lain_tidak_dapat_melihat_detail_laporan(): void
    {
        $bidangA = $this->buatBidang('Bidang A Akses Realisasi');
        $bidangB = $this->buatBidang('Bidang B Akses Realisasi');

        $anggotaA = $this->buatPengguna('Anggota Bidang', $bidangA, 'realisasi_akses_a');
        $anggotaB = $this->buatPengguna('Anggota Bidang', $bidangB, 'realisasi_akses_b');

        $idLaporan = $this->buatLaporan($bidangA, $anggotaA->id_pengguna);

        $this->actingAs($anggotaB)
            ->getJson(route('api.laporan-realisasi.show', $idLaporan))
            ->assertForbidden();
    }

    public function test_peran_selain_anggota_bidang_tidak_dapat_membuat_laporan(): void
    {
        $bidang = $this->buatBidang('Bidang RBAC Realisasi');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $bidang, 'realisasi_pimpinan');

        $this->actingAs($pimpinan)
            ->postJson(route('api.laporan-realisasi.store'), [
                'judul_kegiatan' => 'Percobaan',
                'penjelasan_singkat' => 'Percobaan simpan laporan.',
                'tanggal' => '2026-12-20',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('laporan_realisasi', 0);
    }

    public function test_simpan_laporan_realisasi_dicatat_di_log_keamanan(): void
    {
        $bidang = $this->buatBidang('Bidang Log');
        $user = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_log');

        Log::shouldReceive('info')
            ->once()
            ->with('keamanan', \Mockery::on(function (array $context) use ($user): bool {
                return ($context['aksi'] ?? null) === 'Simpan laporan realisasi'
                    && ($context['hasil'] ?? null) === 'berhasil'
                    && ($context['pengguna'] ?? null) === \App\Support\LogKeamanan::idAnonim($user->id_pengguna)
                    && !empty($context['waktu'])
                    && isset($context['id_laporan_realisasi']);
            }));

        $this->actingAs($user)->postJson('/api/laporan-realisasi', [
            'judul_kegiatan' => 'Kegiatan Pengujian Log',
            'penjelasan_singkat' => 'Kegiatan tercatat untuk pengujian log',
            'tanggal' => now()->toDateString(),
        ])->assertCreated();
    }


}
