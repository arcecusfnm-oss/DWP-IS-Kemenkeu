<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-120 (B-125): Pengujian fitur Program Kerja Sekretariat.
 * Fokus: otorisasi Sekretariat/Admin, daftar & total anggaran, tambah (store),
 * validasi input, ubah (update & ajukan ulang revisi), serta hapus lunak (destroy).
 */
class ProgramKerjaSekretariatTest extends TestCase
{
    use DatabaseTransactions;

    private function pastikanBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatBidangLain(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $username = 'uji120_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => $idBidang,
        ]);
    }

    private function payloadValid(array $override = []): array
    {
        return array_merge([
            'nama_program'    => 'Rapat Koordinasi Sekretariat',
            'tujuan'          => 'Menyelaraskan agenda organisasi',
            'sasaran_peserta' => 'Pengurus Inti',
            'metode'          => 'Luring',
            'tanggal_mulai'   => now()->format('Y') . '-03-01',
            'tanggal_selesai' => now()->format('Y') . '-03-02',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 2500000,
            'keterangan'      => 'Catatan opsional',
        ], $override);
    }

    public function test_tamu_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->get(route('program-kerja.sekretariat.index'))
            ->assertRedirect(route('login'));

        $this->post(route('program-kerja.sekretariat.store'), $this->payloadValid())
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_bidang_selain_sekretariat_ditolak_403(): void
    {
        $this->pastikanBidang('Sekretariat');
        $idEkonomi = $this->buatBidangLain('Ekonomi');
        $anggotaEkonomi = $this->buatPengguna('Anggota Bidang', $idEkonomi);

        $this->actingAs($anggotaEkonomi)
            ->get(route('program-kerja.sekretariat.index'))
            ->assertForbidden();

        $this->actingAs($anggotaEkonomi)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid())
            ->assertForbidden();
    }

    public function test_admin_dan_sekretariat_dapat_melihat_daftar_dan_total_anggaran(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        DB::table('program_kerja')->insert([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Sekretariat Uji',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Daring',
            'tanggal_mulai'   => now()->format('Y') . '-04-01',
            'tanggal_selesai' => now()->format('Y') . '-04-02',
            'tempat'          => 'Zoom',
            'anggaran'        => 1500000,
            'status'          => 'Diajukan',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.index'))
            ->assertOk()
            ->assertSee('Proker Sekretariat Uji');

        $this->actingAs($sekretariat)
            ->getJson(route('program-kerja.sekretariat.index'))
            ->assertOk()
            ->assertJsonPath('bidang', 'Sekretariat')
            ->assertJsonPath('totalAnggaran', 1500000);
    }

    /**
     * T-119: Pengujian form tambah Program Kerja Sekretariat.
     */
    public function test_admin_dapat_membuka_form_tambah_program_kerja_sekretariat(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertOk()
            ->assertSee('Tambah Program Kerja Sekretariat')
            ->assertSee('nama_program')
            ->assertSee('tujuan')
            ->assertSee('sasaran_peserta')
            ->assertSee('metode')
            ->assertSee('tanggal_mulai')
            ->assertSee('tanggal_selesai')
            ->assertSee('tempat')
            ->assertSee('anggaran')
            ->assertSee('keterangan')
            ->assertSee(route('program-kerja.sekretariat.store'));
    }

    public function test_anggota_sekretariat_dapat_membuka_form_tambah(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        $this->actingAs($sekretariat)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertOk()
            ->assertSee('Tambah Program Kerja Sekretariat');
    }

    public function test_pengguna_bidang_lain_tidak_dapat_membuka_form_tambah_sekretariat(): void
    {
        $this->pastikanBidang('Sekretariat');
        $idEkonomi = $this->buatBidangLain('Ekonomi');
        $anggotaEkonomi = $this->buatPengguna('Anggota Bidang', $idEkonomi);

        $this->actingAs($anggotaEkonomi)
            ->get(route('program-kerja.sekretariat.create'))
            ->assertForbidden();
    }

    public function test_tambah_program_kerja_sekretariat_berhasil(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $sekretariat = $this->buatPengguna('Anggota Bidang', $idSekretariat);

        $response = $this->actingAs($sekretariat)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program' => 'Arsip Digital Sekretariat',
            ]));

        $response->assertRedirect(route('program-kerja.sekretariat.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_kerja', [
            'id_bidang'    => $idSekretariat,
            'nama_program' => 'Arsip Digital Sekretariat',
            'status'       => 'Diajukan',
        ]);
    }

    public function test_validasi_input_tidak_valid_ditolak(): void
    {
        $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin)
            ->post(route('program-kerja.sekretariat.store'), $this->payloadValid([
                'nama_program'    => '',
                'tanggal_mulai'   => '2026-05-10',
                'tanggal_selesai' => '2026-05-01',
                'anggaran'        => -500,
            ]))
            ->assertSessionHasErrors(['nama_program', 'tanggal_selesai', 'anggaran']);
    }

    public function test_ubah_program_perlu_revisi_mengubah_status_menjadi_diajukan(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Awal',
            'tujuan'          => 'Tujuan awal',
            'sasaran_peserta' => 'Pengurus',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-06-01',
            'tanggal_selesai' => '2026-06-02',
            'tempat'          => 'Jakarta',
            'anggaran'        => 1000000,
            'status'          => 'Perlu Revisi',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $this->actingAs($admin)
            ->put(route('program-kerja.sekretariat.update', $idProgram), $this->payloadValid([
                'nama_program' => 'Proker Diperbaiki',
            ]))
            ->assertRedirect(route('program-kerja.sekretariat.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_kerja', [
            'id_program_kerja' => $idProgram,
            'nama_program'     => 'Proker Diperbaiki',
            'status'           => 'Diajukan',
        ]);
    }

    public function test_hapus_lunak_menolak_tanpa_konfirmasi_dan_status_disetujui(): void
    {
        $idSekretariat = $this->pastikanBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin');

        $idDisetujui = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Disetujui',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-07-01',
            'tanggal_selesai' => '2026-07-02',
            'tempat'          => 'Jakarta',
            'anggaran'        => 500000,
            'status'          => 'Disetujui',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $idDiajukan = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idSekretariat,
            'dibuat_oleh'     => $admin->id_pengguna,
            'nama_program'    => 'Proker Diajukan',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Luring',
            'tanggal_mulai'   => '2026-07-05',
            'tanggal_selesai' => '2026-07-06',
            'tempat'          => 'Jakarta',
            'anggaran'        => 500000,
            'status'          => 'Diajukan',
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDisetujui), ['konfirmasi' => true])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDiajukan), ['konfirmasi' => false])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson(route('program-kerja.sekretariat.destroy', $idDiajukan), ['konfirmasi' => true])
            ->assertOk();

        $this->assertNotNull(
            DB::table('program_kerja')->where('id_program_kerja', $idDiajukan)->value('dihapus_pada')
        );
    }
}