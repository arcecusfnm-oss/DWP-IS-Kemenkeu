<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PersetujuanProgramKerjaTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $namaPeran): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji '.$namaPeran,
            'nama_pengguna' => 'uji_setuju_'.uniqid(),
            'kata_sandi_hash' => Hash::make('Rahasia#123'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $peran->id_peran,
            'id_bidang' => null,
        ]);
    }

    private function buatProgram(
        Pengguna $pembuat,
        string $status = 'Diajukan',
        ?string $dihapusPada = null,
        ?string $tanggalPersetujuan = null,
        ?int $disetujuiOleh = null
    ): int {
        $idBidang = DB::table('bidang')->value('id_bidang');

        if (! $idBidang) {
            $idBidang = DB::table('bidang')->insertGetId([
                'nama_bidang' => 'Bidang Uji Setuju '.uniqid(),
            ]);
        }

        $id = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji Setuju '.uniqid(),
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2031-01-10',
            'tanggal_selesai' => '2031-01-12',
            'tempat' => 'Kantor',
            'anggaran' => 1000000,
            'status' => $status,
            'tanggal_persetujuan' => $tanggalPersetujuan,
            'disetujui_oleh' => $disetujuiOleh,
            'catatan_revisi' => null,
            'dibuat_oleh' => $pembuat->id_pengguna,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        // Tiga tahap pertama sudah tercatat, jadi satu persetujuan lagi menyelesaikan.
        if ($status === 'Diajukan') {
            foreach ([1, 2, 3] as $tahap) {
                DB::table('persetujuan_program_kerja')->insert([
                    'id_program_kerja' => $id,
                    'tahap' => $tahap,
                    'dicatat_oleh' => $pembuat->id_pengguna,
                    'disetujui_pada' => now(),
                ]);
            }
        }

        return $id;
    }

    public function test_admin_dapat_menyetujui_program_yang_diajukan(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertOk()
            ->assertJson([
                'pesan' => 'Program kerja berhasil disetujui.',
                'id_program_kerja' => $id,
                'status' => 'Disetujui',
                'disetujui_oleh' => $admin->id_pengguna,
            ])
            ->assertJsonStructure([
                'tanggal_persetujuan',
            ]);

        $program = DB::table('program_kerja')
            ->where('id_program_kerja', $id)
            ->first();

        $this->assertSame('Disetujui', $program->status);
        $this->assertSame($admin->id_pengguna, $program->disetujui_oleh);
        $this->assertNotNull($program->tanggal_persetujuan);
        $this->assertNotNull($program->updated_at);
    }

    public function test_persetujuan_menyimpan_waktu_saat_ini(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $sebelum = now()->subSeconds(2);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertOk();

        $program = DB::table('program_kerja')
            ->where('id_program_kerja', $id)
            ->first();

        $this->assertTrue(
            \Illuminate\Support\Carbon::parse($program->tanggal_persetujuan)
                ->greaterThanOrEqualTo($sebelum)
        );
    }

    public function test_program_yang_sudah_disetujui_tidak_dapat_disetujui_ulang(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram(
            $admin,
            'Disetujui',
            null,
            '2030-01-01 10:00:00',
            $admin->id_pengguna
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'Disetujui',
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Disetujui',
            'tanggal_persetujuan' => '2030-01-01 10:00:00',
            'disetujui_oleh' => $admin->id_pengguna,
        ]);
    }

    public function test_program_yang_perlu_revisi_tidak_dapat_disetujui(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin, 'Perlu Revisi');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Perlu Revisi',
            'tanggal_persetujuan' => null,
            'disetujui_oleh' => null,
        ]);
    }

    public function test_program_yang_sudah_dihapus_tidak_dapat_disetujui(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram(
            $admin,
            'Diajukan',
            now()->toDateTimeString()
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertNotFound();
    }

    public function test_program_yang_tidak_ditemukan_menghasilkan_not_found(): void
    {
        $admin = $this->akun('Admin');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', 999999999))
            ->assertNotFound();
    }

    public function test_persetujuan_program_dicatat_di_log(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        Log::shouldReceive('info')
            ->once()
            ->with(
                'Program kerja berhasil disetujui',
                \Mockery::on(fn ($context) =>
                    $context['pelaku_id'] === $admin->id_pengguna
                    && $context['id_program_kerja'] === $id
                )
            );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $id))
            ->assertOk();
    }

    public function test_role_selain_admin_tidak_dapat_menyetujui_program(): void
    {
        foreach ([
            'Penasihat',
            'Penanggung Jawab',
            'Pimpinan Bidang',
            'Anggota Bidang',
            'Sekretariat',
            'Bendahara',
        ] as $role) {
            $pengguna = $this->akun($role);
            $id = $this->buatProgram($pengguna);

            $this->actingAs($pengguna)
                ->postJson(route('admin.program-kerja.setujui', $id))
                ->assertForbidden();

            $this->assertDatabaseHas('program_kerja', [
                'id_program_kerja' => $id,
                'status' => 'Diajukan',
                'tanggal_persetujuan' => null,
                'disetujui_oleh' => null,
            ]);
        }
    }

    public function test_pengguna_tanpa_sesi_tidak_dapat_menyetujui_program(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->postJson(route('admin.program-kerja.setujui', $id))
            ->assertUnauthorized();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Diajukan',
            'tanggal_persetujuan' => null,
            'disetujui_oleh' => null,
        ]);
    }
}
