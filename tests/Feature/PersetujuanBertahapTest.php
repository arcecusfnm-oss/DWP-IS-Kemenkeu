<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Persetujuan program kerja: Verifikasi Admin, Ketua Bidang, Wakil Ketua, lalu Ketua DWP. */
class PersetujuanBertahapTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    private function siapkan(): array
    {
        $bidang = $this->bidang('Ekonomi');
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $anggota = $this->akun('Anggota Bidang', $bidang);
        $ketua = $this->akun('Pimpinan Bidang', $bidang);
        $id = $this->program($bidang, $anggota->id_pengguna, 'Program Bertahap');

        return [$admin, $anggota, $ketua, $id, $bidang];
    }

    private function setujui($admin, int $id)
    {
        return $this->actingAs($admin)->postJson(route('admin.program-kerja.setujui', $id));
    }

    private function revisi($admin, int $id, string $catatan)
    {
        return $this->actingAs($admin)->postJson(route('admin.program-kerja.revisi', $id), ['catatan_revisi' => $catatan]);
    }

    public function test_status_disetujui_hanya_setelah_tahap_keempat(): void
    {
        [$admin, $anggota, , $id] = $this->siapkan();

        $this->actingAs($anggota)->get(route('program-kerja.bidang-saya'))
            ->assertSee('0 dari 4 disetujui, menunggu Verifikasi Admin');

        foreach ([1, 2, 3] as $tahap) {
            $this->setujui($admin, $id)->assertOk()->assertJson(['status' => 'Diajukan', 'tahap' => $tahap]);
        }

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Diajukan', 'disetujui_oleh' => null]);
        $this->actingAs($anggota)->get(route('program-kerja.bidang-saya'))
            ->assertSee('3 dari 4 disetujui, menunggu Ketua DWP');

        $this->setujui($admin, $id)->assertOk()->assertJson(['status' => 'Disetujui']);

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Disetujui', 'disetujui_oleh' => $admin->id_pengguna]);
        $this->assertSame(4, DB::table('persetujuan_program_kerja')->where('id_program_kerja', $id)->count());
    }

    public function test_kirim_ulang_tahap_yang_sama_tidak_mencatat_dua_tahap(): void
    {
        [$admin, , , $id] = $this->siapkan();

        $this->actingAs($admin)->postJson(route('admin.program-kerja.setujui', $id), ['tahap' => 1])->assertOk();
        $this->actingAs($admin)->postJson(route('admin.program-kerja.setujui', $id), ['tahap' => 1])->assertUnprocessable();

        $this->assertSame(1, DB::table('persetujuan_program_kerja')->where('id_program_kerja', $id)->count());
    }

    public function test_revisi_mengulang_dari_awal_dan_catatan_tersimpan_di_riwayat(): void
    {
        [$admin, , , $id] = $this->siapkan();

        $this->setujui($admin, $id)->assertOk();
        $this->setujui($admin, $id)->assertOk();
        $this->revisi($admin, $id, 'Lengkapi anggaran')->assertOk();

        $this->assertSame(0, DB::table('persetujuan_program_kerja')->where('id_program_kerja', $id)->count());
        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Perlu Revisi']);
        $this->assertDatabaseHas('riwayat_persetujuan_program_kerja', [
            'id_program_kerja' => $id, 'jenis' => 'revisi', 'tahap' => 3, 'catatan' => 'Lengkapi anggaran',
        ]);
    }

    public function test_ketua_bidang_menanggapi_dan_mengajukan_lagi_tanpa_mengubah_isi(): void
    {
        [$admin, $anggota, $ketua, $id] = $this->siapkan();
        $this->revisi($admin, $id, 'Anggaran terlalu besar')->assertOk();

        $this->actingAs($anggota)->post(route('program-kerja.tanggapan', $id), ['tanggapan' => 'x'])->assertForbidden();

        $this->actingAs($ketua)->get(route('program-kerja.persetujuan', $id))
            ->assertOk()
            ->assertSee('Anggaran terlalu besar')
            ->assertSee('Kirim tanggapan dan ajukan lagi');

        $this->actingAs($ketua)->post(route('program-kerja.tanggapan', $id), ['tanggapan' => 'Sudah sesuai harga pasar'])
            ->assertRedirect(route('program-kerja.persetujuan', $id));

        $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $id, 'status' => 'Diajukan']);
        $this->assertDatabaseHas('riwayat_persetujuan_program_kerja', [
            'id_program_kerja' => $id, 'jenis' => 'tanggapan', 'catatan' => 'Sudah sesuai harga pasar',
        ]);
    }

    public function test_tolak_bersifat_akhir(): void
    {
        [$admin, $anggota, , $id] = $this->siapkan();

        $this->actingAs($admin)->postJson(route('admin.program-kerja.tolak', $id), ['catatan_revisi' => ''])
            ->assertUnprocessable();
        $this->actingAs($admin)->postJson(route('admin.program-kerja.tolak', $id), ['catatan_revisi' => 'Di luar anggaran tahun ini'])
            ->assertOk()->assertJson(['status' => 'Ditolak']);

        $this->setujui($admin, $id)->assertUnprocessable();
        $this->actingAs($anggota)->get(route('program-kerja.edit', ['id' => $id]))->assertForbidden();
        $this->actingAs($anggota)->get(route('program-kerja.bidang-saya'))
            ->assertSee('Alasan ditolak:')
            ->assertSee('Di luar anggaran tahun ini');
        $this->assertDatabaseHas('riwayat_persetujuan_program_kerja', ['id_program_kerja' => $id, 'jenis' => 'tolak', 'tahap' => 1]);
    }

    public function test_riwayat_hanya_untuk_bidang_pemilik_dan_pemantau(): void
    {
        [$admin, , , $id] = $this->siapkan();
        $this->revisi($admin, $id, 'Catatan Rahasia Bidang')->assertOk();

        foreach (['Penasihat', 'Ketua DWP', 'Penanggung Jawab'] as $peran) {
            $this->actingAs($this->akun($peran))->get(route('program-kerja.persetujuan', $id))
                ->assertOk()
                ->assertSee('Catatan Rahasia Bidang');
        }

        $this->actingAs($this->akun('Anggota Bidang', $this->bidang('Pendidikan')))
            ->get(route('program-kerja.persetujuan', $id))
            ->assertForbidden();
    }
}
