<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Tes T-009 (B-024). Self-contained: semua data dibuat di sini.
 * Penanggung jawab sistem = ANGGOTA aktif di bidang itu (id anggota),
 * bukan akun dan tanpa syarat peran akun.
 *
 * Kolom wajib tabel anggota: nama_lengkap, nomor_telepon, status, dibuat_oleh.
 */
class PenanggungJawabTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Bidang $bidangA;
    private Bidang $bidangB;
    private int $anggotaA1;   // anggota bidang A
    private int $anggotaA2;   // anggota bidang A
    private int $anggotaB1;   // anggota bidang B

    protected function setUp(): void
    {
        parent::setUp();

        $this->bidangA = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji A']);
        $this->bidangB = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji B']);

        $this->admin = $this->buatAkun('Admin', 'admin_uji', $this->bidangA->id_bidang);

        $this->anggotaA1 = $this->buatAnggota('Anggota A Satu', $this->bidangA->id_bidang);
        $this->anggotaA2 = $this->buatAnggota('Anggota A Dua', $this->bidangA->id_bidang);
        $this->anggotaB1 = $this->buatAnggota('Anggota B Satu', $this->bidangB->id_bidang);
    }

    private function buatAkun(string $peran, string $username, ?int $idBidang, string $status = 'aktif'): Pengguna
    {
        $p = Peran::firstOrCreate(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => ucfirst(str_replace('_', ' ', $username)),
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Rahasia#12345',
            'status'                 => $status,
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $p->id_peran,
            'id_bidang'              => $idBidang,
        ]);
    }

    private function buatAnggota(string $nama, ?int $idBidang, string $status = 'aktif', ?int $idPengguna = null): int
    {
        return DB::table('anggota')->insertGetId([
            'id_pengguna'   => $idPengguna,
            'nama_lengkap'  => $nama,
            'nomor_telepon' => '081234567890',
            'id_bidang'     => $idBidang,
            'status'        => $status,
            'dibuat_oleh'   => $this->admin->id_pengguna,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    private function pjSistem(Bidang $b): ?int
    {
        $nilai = DB::table('bidang')->where('id_bidang', $b->id_bidang)->value('id_penanggung_jawab_sistem');

        return $nilai === null ? null : (int) $nilai;
    }

    private function tetapkan(Bidang $b, $idAnggota)
    {
        return $this->put(
            route('admin.bidang.penanggung-jawab-sistem.update', $b->id_bidang),
            ['id_anggota' => $idAnggota]
        );
    }

    // AC 1
    public function test_admin_dapat_menetapkan_penanggung_jawab_sistem(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.bidang.index'));

        $this->tetapkan($this->bidangA, $this->anggotaA1)
            ->assertRedirect(route('admin.bidang.index'))
            ->assertSessionHas('sukses');

        $this->assertSame($this->anggotaA1, $this->pjSistem($this->bidangA));
    }

    // Anggota biasa tanpa akun dan tanpa peran khusus boleh dipilih
    public function test_anggota_tanpa_akun_boleh_menjadi_penanggung_jawab_sistem(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA2)->assertSessionHas('sukses');

        $this->assertSame($this->anggotaA2, $this->pjSistem($this->bidangA));
    }

    // AC 2
    public function test_penetapan_baru_menimpa_yang_lama(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1);
        $this->tetapkan($this->bidangA, $this->anggotaA2)->assertSessionHas('sukses');

        $this->assertSame($this->anggotaA2, $this->pjSistem($this->bidangA));
    }

    // AC 3
    public function test_anggota_dari_bidang_lain_ditolak(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaB1)
            ->assertSessionHasErrors('id_anggota');

        $this->assertNull($this->pjSistem($this->bidangA));
    }

    public function test_anggota_nonaktif_atau_terhapus_atau_tidak_ada_ditolak(): void
    {
        $nonaktif = $this->buatAnggota('Anggota Nonaktif', $this->bidangA->id_bidang, 'nonaktif');

        $terhapus = $this->buatAnggota('Anggota Terhapus', $this->bidangA->id_bidang);
        DB::table('anggota')->where('id_anggota', $terhapus)->update(['dihapus_pada' => now()]);

        $this->actingAs($this->admin);

        foreach ([$nonaktif, $terhapus, 999999] as $id) {
            $this->tetapkan($this->bidangA, $id)->assertSessionHasErrors('id_anggota');
        }

        $this->assertNull($this->pjSistem($this->bidangA));
    }

    public function test_bidang_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.bidang.penanggung-jawab-sistem.update', 999999), [
                'id_anggota' => $this->anggotaA1,
            ])
            ->assertNotFound();
    }

    public function test_input_kosong_ditolak(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, '')->assertSessionHasErrors('id_anggota');
        $this->tetapkan($this->bidangA, 'abc')->assertSessionHasErrors('id_anggota');
    }

    // AC 4
    public function test_non_admin_ditolak(): void
    {
        $pj = $this->buatAkun('Penanggung Jawab', 'pj_satu', null);

        $this->actingAs($pj);
        $this->tetapkan($this->bidangA, $this->anggotaA1)->assertForbidden();
        $this->assertNull($this->pjSistem($this->bidangA));
    }

    public function test_tanpa_sesi_diarahkan_ke_login(): void
    {
        $this->tetapkan($this->bidangA, $this->anggotaA1)->assertRedirect(route('login'));
        $this->assertNull($this->pjSistem($this->bidangA));
    }

    // AC 5: anggota dipindah bidang
    public function test_penanggung_jawab_dikosongkan_saat_anggota_dipindah_bidang(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1);

        $this->put(route('admin.anggota.pindah-bidang', $this->anggotaA1), [
            'id_bidang' => $this->bidangB->id_bidang,
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->pjSistem($this->bidangA));
    }

    // Pindah bidang anggota yang BUKAN PJ tidak boleh mengosongkan PJ bidang lama
    public function test_pindah_bidang_anggota_lain_tidak_mengubah_penanggung_jawab(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1);

        $this->put(route('admin.anggota.pindah-bidang', $this->anggotaA2), [
            'id_bidang' => $this->bidangB->id_bidang,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->anggotaA1, $this->pjSistem($this->bidangA));
    }

    // AC 5: akun yang terhubung ke anggota PJ dipindah bidang lewat Kelola Akun
    public function test_penanggung_jawab_dikosongkan_saat_akun_terhubung_dipindah_bidang(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'anggota_akun', $this->bidangA->id_bidang);
        $idAnggota = $this->buatAnggota('Anggota Berakun', $this->bidangA->id_bidang, 'aktif', $akun->id_pengguna);

        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $idAnggota);

        $this->put(route('admin.akun.bidang.update', $akun->id_pengguna), [
            'bidang' => [$this->bidangB->nama_bidang],
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->pjSistem($this->bidangA));
    }

    // AC 5: anggota dihapus
    public function test_penanggung_jawab_dikosongkan_saat_anggota_dihapus(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1);

        $this->delete(route('admin.anggota.destroy', $this->anggotaA1), [
            'konfirmasi_hapus' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->pjSistem($this->bidangA));
    }

    public function test_penanggung_jawab_yang_sama_ditetapkan_ulang_ditolak(): void
    {
        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1)
            ->assertSessionHas('sukses');

        $this->tetapkan($this->bidangA, $this->anggotaA1)
            ->assertSessionHasErrors('id_anggota');

        $this->assertSame($this->anggotaA1, $this->pjSistem($this->bidangA));
    }

    public function test_penetapan_penanggung_jawab_mencatat_audit_log(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($pesan, $data) {
                return $pesan === 'Admin menetapkan penanggung jawab sistem bidang'
                    && $data['admin_id'] === $this->admin->id_pengguna
                    && $data['admin_username'] === $this->admin->nama_pengguna
                    && $data['bidang_id'] === $this->bidangA->id_bidang
                    && $data['nama_bidang'] === $this->bidangA->nama_bidang
                    && $data['pj_baru_id_anggota'] === $this->anggotaA1
                    && $data['pj_baru_nama'] === 'Anggota A Satu'
                    && $data['pj_lama_id_anggota'] === null
                    && ! empty($data['dicatat_pada']);
            });

        $this->actingAs($this->admin);

        $this->tetapkan($this->bidangA, $this->anggotaA1)
            ->assertSessionHas('sukses');
    }
}