<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UbahAnggaranProgramKerjaTest extends TestCase
{
    use RefreshDatabase;

    private int $idAnggaran;
    private Pengguna $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Ubah Anggaran Uji',
        ]);

        $idPeran = DB::table('peran')
            ->where('nama_peran', 'Bendahara')
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => 'Bendahara',
            ]);
        }

        $this->bendahara = Pengguna::create([
            'nama_lengkap' => 'Bendahara Ubah Anggaran',
            'nama_pengguna' => 'bendahara_ubah_anggaran_test',
            'kata_sandi_hash' => bcrypt('Password123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Ubah Anggaran Uji',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Luring',
            'tanggal_mulai' => '2027-01-10',
            'tanggal_selesai' => '2027-01-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $this->bendahara->id_pengguna,
        ]);

        $this->idAnggaran = DB::table('anggaran_program_kerja')
            ->insertGetId([
                'id_bidang' => $idBidang,
                'id_program_kerja' => $idProgram,
                'tahun_anggaran' => 2027,
                'nominal' => 500000,
                'keterangan' => 'Anggaran awal pengujian',
                'dibuat_oleh' => $this->bendahara->id_pengguna,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function routeUpdate(?int $id = null): string
    {
        return route(
            'bendahara.anggaran-program-kerja.update',
            ['id' => $id ?? $this->idAnggaran]
        );
    }

    public function test_bendahara_berhasil_mengubah_nominal_anggaran(): void
    {
        $response = $this->actingAs($this->bendahara)->putJson(
            $this->routeUpdate(),
            ['nominal' => 750000]
        );

        $response->assertOk()
            ->assertJsonPath(
                'pesan',
                'Anggaran program kerja berhasil diubah.'
            )
            ->assertJsonPath(
                'data.id_anggaran_program_kerja',
                $this->idAnggaran
            )
            ->assertJsonPath('data.nilai_lama', '500000.00')
            ->assertJsonPath('data.nilai_baru', '750000.00')
            ->assertJsonPath(
                'data.diubah_oleh',
                'Bendahara Ubah Anggaran'
            );

        $this->assertDatabaseHas('anggaran_program_kerja', [
            'id_anggaran_program_kerja' => $this->idAnggaran,
            'nominal' => 750000,
        ]);

        $this->assertDatabaseHas('riwayat_anggaran', [
            'id_anggaran_program_kerja' => $this->idAnggaran,
            'nilai_lama' => 500000,
            'nilai_baru' => 750000,
            'diubah_oleh' => $this->bendahara->id_pengguna,
        ]);
    }

    public function test_nominal_anggaran_harus_lebih_dari_nol(): void
    {
        foreach ([0, -100] as $nominal) {
            $this->actingAs($this->bendahara)->putJson(
                $this->routeUpdate(),
                ['nominal' => $nominal]
            )->assertUnprocessable()
                ->assertJsonValidationErrors('nominal');
        }

        $this->assertDatabaseHas('anggaran_program_kerja', [
            'id_anggaran_program_kerja' => $this->idAnggaran,
            'nominal' => 500000,
        ]);

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }

    public function test_nominal_anggaran_harus_valid_dan_maksimal_dua_desimal(): void
    {
        foreach (['abc', '100.123'] as $nominal) {
            $this->actingAs($this->bendahara)->putJson(
                $this->routeUpdate(),
                ['nominal' => $nominal]
            )->assertUnprocessable()
                ->assertJsonValidationErrors('nominal');
        }

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }

    public function test_nominal_anggaran_wajib_diisi(): void
    {
        $this->actingAs($this->bendahara)->putJson(
            $this->routeUpdate(),
            []
        )->assertUnprocessable()
            ->assertJsonValidationErrors('nominal');
    }

    public function test_nominal_yang_sama_dengan_nilai_lama_ditolak(): void
    {
        $this->actingAs($this->bendahara)->putJson(
            $this->routeUpdate(),
            ['nominal' => 500000]
        )->assertUnprocessable()
            ->assertJsonPath(
                'pesan',
                'Nominal baru sama dengan nominal saat ini.'
            );

        $this->assertDatabaseHas('anggaran_program_kerja', [
            'id_anggaran_program_kerja' => $this->idAnggaran,
            'nominal' => 500000,
        ]);

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }

    public function test_anggaran_yang_tidak_ditemukan_menghasilkan_not_found(): void
    {
        $this->actingAs($this->bendahara)->putJson(
            $this->routeUpdate(999999),
            ['nominal' => 750000]
        )->assertNotFound()
            ->assertJsonPath(
                'pesan',
                'Anggaran program kerja tidak ditemukan.'
            );

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }

    public function test_role_selain_bendahara_ditolak(): void
    {
        $idPeran = DB::table('peran')
            ->where('nama_peran', 'Penasihat')
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => 'Penasihat',
            ]);
        }

        $penasihat = Pengguna::create([
            'nama_lengkap' => 'Penasihat Uji Anggaran',
            'nama_pengguna' => 'penasihat_ubah_anggaran_test',
            'kata_sandi_hash' => bcrypt('Password123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => null,
        ]);

        $this->actingAs($penasihat)->putJson(
            $this->routeUpdate(),
            ['nominal' => 750000]
        )->assertForbidden();

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }

    public function test_tamu_tidak_dapat_mengubah_anggaran(): void
    {
        $this->putJson(
            $this->routeUpdate(),
            ['nominal' => 750000]
        )->assertUnauthorized();

        $this->assertDatabaseCount('riwayat_anggaran', 0);
    }
}
