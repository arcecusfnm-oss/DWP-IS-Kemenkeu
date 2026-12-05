<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TautanSuratProgramTest extends TestCase
{
    use DatabaseTransactions;

    private static ?string $hash = null;

    private function peran(string $nama): Peran
    {
        return Peran::firstOrCreate(['nama_peran' => $nama]);
    }

    private function bidang(string $nama): Bidang
    {
        return Bidang::firstOrCreate(['nama_bidang' => $nama]);
    }

    private function akun(string $namaPeran, ?Bidang $bidang = null): Pengguna
    {
        self::$hash ??= Hash::make('Rahasia#123');

        $akun = new Pengguna();
        $akun->nama_lengkap = 'Uji Tautan ' . $namaPeran;
        $akun->nama_pengguna = 'uji_tautan_' . uniqid();
        $akun->kata_sandi_hash = self::$hash;
        $akun->status = 'aktif';
        $akun->perlu_ganti_kata_sandi = false;
        $akun->id_peran = $this->peran($namaPeran)->id_peran;
        $akun->id_bidang = $bidang?->id_bidang;
        $akun->save();

        return $akun;
    }

    private function admin(): Pengguna
    {
        return $this->akun('Admin');
    }

    private function sekretariat(): Pengguna
    {
        return $this->akun('Anggota Bidang', $this->bidang('Sekretariat'));
    }

    private function program(Pengguna $pembuat, array $override = []): int
    {
        return (int) DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang'       => $pembuat->id_bidang ?? $this->bidang('Sekretariat')->id_bidang,
            'nama_program'    => 'Program Uji ' . uniqid(),
            'tujuan'          => 'Tujuan program pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelaksanaan kegiatan',
            'tanggal_mulai'   => '2032-01-10',
            'tanggal_selesai' => '2032-01-11',
            'tempat'          => 'Jakarta',
            'anggaran'        => 1000000,
            'keterangan'      => 'Data pengujian',
            'status'          => 'Diajukan',
            'dibuat_oleh'     => $pembuat->id_pengguna,
            'tanggal_persetujuan' => null,
            'disetujui_oleh'  => null,
            'catatan_revisi'  => null,
            'dihapus_pada'    => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], $override), 'id_program_kerja');
    }

    private function surat(Pengguna $pencatat, ?int $idProgram = null): int
    {
        return (int) DB::table('surat_masuk')->insertGetId([
            'nomor_agenda'     => 'UJI-' . uniqid(),
            'nomor_surat'      => 'SURAT-UJI-' . uniqid(),
            'asal_surat'       => 'Instansi Pengujian',
            'tanggal_surat'    => '2032-01-10',
            'tanggal_diterima' => '2032-01-11',
            'lampiran'         => '-',
            'perihal'          => 'Surat untuk pengujian tautan',
            'dibuat_oleh'      => $pencatat->id_pengguna,
            'id_program_kerja' => $idProgram,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_surat_masuk');
    }

    public function test_admin_dapat_melihat_pilihan_program_kerja(): void
    {
        $admin = $this->admin();
        $idProgram = $this->program($admin);

        $this->actingAs($admin)
            ->getJson(route('api.tautan-surat-program.pilihan'))
            ->assertOk()
            ->assertJsonFragment([
                'id_program_kerja' => $idProgram,
                'nama_bidang' => 'Sekretariat',
            ]);
    }

    public function test_program_kerja_yang_dihapus_lunak_tidak_muncul_di_pilihan(): void
    {
        $admin = $this->admin();

        $aktif = $this->program($admin, [
            'nama_program' => 'Program Aktif Uji',
        ]);

        $terhapus = $this->program($admin, [
            'nama_program' => 'Program Terhapus Uji',
            'dihapus_pada' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('api.tautan-surat-program.pilihan'))
            ->assertOk();

        $response->assertJsonFragment([
            'id_program_kerja' => $aktif,
            'nama_program' => 'Program Aktif Uji',
        ]);

        $response->assertJsonMissing([
            'id_program_kerja' => $terhapus,
            'nama_program' => 'Program Terhapus Uji',
        ]);
    }

    public function test_sekretariat_dapat_melihat_surat_yang_terkait_program(): void
    {
        $sekretariat = $this->sekretariat();
        $program = $this->program($sekretariat);
        $surat = $this->surat($sekretariat, $program);

        $this->actingAs($sekretariat)
            ->getJson(route('api.tautan-surat-program.terkait', [
                'idProgram' => $program,
            ]))
            ->assertOk()
            ->assertJsonFragment([
                'id_surat_masuk' => $surat,
                'perihal' => 'Surat untuk pengujian tautan',
            ]);
    }

    public function test_surat_lama_tetap_dapat_dilihat_meskipun_program_dihapus_lunak(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin, $program);

        DB::table('program_kerja')
            ->where('id_program_kerja', $program)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($admin)
            ->getJson(route('api.tautan-surat-program.terkait', [
                'idProgram' => $program,
            ]))
            ->assertOk()
            ->assertJsonFragment([
                'id_surat_masuk' => $surat,
            ]);
    }

    public function test_admin_berhasil_menautkan_surat_ke_program_kerja(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin);

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => $surat,
            ]), [
                'id_program_kerja' => $program,
            ])
            ->assertOk()
            ->assertJson([
                'id_surat_masuk' => $surat,
                'id_program_kerja' => $program,
            ]);

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk' => $surat,
            'id_program_kerja' => $program,
        ]);
    }

    public function test_program_yang_dihapus_lunak_tidak_dapat_menerima_tautan_baru(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin, [
            'dihapus_pada' => now(),
        ]);
        $surat = $this->surat($admin);

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => $surat,
            ]), [
                'id_program_kerja' => $program,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_program_kerja');

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk' => $surat,
            'id_program_kerja' => null,
        ]);
    }

    public function test_tautan_surat_dapat_diganti_ke_program_lain(): void
    {
        $admin = $this->admin();
        $programLama = $this->program($admin);
        $programBaru = $this->program($admin);
        $surat = $this->surat($admin, $programLama);

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => $surat,
            ]), [
                'id_program_kerja' => $programBaru,
            ])
            ->assertOk()
            ->assertJson([
                'id_surat_masuk' => $surat,
                'id_program_kerja' => $programBaru,
            ]);

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk' => $surat,
            'id_program_kerja' => $programBaru,
        ]);
    }

    public function test_tautan_surat_dapat_dilepas_tanpa_menghapus_surat(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin, $program);

        $this->actingAs($admin)
            ->deleteJson(route('api.tautan-surat-program.lepas', [
                'id' => $surat,
            ]))
            ->assertOk()
            ->assertJson([
                'id_surat_masuk' => $surat,
                'id_program_kerja' => null,
            ]);

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk' => $surat,
            'id_program_kerja' => null,
        ]);
    }

    public function test_tautan_menolak_id_program_yang_tidak_valid(): void
    {
        $admin = $this->admin();
        $surat = $this->surat($admin);

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => $surat,
            ]), [
                'id_program_kerja' => 'bukan-angka',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_program_kerja');
    }

    public function test_tautan_menolak_program_yang_tidak_ditemukan(): void
    {
        $admin = $this->admin();
        $surat = $this->surat($admin);

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => $surat,
            ]), [
                'id_program_kerja' => 999999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_program_kerja');
    }

    public function test_tautan_menolak_surat_yang_tidak_ditemukan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->putJson(route('api.tautan-surat-program.tautkan', [
                'id' => 999999999,
            ]), [
                'id_program_kerja' => 1,
            ])
            ->assertNotFound();
    }

    public function test_anggota_bidang_selain_sekretariat_tidak_dapat_mengakses_tautan_surat(): void
    {
        $akun = $this->akun(
            'Anggota Bidang',
            $this->bidang('Pendidikan')
        );

        $this->actingAs($akun)
            ->getJson(route('api.tautan-surat-program.pilihan'))
            ->assertForbidden();
    }

    public function test_sekretariat_tidak_dapat_melihat_pilihan_program_kerja(): void
    {
        $this->actingAs($this->sekretariat())
            ->getJson(route('api.tautan-surat-program.pilihan'))
            ->assertForbidden();
    }

    public function test_sekretariat_tidak_dapat_menautkan_surat_ke_program_kerja(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin);

        $this->actingAs($this->sekretariat())
            ->putJson(route('api.tautan-surat-program.tautkan', ['id' => $surat]), [
                'id_program_kerja' => $program,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk'   => $surat,
            'id_program_kerja' => null,
        ]);
    }

    public function test_sekretariat_tidak_dapat_melepas_tautan_surat(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin, $program);

        $this->actingAs($this->sekretariat())
            ->deleteJson(route('api.tautan-surat-program.lepas', ['id' => $surat]))
            ->assertForbidden();

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk'   => $surat,
            'id_program_kerja' => $program,
        ]);
    }

    public function test_tanpa_sesi_tidak_dapat_menautkan_surat(): void
    {
        $admin = $this->admin();
        $program = $this->program($admin);
        $surat = $this->surat($admin);

        $this->putJson(route('api.tautan-surat-program.tautkan', ['id' => $surat]), [
            'id_program_kerja' => $program,
        ])->assertUnauthorized();

        $this->assertDatabaseHas('surat_masuk', [
            'id_surat_masuk'   => $surat,
            'id_program_kerja' => null,
        ]);
    }
}
