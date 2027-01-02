<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Jabatan Ketua dan Wakil Ketua DWP diatur lewat Kelola Akun.
 * Jabatan dan bidang yang sudah terisi tidak bisa dipilih lagi.
 */
class JabatanDwpAkunTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Ekonomi', 'Pendidikan', 'Sekretariat'] as $nama) {
            Bidang::firstOrCreate(['nama_bidang' => $nama]);
        }

        foreach ([['Ketua DWP', 'ketua', 1], ['Wakil Ketua I', 'wakil_ketua', 1], ['Wakil Ketua II', 'wakil_ketua', 2]] as [$nama, $jenis, $urutan]) {
            DB::table('jabatan_dwp')->insert([
                'nama_jabatan' => $nama, 'jenis' => $jenis, 'urutan' => $urutan,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->admin = Pengguna::create([
            'nama_lengkap' => 'Admin Uji', 'nama_pengguna' => 'admin_uji',
            'kata_sandi_hash' => 'Rahasia#12345', 'status' => 'aktif', 'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::firstOrCreate(['nama_peran' => 'Admin'])->id_peran,
        ]);
    }

    private function data(string $username, string $peran, array $tambahan = []): array
    {
        return $tambahan + [
            'nama' => 'Bu ' . ucfirst($username), 'username' => $username,
            'peran' => $peran, 'password' => 'Rahasia#12345',
        ];
    }

    private function buat(string $username, string $peran, array $tambahan = [])
    {
        return $this->actingAs($this->admin)
            ->post(route('admin.akun.store'), $this->data($username, $peran, $tambahan));
    }

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('nama_pengguna', $username)->firstOrFail();
    }

    private function jabatan(string $nama): int
    {
        return (int) DB::table('jabatan_dwp')->where('nama_jabatan', $nama)->value('id_jabatan');
    }

    private function pemegang(string $nama): ?int
    {
        $id = DB::table('jabatan_dwp')->where('nama_jabatan', $nama)->value('id_pengguna');

        return $id === null ? null : (int) $id;
    }

    private function buatWakil(string $username, string $jabatan, array $bidang)
    {
        return $this->buat($username, 'Penanggung Jawab', ['bidang' => $bidang, 'jabatan' => $this->jabatan($jabatan)]);
    }

    public function test_akun_penanggung_jawab_memegang_wakil_ketua_yang_dipilih(): void
    {
        $this->buatWakil('wakil', 'Wakil Ketua II', ['Ekonomi'])->assertSessionHasNoErrors();

        $this->assertSame($this->akun('wakil')->id_pengguna, $this->pemegang('Wakil Ketua II'));
        $this->assertNull($this->pemegang('Wakil Ketua I'));
    }

    public function test_penanggung_jawab_wajib_memilih_wakil_ketua(): void
    {
        $this->buat('tanpa', 'Penanggung Jawab', ['bidang' => ['Ekonomi']])
            ->assertSessionHasErrors('jabatan');

        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'tanpa']);
    }

    public function test_wakil_ketua_yang_sudah_terisi_ditolak(): void
    {
        $this->buatWakil('pertama', 'Wakil Ketua I', ['Ekonomi']);

        $this->buatWakil('kedua', 'Wakil Ketua I', ['Pendidikan'])->assertSessionHasErrors('jabatan');

        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'kedua']);
    }

    public function test_bidang_penanggung_jawab_yang_sudah_terisi_ditolak(): void
    {
        $this->buatWakil('pertama', 'Wakil Ketua I', ['Ekonomi', 'Sekretariat']);

        $this->buatWakil('kedua', 'Wakil Ketua II', ['Sekretariat'])->assertSessionHasErrors('bidang.0');

        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'kedua']);
    }

    public function test_formulir_menandai_pilihan_yang_sudah_terisi(): void
    {
        $this->buatWakil('pertama', 'Wakil Ketua I', ['Ekonomi']);
        $this->buat('ketua', 'Ketua DWP');

        $this->actingAs($this->admin)
            ->get(route('admin.akun.create'))
            ->assertOk()
            ->assertSee('Wakil Ketua I (sudah terisi: Bu Pertama)')
            ->assertSee('Ketua DWP (sudah terisi)');
    }

    public function test_formulir_otomatis_memilih_wakil_ketua_kosong_pertama(): void
    {
        $this->buatWakil('pertama', 'Wakil Ketua I', ['Ekonomi']);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.akun.create'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="' . $this->jabatan('Wakil Ketua II') . '"\s+selected/', $html);
    }

    public function test_ketua_dwp_hanya_satu_akun_dan_tanpa_bidang(): void
    {
        $this->buat('ketua', 'Ketua DWP')->assertSessionHasNoErrors();
        $this->buat('ketua_dua', 'Ketua DWP')->assertSessionHasErrors('peran');

        $this->assertSame($this->akun('ketua')->id_pengguna, $this->pemegang('Ketua DWP'));
        $this->assertNull($this->akun('ketua')->id_bidang);
        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'ketua_dua']);
    }

    public function test_edit_akun_bisa_pindah_wakil_ketua(): void
    {
        $this->buatWakil('wakil', 'Wakil Ketua I', ['Ekonomi']);
        $id = $this->akun('wakil')->id_pengguna;

        $this->actingAs($this->admin)
            ->put(route('admin.akun.update', $id), [
                'nama' => 'Bu Wakil', 'username' => 'wakil',
                'bidang' => ['Ekonomi'], 'jabatan' => $this->jabatan('Wakil Ketua II'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->pemegang('Wakil Ketua I'));
        $this->assertSame($id, $this->pemegang('Wakil Ketua II'));
    }

    public function test_ubah_peran_dan_hapus_akun_melepas_jabatan(): void
    {
        $this->buatWakil('satu', 'Wakil Ketua I', ['Ekonomi']);
        $this->buatWakil('dua', 'Wakil Ketua II', ['Pendidikan']);

        $this->actingAs($this->admin)
            ->put(route('admin.akun.peran.update', $this->akun('satu')->id_pengguna), ['peran' => 'Anggota Bidang'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->delete(route('admin.akun.destroy', $this->akun('dua')->id_pengguna));

        $this->assertNull($this->pemegang('Wakil Ketua I'));
        $this->assertNull($this->pemegang('Wakil Ketua II'));
    }

    public function test_ubah_peran_menjadi_penanggung_jawab_memakai_jabatan_yang_dipilih(): void
    {
        $this->buat('anggota', 'Anggota Bidang', ['bidang' => ['Ekonomi']]);
        $id = $this->akun('anggota')->id_pengguna;

        $this->actingAs($this->admin)
            ->put(route('admin.akun.peran.update', $id), [
                'peran' => 'Penanggung Jawab', 'jabatan' => $this->jabatan('Wakil Ketua I'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($id, $this->pemegang('Wakil Ketua I'));
    }
}
