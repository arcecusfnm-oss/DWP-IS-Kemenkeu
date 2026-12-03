<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SetujuiProgramKerjaTest extends TestCase
{
    use DatabaseTransactions;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji103_' . Str::lower(Str::random(8));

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

    private function buatProgram(
        int $idBidang,
        int $pembuat,
        string $nama,
        string $status = 'Diajukan'
    ): int {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelatihan',
            'tanggal_mulai' => '2099-01-01',
            'tanggal_selesai' => '2099-01-10',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 1000000,
            'status' => $status,
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------
    // Antrean persetujuan
    // ---------------------------------------------------------------

    public function test_antrean_hanya_menampilkan_program_diajukan_dari_semua_bidang(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidangA = $this->buatBidang('Bidang Antrean A');
        $bidangB = $this->buatBidang('Bidang Antrean B');
        $tag = Str::random(8);

        $this->buatProgram($bidangA, $admin->id_pengguna, "Program Diajukan A $tag");
        $this->buatProgram($bidangB, $admin->id_pengguna, "Program Diajukan B $tag");
        $this->buatProgram($bidangA, $admin->id_pengguna, "Program Disetujui $tag", 'Disetujui');
        $this->buatProgram($bidangB, $admin->id_pengguna, "Program Revisi $tag", 'Perlu Revisi');

        $this->actingAs($admin)
            ->get(route('admin.program-kerja.diajukan'))
            ->assertOk()
            ->assertSee("Program Diajukan A $tag")
            ->assertSee("Program Diajukan B $tag")
            ->assertDontSee("Program Disetujui $tag")
            ->assertDontSee("Program Revisi $tag");
    }

    public function test_antrean_json_selalu_memfilter_status_diajukan(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang('Bidang JSON Antrean');
        $tag = Str::random(8);

        $this->buatProgram($bidang, $admin->id_pengguna, "JSON Diajukan $tag");
        $this->buatProgram($bidang, $admin->id_pengguna, "JSON Disetujui $tag", 'Disetujui');

        $this->actingAs($admin)
            ->getJson(route('admin.program-kerja.diajukan', ['status' => 'Disetujui']))
            ->assertOk()
            ->assertJsonPath('status', 'Diajukan')
            ->assertJsonPath('total', 1)
            ->assertJsonFragment(['nama_program' => "JSON Diajukan $tag"])
            ->assertJsonMissing(['nama_program' => "JSON Disetujui $tag"]);
    }

    public function test_hanya_admin_bisa_membuka_antrean(): void
    {
        $this->actingAs($this->buatPengguna('Penasihat'))
            ->get(route('admin.program-kerja.diajukan'))
            ->assertForbidden();

        $this->actingAs($this->buatPengguna('Anggota Bidang'))
            ->getJson(route('admin.program-kerja.diajukan'))
            ->assertForbidden();
    }

    public function test_tanpa_sesi_tidak_bisa_membuka_antrean(): void
    {
        $this->getJson(route('admin.program-kerja.diajukan'))
            ->assertUnauthorized();

        $this->get(route('admin.program-kerja.diajukan'))
            ->assertRedirect();

        $this->assertGuest();
    }

    // ---------------------------------------------------------------
    // Persetujuan program kerja
    // ---------------------------------------------------------------

    public function test_admin_bisa_menyetujui_program_dan_penyetuju_dicatat(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang('Bidang Persetujuan');
        $idProgram = $this->buatProgram(
            $bidang,
            $admin->id_pengguna,
            'Program Uji Persetujuan ' . Str::random(8)
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $idProgram))
            ->assertOk()
            ->assertJsonPath('status', 'Disetujui')
            ->assertJsonPath('id_program_kerja', $idProgram)
            ->assertJsonPath('disetujui_oleh', $admin->id_pengguna);

        $program = DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->first();

        $this->assertSame('Disetujui', $program->status);
        $this->assertSame($admin->id_pengguna, (int) $program->disetujui_oleh);
        $this->assertNotNull($program->tanggal_persetujuan);
    }

    public function test_program_yang_bukan_diajukan_tidak_bisa_disetujui(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang('Bidang Status Tidak Valid');
        $idProgram = $this->buatProgram(
            $bidang,
            $admin->id_pengguna,
            'Program Sudah Disetujui ' . Str::random(8),
            'Disetujui'
        );

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $idProgram))
            ->assertStatus(422)
            ->assertJsonPath('status', 'Disetujui');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'status' => 'Disetujui',
            'disetujui_oleh' => null,
            'tanggal_persetujuan' => null,
        ]);
    }

    public function test_program_tidak_ditemukan_mendapat_404(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', 99999999))
            ->assertNotFound();
    }

    public function test_program_yang_sudah_dihapus_tidak_bisa_disetujui(): void
    {
        $admin = $this->buatPengguna('Admin');
        $bidang = $this->buatBidang('Bidang Program Hapus');
        $idProgram = $this->buatProgram(
            $bidang,
            $admin->id_pengguna,
            'Program Terhapus ' . Str::random(8)
        );

        DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->update(['dihapus_pada' => now()]);

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.setujui', $idProgram))
            ->assertNotFound();
    }

    public function test_hanya_admin_bisa_menyetujui_program(): void
    {
        $admin = $this->buatPengguna('Admin');
        $penasihat = $this->buatPengguna('Penasihat');
        $bidang = $this->buatBidang('Bidang Akses Setujui');
        $idProgram = $this->buatProgram(
            $bidang,
            $admin->id_pengguna,
            'Program Uji Akses ' . Str::random(8)
        );

        $this->actingAs($penasihat)
            ->postJson(route('admin.program-kerja.setujui', $idProgram))
            ->assertForbidden();

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'status' => 'Diajukan',
            'disetujui_oleh' => null,
        ]);
    }
}
