<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HapusProgramKerjaSekretariatTest extends TestCase
{
    use DatabaseTransactions;

    private function bidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function pengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $nama = 'uji130_' . Str::lower(Str::random(8));
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function program(int $idBidang, int $pembuat, array $override = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang' => $idBidang,
            'dibuat_oleh' => $pembuat,
            'nama_program' => 'Program Sekretariat untuk Dihapus',
            'tujuan' => 'Tujuan program',
            'sasaran_peserta' => 'Pengurus',
            'metode' => 'Luring',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'Diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ], $override), 'id_program_kerja');
    }

    public function test_admin_dapat_menghapus_program_sekretariat_secara_lunak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('id_program_kerja', $idProgram)
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('peran', 'Admin');

        $this->assertNotNull(
            DB::table('program_kerja')
                ->where('id_program_kerja', $idProgram)
                ->value('dihapus_pada')
        );
    }

    public function test_anggota_bidang_sekretariat_dapat_menghapus_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $anggota = $this->pengguna('Anggota Bidang', $idBidang);
        $idProgram = $this->program($idBidang, $anggota->id_pengguna);

        $this->actingAs($anggota)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('peran', 'Anggota Bidang Sekretariat');

        $this->assertNotNull(
            DB::table('program_kerja')
                ->where('id_program_kerja', $idProgram)
                ->value('dihapus_pada')
        );
    }

    public function test_kegiatan_aktif_ikut_dihapus_lunak_bersama_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Sekretariat',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'deskripsi' => 'Deskripsi kegiatan',
            'dibuat_oleh' => $admin->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk();

        $this->assertNotNull(
            DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->value('dihapus_pada')
        );
    }

    public function test_kegiatan_yang_sudah_terhapus_tidak_diubah(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);
        $waktuHapusLama = now()->subDays(2);

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan yang Sudah Dihapus',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'deskripsi' => 'Deskripsi kegiatan',
            'dibuat_oleh' => $admin->id_pengguna,
            'dihapus_pada' => $waktuHapusLama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertOk();

        $this->assertEquals(
            $waktuHapusLama->toDateTimeString(),
            DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->value('dihapus_pada')
        );
    }

    public function test_penghapusan_ditolak_tanpa_konfirmasi(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => false,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_disetujui_tidak_dapat_dihapus(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna, [
            'status' => 'Disetujui',
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_bidang_lain_tidak_dapat_dihapus(): void
    {
        $idSekretariat = $this->bidang('Sekretariat');
        $idBidangLain = $this->bidang('Ekonomi');
        $admin = $this->pengguna('Admin');
        $anggota = $this->pengguna('Anggota Bidang', $idSekretariat);
        $idProgram = $this->program($idBidangLain, $admin->id_pengguna);

        $this->actingAs($anggota)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'dihapus_pada' => null,
        ]);
    }

    public function test_program_tidak_ditemukan_dan_sudah_terhapus_menghasilkan_404(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', 999999), [
                'konfirmasi' => true,
            ])
            ->assertNotFound();

        DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertNotFound();
    }

    public function test_peran_yang_bukan_pengelola_ditolak(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $penasihat = $this->pengguna('Penasihat');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->actingAs($penasihat)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
                'konfirmasi' => true,
            ])
            ->assertForbidden();
    }

    public function test_tamu_tidak_dapat_menghapus_program(): void
    {
        $idBidang = $this->bidang('Sekretariat');
        $admin = $this->pengguna('Admin');
        $idProgram = $this->program($idBidang, $admin->id_pengguna);

        $this->deleteJson(route('program-kerja.sekretariat.destroy', $idProgram), [
            'konfirmasi' => true,
        ])->assertUnauthorized();
    }
}
