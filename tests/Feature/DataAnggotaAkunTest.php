<?php

namespace Tests\Feature;

use App\Support\DataAnggotaAkun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataAnggotaAkunTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    public function test_akun_bidang_dan_bendahara_yang_dibuat_admin_langsung_punya_data_anggota(): void
    {
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $this->bidang('Ekonomi');
        $this->bidang('Bendahara');

        foreach (['Anggota Bidang' => 'Ekonomi', 'Bendahara' => 'Bendahara'] as $peran => $namaBidang) {
            $username = 'uji.' . strtolower(strtok($peran, ' '));

            $this->actingAs($admin)->post(route('admin.akun.store'), [
                'nama'     => 'Orang ' . $namaBidang,
                'username' => $username,
                'peran'    => $peran,
                'bidang'   => [$namaBidang],
                'password' => 'Rahasia123!',
            ])->assertSessionHasNoErrors();

            $idAkun = DB::table('pengguna')->where('nama_pengguna', $username)->value('id_pengguna');

            $this->assertDatabaseHas('anggota', [
                'id_pengguna' => $idAkun,
                'id_bidang'   => $this->bidang($namaBidang),
            ]);
        }
    }

    public function test_data_anggota_bernama_sama_disambungkan_bukan_digandakan(): void
    {
        $bidang = $this->bidang('Ekonomi');
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $idAnggota = DB::table('anggota')->insertGetId([
            'nama_lengkap' => 'Sri Wahyuni', 'id_bidang' => $bidang,
            'status' => 'aktif', 'dibuat_oleh' => $admin->id_pengguna,
        ], 'id_anggota');
        $akun = $this->akun('Pimpinan Bidang', $bidang, 'sri  wahyuni');

        DataAnggotaAkun::pastikan($akun->id_pengguna, $admin->id_pengguna);
        DataAnggotaAkun::pastikan($akun->id_pengguna, $admin->id_pengguna);

        $this->assertDatabaseCount('anggota', 1);
        $this->assertDatabaseHas('anggota', ['id_anggota' => $idAnggota, 'id_pengguna' => $akun->id_pengguna]);
    }

    public function test_tambah_anggota_melengkapi_data_otomatis_tanpa_baris_kedua(): void
    {
        $bidang = $this->bidang('Ekonomi');
        $admin = $this->akun('Admin', $this->bidang('Sekretariat'));
        $akun = $this->akun('Anggota Bidang', $bidang, 'Dewi Lestari');
        DataAnggotaAkun::pastikan($akun->id_pengguna, $admin->id_pengguna);

        $this->actingAs($admin)->post(route('admin.anggota.store'), [
            'id_pengguna'   => $akun->id_pengguna,
            'nama'          => $akun->nama_lengkap,
            'id_bidang'     => $bidang,
            'nomor_telepon' => '08112233445',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('anggota', 1);
        $this->assertDatabaseHas('anggota', [
            'id_pengguna' => $akun->id_pengguna,
            'nomor_telepon' => '08112233445',
        ]);
    }
}
