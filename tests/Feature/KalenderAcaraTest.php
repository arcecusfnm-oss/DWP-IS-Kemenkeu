<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-004 (B-113, US-012): feature test kalender acara.
 * Memakai tahun 2037 agar tidak bercampur dengan data lain di basis data uji.
 */
class KalenderAcaraTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujikal_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatBidang(): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Kalender ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatProgram(int $idBidang, int $pembuat, array $ubah = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Kalender',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => '2037-01-01',
            'tanggal_selesai' => '2037-12-31',
            'tempat' => 'Aula Pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah), 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $pembuat, string $mulai, string $selesai, array $ubah = []): int
    {
        return DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan ' . Str::random(6),
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'deskripsi' => 'Deskripsi acara pengujian',
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah), 'id_kegiatan');
    }

    /** Admin, satu bidang, dan satu program kerja. */
    private function siapkan(): array
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang();

        return [$admin, $bidang, $this->buatProgram($bidang, $admin->id_pengguna)];
    }

    private function kalender(Pengguna $pengguna, string $bulan)
    {
        return $this->actingAs($pengguna)
            ->getJson(route('api.kalender-acara.index', ['bulan' => $bulan]))
            ->assertOk();
    }

    private function daftarId($respons): array
    {
        return array_column($respons->json('data'), 'id_kegiatan');
    }

    public function test_acara_muncul_di_bulan_yang_benar(): void
    {
        [$admin, , $program] = $this->siapkan();
        $maret = $this->buatKegiatan($program, $admin->id_pengguna, '2037-03-10', '2037-03-11');
        $lintas = $this->buatKegiatan($program, $admin->id_pengguna, '2037-03-31', '2037-04-02');

        $idMaret = $this->daftarId($this->kalender($admin, '2037-03'));
        $idApril = $this->daftarId($this->kalender($admin, '2037-04'));

        $this->assertContains($maret, $idMaret);
        $this->assertNotContains($maret, $idApril);
        // Acara yang melewati pergantian bulan muncul di kedua bulan.
        $this->assertContains($lintas, $idMaret);
        $this->assertContains($lintas, $idApril);
    }

    public function test_kegiatan_dan_program_yang_dihapus_atau_diarsipkan_tidak_muncul(): void
    {
        [$admin, $bidang, $program] = $this->siapkan();
        $id = $admin->id_pengguna;

        $disembunyikan = [
            $this->buatKegiatan($program, $id, '2037-03-05', '2037-03-05', ['dihapus_pada' => now()]),
            $this->buatKegiatan($this->buatProgram($bidang, $id, ['dihapus_pada' => now()]), $id, '2037-03-06', '2037-03-06'),
            $this->buatKegiatan($this->buatProgram($bidang, $id, ['diarsipkan_pada' => now()]), $id, '2037-03-07', '2037-03-07'),
        ];

        $tampil = $this->daftarId($this->kalender($admin, '2037-03'));

        $this->assertEmpty(array_intersect($disembunyikan, $tampil));
    }

    public function test_setiap_bidang_memiliki_warna_sendiri(): void
    {
        [$admin, $bidangA, $programA] = $this->siapkan();
        $bidangB = $this->buatBidang();
        $programB = $this->buatProgram($bidangB, $admin->id_pengguna);

        $a1 = $this->buatKegiatan($programA, $admin->id_pengguna, '2037-03-03', '2037-03-03');
        $a2 = $this->buatKegiatan($programA, $admin->id_pengguna, '2037-03-04', '2037-03-04');
        $b = $this->buatKegiatan($programB, $admin->id_pengguna, '2037-03-05', '2037-03-05');

        $respons = $this->kalender($admin, '2037-03');
        $acara = collect($respons->json('data'))->keyBy('id_kegiatan');
        $legenda = collect($respons->json('bidang'))->pluck('warna', 'id_bidang');

        $this->assertSame($acara[$a1]['warna'], $acara[$a2]['warna']);
        $this->assertNotSame($acara[$a1]['warna'], $acara[$b]['warna']);
        $this->assertSame($legenda[$bidangA], $acara[$a1]['warna']);
        $this->assertSame($legenda[$bidangB], $acara[$b]['warna']);
    }

    public function test_detail_acara_lengkap_tanpa_data_anggaran(): void
    {
        [$admin, $bidang, $program] = $this->siapkan();
        $id = $this->buatKegiatan($program, $admin->id_pengguna, '2037-03-15', '2037-03-16', [
            'nama_kegiatan' => 'Pelatihan UMKM',
        ]);

        $acara = collect($this->kalender($admin, '2037-03')->json('data'))->firstWhere('id_kegiatan', $id);

        $this->assertSame('Pelatihan UMKM', $acara['nama_kegiatan']);
        $this->assertSame('2037-03-15', $acara['tanggal_mulai']);
        $this->assertSame('2037-03-16', $acara['tanggal_selesai']);
        $this->assertSame('Deskripsi acara pengujian', $acara['deskripsi']);
        $this->assertSame('Aula Pengujian', $acara['tempat']);
        $this->assertSame($program, $acara['id_program_kerja']);
        $this->assertSame('Program Kalender', $acara['nama_program']);
        $this->assertSame('Disetujui', $acara['status_program']);
        $this->assertSame($bidang, $acara['id_bidang']);
        $this->assertNotEmpty($acara['nama_bidang']);
        $this->assertArrayNotHasKey('anggaran', $acara);
    }

    public function test_bulan_tanpa_acara_menampilkan_pesan(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->kalender($admin, '2038-07')
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Tidak ada acara pada bulan ini.')
            ->assertJsonPath('bulan_sebelumnya', '2038-06')
            ->assertJsonPath('bulan_berikutnya', '2038-08');
    }

    public function test_format_bulan_salah_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'))
            ->getJson(route('api.kalender-acara.index', ['bulan' => '2037-13']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('bulan');
    }

    public function test_semua_peran_dapat_melihat_kalender(): void
    {
        $bidang = $this->buatBidang();

        foreach (['Admin', 'Bendahara', 'Penasihat', 'Anggota Bidang'] as $peran) {
            $pengguna = $this->buatPengguna($peran, $peran === 'Anggota Bidang' ? $bidang : null);

            $this->kalender($pengguna, '2037-03');
            $this->get(route('kalender-acara.index'))->assertOk();
        }
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.kalender-acara.index'))->assertUnauthorized();
        $this->get(route('kalender-acara.index'))->assertRedirect(route('login'));
    }
}