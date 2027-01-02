<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusBidangTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    public function test_admin_menghapus_bidang_yang_tidak_dipakai(): void
    {
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $id = $this->bidang('Bidang Kosong');

        $this->actingAs($admin)
            ->delete(route('admin.bidang.destroy', $id))
            ->assertRedirect(route('admin.bidang.index'))
            ->assertSessionHas('sukses', 'Bidang Bidang Kosong berhasil dihapus.');

        $this->assertDatabaseMissing('bidang', ['id_bidang' => $id]);
    }

    public function test_bidang_wajib_tidak_bisa_dihapus(): void
    {
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));

        foreach (['Sekretariat', 'Bendahara'] as $nama) {
            $id = $this->bidang($nama);

            $this->actingAs($admin)
                ->delete(route('admin.bidang.destroy', $id))
                ->assertSessionHas('galat', "Bidang {$nama} wajib ada di sistem dan tidak bisa dihapus.");

            $this->assertDatabaseHas('bidang', ['id_bidang' => $id]);
        }
    }

    public function test_bidang_yang_masih_dipakai_ditolak_dengan_alasan(): void
    {
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $id = $this->bidang('Bidang Dipakai');
        $this->program($id, $admin->id_pengguna, 'Program Lama', 'Diajukan', true);

        $this->actingAs($admin)
            ->delete(route('admin.bidang.destroy', $id))
            ->assertSessionHas('galat', 'Bidang Bidang Dipakai tidak bisa dihapus karena masih dipakai oleh: program kerja.');

        $this->assertDatabaseHas('bidang', ['id_bidang' => $id]);
    }

    public function test_selain_admin_tidak_bisa_menghapus(): void
    {
        $id = $this->bidang('Bidang Kosong');
        $akun = $this->akun('Anggota Bidang', $this->bidang('Ekonomi'));

        $this->actingAs($akun)->delete(route('admin.bidang.destroy', $id))->assertForbidden();

        $this->assertDatabaseHas('bidang', ['id_bidang' => $id]);
    }
}
