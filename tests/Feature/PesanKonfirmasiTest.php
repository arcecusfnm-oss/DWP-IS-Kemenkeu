<?php

namespace Tests\Feature;

use App\Models\Bidang;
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

    // B-118 AC 4: halaman yang tidak mengisi prop "tutup" tetap punya tombol tutup
    // dan memakai role status (sukses) serta alert (galat).
    public function test_pesan_dapat_ditutup_dan_memakai_atribut_aksesibilitas(): void
    {
        $idBidang = $this->buatBidang();
        $ketua = $this->buatPengguna('Pimpinan Bidang', $idBidang, 'ketua_tutup');

        $res = $this->actingAs($ketua)
            ->withSession([
                PesanHasilSimpan::KUNCI_SUKSES => PesanHasilSimpan::SUKSES,
                PesanHasilSimpan::KUNCI_GALAT  => PesanHasilSimpan::GAGAL,
            ])
            ->get(route('program-kerja.bidang-saya'));

        $res->assertOk();
        $res->assertSee('role="status"', false);
        $res->assertSee('role="alert"', false);
        $res->assertSee('pesan-konfirmasi-tutup', false);
        $res->assertSee('aria-label="Tutup pesan"', false);
        $this->assertGreaterThanOrEqual(2, substr_count($res->getContent(), 'class="pesan-konfirmasi-tutup"'));
    }

    // B-118 AC 1: simpan berhasil memberi pesan standar pada form yang sebelumnya
    // belum punya test pesan sukses (tambah akun, ubah akun, tambah bidang, SK).
    public function test_tambah_akun_berhasil_memberi_pesan_sukses_standar(): void
    {
        $admin = $this->buatPengguna('Admin', $this->buatBidang('Sekretariat'), 'admin_tambah_akun');
        $this->buatPeran('Anggota Bidang');
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Ekonomi']);

        $this->actingAs($admin)
            ->post(route('admin.akun.store'), [
                'nama'     => 'Budi Santoso',
                'username' => 'budi.santoso',
                'peran'    => 'Anggota Bidang',
                'bidang'   => [$bidang->nama_bidang],
                'password' => 'Rahasia123!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas(PesanHasilSimpan::KUNCI_SUKSES, PesanHasilSimpan::SUKSES);
    }

    public function test_ubah_akun_berhasil_memberi_pesan_sukses_standar(): void
    {
        $idBidang = $this->buatBidang('Sekretariat');
        $admin = $this->buatPengguna('Admin', $idBidang, 'admin_ubah_akun');
        $target = $this->buatPengguna('Admin', $idBidang, 'target_lama');

        $this->actingAs($admin)
            ->put(route('admin.akun.update', $target->id_pengguna), [
                'nama'     => 'Target Baru',
                'username' => 'target_baru',
                'bidang'   => ['Sekretariat'],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas(PesanHasilSimpan::KUNCI_SUKSES, PesanHasilSimpan::SUKSES);
    }

    public function test_tambah_bidang_berhasil_memberi_pesan_sukses_standar(): void
    {
        $admin = $this->buatPengguna('Admin', $this->buatBidang('Umum'), 'admin_tambah_bidang');

        $this->actingAs($admin)
            ->post(route('admin.bidang.store'), ['nama_bidang' => 'Kesehatan'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.bidang.index'))
            ->assertSessionHas(PesanHasilSimpan::KUNCI_SUKSES, PesanHasilSimpan::SUKSES);
    }

    public function test_catat_sk_berhasil_memberi_pesan_sukses_standar(): void
    {
        $admin = $this->buatPengguna('Admin', null, 'admin_sk_pesan');

        $this->actingAs($admin)
            ->postJson(route('api.surat-keputusan.store'), [
                'nomor_sk'         => 'SK-PESAN-001/2026',
                'tanggal'          => '2026-12-01',
                'perihal'          => 'Penetapan pengurus',
                'status_penetapan' => 'sudah',
            ])
            ->assertCreated()
            ->assertJsonPath('pesan', PesanHasilSimpan::SUKSES);
    }

    public function test_catat_sk_gagal_validasi_tidak_memberi_pesan_sukses(): void
    {
        $admin = $this->buatPengguna('Admin', null, 'admin_sk_galat');

        $res = $this->actingAs($admin)
            ->postJson(route('api.surat-keputusan.store'), []);

        $res->assertStatus(422);
        $this->assertStringNotContainsString(PesanHasilSimpan::SUKSES, $res->getContent());
    }
}