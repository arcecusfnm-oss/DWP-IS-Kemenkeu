<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PengembalianProgramUntukRevisiTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $namaPeran): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji '.$namaPeran,
            'nama_pengguna' => 'uji_revisi_'.uniqid(),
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
        ?string $catatan = null,
        ?string $dihapusPada = null,
        ?string $tanggalPersetujuan = null,
        ?int $disetujuiOleh = null
    ): int {
        $idBidang = DB::table('bidang')->value('id_bidang');

        if (! $idBidang) {
            $idBidang = DB::table('bidang')->insertGetId([
                'nama_bidang' => 'Bidang Uji Revisi '.uniqid(),
            ]);
        }

        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji Revisi '.uniqid(),
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2031-01-10',
            'tanggal_selesai' => '2031-01-12',
            'tempat' => 'Kantor',
            'anggaran' => 1000000,
            'keterangan' => null,
            'status' => $status,
            'catatan_revisi' => $catatan,
            'tanggal_persetujuan' => $tanggalPersetujuan,
            'disetujui_oleh' => $disetujuiOleh,
            'dibuat_oleh' => $pembuat->id_pengguna,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

        public function test_tombol_revisi_hanya_muncul_pada_antrean_program_diajukan(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $nama = DB::table('program_kerja')->where('id_program_kerja', $id)->value('nama_program');
        $this->buatProgram($admin, 'Disetujui');

        $this->actingAs($admin)->get(route('admin.program-kerja.diajukan'))
            ->assertOk()
            ->assertSee('class="rv-buka" data-nama="' . $nama . '"', false);

        $this->actingAs($admin)->get(route('admin.program-kerja.index'))
            ->assertOk()
            ->assertDontSee('class="rv-buka"', false);
    }

    public function test_catatan_revisi_tampil_di_halaman_bidang_pemilik_dan_di_escape(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $idBidang = DB::table('program_kerja')->where('id_program_kerja', $id)->value('id_bidang');

        $pimpinan = $this->akun('Pimpinan Bidang');
        DB::table('pengguna')->where('id_pengguna', $pimpinan->id_pengguna)->update(['id_bidang' => $idBidang]);
        $pimpinan->refresh();

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => '<script>alert(1)</script> Mohon lengkapi anggaran',
            ])
            ->assertOk();

        $this->actingAs($pimpinan)->get(route('program-kerja.bidang-saya'))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Mohon lengkapi anggaran')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    // ===== CSRF (AC 8) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_revisi_tanpa_token_csrf_ditolak(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->post(route('admin.program-kerja.revisi', $id), ['catatan_revisi' => 'Mohon lengkapi'])
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Diajukan']);
    }

    public function test_revisi_dengan_token_csrf_salah_ditolak(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->post(route('admin.program-kerja.revisi', $id), ['catatan_revisi' => 'Mohon lengkapi'])
            ->assertStatus(419);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Diajukan']);
    }

    public function test_revisi_dengan_token_csrf_benar_diterima(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->post(route('admin.program-kerja.revisi', $id), ['catatan_revisi' => 'Mohon lengkapi'])
            ->assertRedirect(route('admin.program-kerja.index'));

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Perlu Revisi']);
    }

    public function test_admin_dapat_mengembalikan_program_dan_menyimpan_catatan_revisi(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Mohon lengkapi rincian anggaran.',
            ])
            ->assertOk()
            ->assertJson([
                'id_program_kerja' => $id,
                'status' => 'Perlu Revisi',
            ]);

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Perlu Revisi',
            'catatan_revisi' => 'Mohon lengkapi rincian anggaran.',
        ]);
    }

    public function test_catatan_revisi_dipangkas_dari_spasi_awal_dan_akhir(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => '  Perbaiki tujuan program  ',
            ])
            ->assertOk();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'catatan_revisi' => 'Perbaiki tujuan program',
        ]);
    }

    public function test_catatan_revisi_maksimal_seribu_karakter(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);
        $catatan = str_repeat('A', 1000);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => $catatan,
            ])
            ->assertOk();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'catatan_revisi' => $catatan,
            'status' => 'Perlu Revisi',
        ]);
    }

    public function test_catatan_revisi_lebih_dari_seribu_karakter_ditolak(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => str_repeat('A', 1001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_revisi');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Diajukan',
            'catatan_revisi' => null,
        ]);
    }

    public function test_catatan_revisi_wajib_diisi(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_revisi');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Diajukan',
        ]);
    }

    public function test_catatan_revisi_tidak_boleh_hanya_berisi_spasi(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => '   ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_revisi');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Diajukan',
            'catatan_revisi' => null,
        ]);
    }

    public function test_program_yang_sudah_disetujui_tidak_dapat_dikembalikan(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram(
            $admin,
            'Disetujui',
            null,
            null,
            '2030-01-01 10:00:00',
            $admin->id_pengguna
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Mohon perbaiki.',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Disetujui',
            'tanggal_persetujuan' => '2030-01-01 10:00:00',
            'disetujui_oleh' => $admin->id_pengguna,
        ]);
    }

    public function test_program_yang_sudah_perlu_revisi_tidak_dapat_dikembalikan_lagi(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin, 'Perlu Revisi', 'Catatan sebelumnya');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Catatan baru.',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Perlu Revisi',
            'catatan_revisi' => 'Catatan sebelumnya',
        ]);
    }

    public function test_program_yang_sudah_dihapus_tidak_dapat_dikembalikan(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin, 'Diajukan', null, now()->toDateTimeString());

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Mohon perbaiki.',
            ])
            ->assertNotFound();
    }

    public function test_program_yang_tidak_ditemukan_menghasilkan_not_found(): void
    {
        $admin = $this->akun('Admin');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', 999999999), [
                'catatan_revisi' => 'Mohon perbaiki.',
            ])
            ->assertNotFound();
    }

    public function test_pengembalian_mengosongkan_data_persetujuan_sebelumnya(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram(
            $admin,
            'Diajukan',
            null,
            null,
            '2030-01-01 10:00:00',
            $admin->id_pengguna
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Perbaiki dokumen pendukung.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $id,
            'status' => 'Perlu Revisi',
            'catatan_revisi' => 'Perbaiki dokumen pendukung.',
            'tanggal_persetujuan' => null,
            'disetujui_oleh' => null,
        ]);
    }

    public function test_pengembalian_program_dicatat_di_log(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->with('Program kerja dikembalikan untuk revisi', \Mockery::type('array'));

        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), [
                'catatan_revisi' => 'Mohon lengkapi dokumen.',
            ])
            ->assertOk();
    }

    public function test_role_selain_admin_tidak_dapat_mengembalikan_program(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        foreach ([
            'Penasihat',
            'Penanggung Jawab',
            'Pimpinan Bidang',
            'Anggota Bidang',
            'Sekretariat',
            'Bendahara',
        ] as $namaPeran) {
            $akun = $this->akun($namaPeran);

            $this->actingAs($akun)
                ->postJson(route('admin.program-kerja.revisi', $id), [
                    'catatan_revisi' => 'Mohon perbaiki.',
                ])
                ->assertForbidden();
        }
    }

    public function test_pengguna_tanpa_sesi_tidak_dapat_mengembalikan_program(): void
    {
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($admin);

        $this->app['auth']->forgetGuards();

        $this->postJson(route('admin.program-kerja.revisi', $id), [
            'catatan_revisi' => 'Mohon perbaiki.',
        ])->assertUnauthorized();
    }
}
