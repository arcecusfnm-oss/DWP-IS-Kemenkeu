<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnggaranProgramKerjaTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idBidangLain;
    private int $idProgram;
    private int $idProgramBidangLain;
    private Pengguna $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Anggaran Uji',
        ]);

        $this->idBidangLain = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Anggaran Lain',
        ]);

        $this->bendahara = $this->buatPengguna(
            'Bendahara',
            'bendahara_anggaran_test',
            $this->idBidang
        );

        $this->idProgram = $this->buatProgram(
            $this->idBidang,
            'Program Anggaran Uji',
            '2027-01-10'
        );

        $this->idProgramBidangLain = $this->buatProgram(
            $this->idBidangLain,
            'Program Bidang Lain',
            '2028-02-10'
        );
    }

    private function buatPengguna(
        string $peran,
        string $username,
        ?int $idBidang = null
    ): Pengguna {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $peran)
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
            ]);
        }

        return Pengguna::create([
            'nama_lengkap' => "Pengguna {$username}",
            'nama_pengguna' => $username,
            'kata_sandi_hash' => bcrypt('Password123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatProgram(
        int $idBidang,
        string $nama,
        string $tanggalMulai
    ): int {
        $data = [
            'id_bidang' => $idBidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan pengujian anggaran',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Luring',
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalMulai,
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $this->bendahara->id_pengguna,
        ];

        if (Schema::hasColumn('program_kerja', 'dihapus_pada')) {
            $data['dihapus_pada'] = null;
        }

        if (Schema::hasColumn('program_kerja', 'diarsipkan_pada')) {
            $data['diarsipkan_pada'] = null;
        }

        return DB::table('program_kerja')->insertGetId($data);
    }

    private function dataAnggaran(array $tambahan = []): array
    {
        return array_merge([
            'id_bidang' => $this->idBidang,
            'id_program_kerja' => $this->idProgram,
            'nominal' => 500000,
            'keterangan' => 'Anggaran untuk pengujian',
        ], $tambahan);
    }

    public function test_bendahara_berhasil_membuat_anggaran(): void
    {
        $response = $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran()
        );

        $response->assertCreated()
            ->assertJsonPath(
                'pesan',
                'Anggaran program kerja berhasil dibuat.'
            )
            ->assertJsonPath('data.id_bidang', $this->idBidang)
            ->assertJsonPath('data.id_program_kerja', $this->idProgram)
            ->assertJsonPath('data.tahun_anggaran', 2027)
            ->assertJsonPath('data.nominal', '500000.00')
            ->assertJsonPath('data.dibuat_oleh', $this->bendahara->id_pengguna);

        $this->assertDatabaseHas('anggaran_program_kerja', [
            'id_bidang' => $this->idBidang,
            'id_program_kerja' => $this->idProgram,
            'tahun_anggaran' => 2027,
            'nominal' => 500000,
            'dibuat_oleh' => $this->bendahara->id_pengguna,
        ]);
    }

    public function test_tahun_anggaran_dapat_diisi_manual(): void
    {
        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran([
                'tahun_anggaran' => 2030,
            ])
        )->assertCreated()
            ->assertJsonPath('data.tahun_anggaran', 2030);
    }

    public function test_nominal_wajib_lebih_dari_nol(): void
    {
        foreach ([0, -100] as $nominal) {
            $this->actingAs($this->bendahara)->postJson(
                route('bendahara.anggaran-program-kerja.store'),
                $this->dataAnggaran([
                    'nominal' => $nominal,
                ])
            )->assertUnprocessable()
                ->assertJsonValidationErrors('nominal');
        }
    }

    public function test_data_wajib_anggaran_ditolak_jika_tidak_lengkap(): void
    {
        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            []
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'id_bidang',
                'id_program_kerja',
                'nominal',
            ]);
    }

    public function test_program_kerja_dari_bidang_lain_ditolak(): void
    {
        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran([
                'id_program_kerja' => $this->idProgramBidangLain,
            ])
        )->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Program kerja tidak sesuai dengan bidang terpilih.'
            );
    }

    public function test_program_kerja_terhapus_ditolak(): void
    {
        if (! Schema::hasColumn('program_kerja', 'dihapus_pada')) {
            $this->markTestSkipped(
                'Kolom dihapus_pada tidak tersedia.'
            );
        }

        DB::table('program_kerja')
            ->where('id_program_kerja', $this->idProgram)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran()
        )->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Program kerja tidak ditemukan atau sudah tidak aktif.'
            );
    }

    public function test_program_kerja_diarsipkan_ditolak(): void
    {
        if (! Schema::hasColumn('program_kerja', 'diarsipkan_pada')) {
            $this->markTestSkipped(
                'Kolom diarsipkan_pada tidak tersedia.'
            );
        }

        DB::table('program_kerja')
            ->where('id_program_kerja', $this->idProgram)
            ->update(['diarsipkan_pada' => now()]);

        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran()
        )->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Program kerja tidak ditemukan atau sudah tidak aktif.'
            );
    }

    public function test_role_selain_bendahara_ditolak(): void
    {
        foreach (['Penasihat', 'Admin', 'Pimpinan Bidang', 'Anggota Bidang', 'Penanggung Jawab'] as $index => $peran) {
            $pengguna = $this->buatPengguna(
                $peran,
                'pengguna_ditolak_anggaran_' . $index,
                $this->idBidang
            );

            $this->actingAs($pengguna)->postJson(
                route('bendahara.anggaran-program-kerja.store'),
                $this->dataAnggaran()
            )->assertForbidden();
        }
    }

    public function test_tamu_tidak_dapat_membuat_anggaran(): void
    {
        $this->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran()
        )->assertUnauthorized();
    }
    public function test_nominal_tidak_valid_ditolak(): void
    {
        foreach (['abc', 0.001, 100.123] as $nominal) {
            $this->actingAs($this->bendahara)->postJson(
                route('bendahara.anggaran-program-kerja.store'),
                $this->dataAnggaran(['nominal' => $nominal])
            )->assertUnprocessable()
                ->assertJsonValidationErrors('nominal');
        }

        $this->assertDatabaseCount('anggaran_program_kerja', 0);
    }

    public function test_mata_anggaran_jenis_masuk_ditolak(): void
    {
        $idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Donasi Uji',
            'jenis' => 'masuk',
            'aktif' => true,
        ], 'id_kategori_keuangan');

        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran(['id_kategori_keuangan' => $idKategori])
        )->assertUnprocessable()
            ->assertJsonValidationErrors('id_kategori_keuangan');

        $this->assertDatabaseCount('anggaran_program_kerja', 0);
    }

    public function test_daftar_anggaran_dibatasi_sesuai_peran_dan_bidang(): void
    {
        // Buat anggaran untuk dua bidang berbeda.
        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran()
        )->assertCreated();

        $this->actingAs($this->bendahara)->postJson(
            route('bendahara.anggaran-program-kerja.store'),
            $this->dataAnggaran([
                'id_bidang' => $this->idBidangLain,
                'id_program_kerja' => $this->idProgramBidangLain,
            ])
        )->assertCreated();

        // Penasihat dan Bendahara dapat melihat semua bidang.
        foreach (['Penasihat', 'Bendahara'] as $index => $peran) {
            $pengguna = $peran === 'Bendahara'
                ? $this->bendahara
                : $this->buatPengguna($peran, 'pengelola_anggaran_' . $index, $this->idBidang);

            $this->actingAs($pengguna)
                ->getJson(route('keuangan.anggaran-program-kerja.index'))
                ->assertOk()
                ->assertJsonPath('total', 2);
        }

        // Pimpinan Bidang dan Anggota Bidang hanya melihat bidang sendiri.
        foreach (['Pimpinan Bidang', 'Anggota Bidang'] as $index => $peran) {
            $pengguna = $this->buatPengguna(
                $peran,
                'anggota_bidang_anggaran_' . $index,
                $this->idBidang
            );

            $this->actingAs($pengguna)
                ->getJson(route('keuangan.anggaran-program-kerja.index'))
                ->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('data.0.id_bidang', $this->idBidang);
        }
    }

    public function test_penanggung_jawab_tidak_dapat_melihat_daftar_anggaran(): void
    {
        $pengguna = $this->buatPengguna(
            'Penanggung Jawab',
            'pj_anggaran_test',
            $this->idBidang
        );

        $this->actingAs($pengguna)
            ->getJson(route('keuangan.anggaran-program-kerja.index'))
            ->assertForbidden();
    }

    public function test_tamu_tidak_dapat_melihat_daftar_anggaran(): void
    {
        $this->getJson(route('keuangan.anggaran-program-kerja.index'))
            ->assertUnauthorized();
    }

    public function test_admin_tidak_dapat_melihat_daftar_anggaran(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_anggaran_test');

        $this->actingAs($admin)
            ->getJson(route('keuangan.anggaran-program-kerja.index'))
            ->assertForbidden();
    }
}
