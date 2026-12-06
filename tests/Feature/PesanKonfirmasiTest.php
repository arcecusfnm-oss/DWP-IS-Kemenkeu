<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\PesanHasilSimpan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PesanKonfirmasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatBidang(string $nama = 'Pendidikan'): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang, string $username): Pengguna
    {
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

    public function test_validasi_gagal_tidak_memunculkan_pesan_sukses_pada_sampel_formulir(): void
    {
        $idBidang = $this->buatBidang();
        $admin = $this->buatPengguna('Admin', $idBidang, 'admin_uji');

        // 1. Akun
        $this->actingAs($admin)->post(route('admin.akun.store'), [])
            ->assertSessionHasErrors()
            ->assertSessionMissing(PesanHasilSimpan::KUNCI_SUKSES);

        // 2. Anggota
        $this->actingAs($admin)->post(route('admin.anggota.store'), [])
            ->assertSessionHasErrors()
            ->assertSessionMissing(PesanHasilSimpan::KUNCI_SUKSES);

        // 3. Surat Masuk
        $this->actingAs($admin)->post(route('surat.simpan-masuk'), [])
            ->assertSessionHasErrors()
            ->assertSessionMissing(PesanHasilSimpan::KUNCI_SUKSES);

        // 4. Program Kerja
        $ketua = $this->buatPengguna('Pimpinan Bidang', $idBidang, 'ketua_uji');
        $this->actingAs($ketua)->post(route('program-kerja.store'), [])
            ->assertSessionHasErrors()
            ->assertSessionMissing(PesanHasilSimpan::KUNCI_SUKSES);
    }

    public function test_pesan_sukses_hanya_tampil_sekali_dan_hilang_saat_reload(): void
    {
        $idBidang = $this->buatBidang();
        $admin = $this->buatPengguna('Admin', $idBidang, 'admin_flash');

        // Kunjungan pertama: pesan sukses tampil
        $resPertama = $this->actingAs($admin)
            ->withSession([PesanHasilSimpan::KUNCI_SUKSES => PesanHasilSimpan::SUKSES])
            ->get(route('admin.akun.index'));

        $resPertama->assertOk();
        $resPertama->assertSee(PesanHasilSimpan::SUKSES);

        // Simulasi reload tanpa flash session: pesan sukses tidak boleh muncul lagi
        $this->flushSession();

        $resReload = $this->actingAs($admin)->get(route('admin.akun.index'));
        $resReload->assertOk();
        $resReload->assertDontSee(PesanHasilSimpan::SUKSES);
    }

    public function test_pesan_kesalahan_tidak_menampilkan_detail_teknis(): void
    {
        $idBidang = $this->buatBidang();
        $admin = $this->buatPengguna('Admin', $idBidang, 'admin_galat');

        $res = $this->actingAs($admin)
            ->withSession([PesanHasilSimpan::KUNCI_GALAT => PesanHasilSimpan::GAGAL])
            ->get(route('admin.akun.index'));

        $res->assertOk();
        $res->assertDontSee('SQLSTATE');
        $res->assertDontSee('Stack trace');
        $res->assertDontSee('RuntimeException');
    }
}