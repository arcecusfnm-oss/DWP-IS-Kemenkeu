<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\LogKeamanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class BatalkanPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

    private function bidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function peran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function pengguna(string $peran, ?int $bidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->peran($peran),
            'id_bidang' => $bidang,
        ]);
    }

    private function siapkan(string $namaBidang = 'Pendidikan', string $username = 'anggota_batal001'): array
    {
        $bidang = $this->bidang($namaBidang);
        $anggota = $this->pengguna('Anggota Bidang', $bidang, $username);

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Uji',
            'tujuan' => 'Tujuan program uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat' => 'Aula',
            'anggaran' => 5000000,
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan Uji',
            'tanggal_mulai' => '2026-11-12',
            'tanggal_selesai' => '2026-11-15',
            'deskripsi' => 'Deskripsi kegiatan uji.',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $kategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Uji ' . uniqid(),
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        return compact('bidang', 'anggota', 'kegiatan', 'kategori');
    }

    private function buatPermintaan(array $s): int
    {
        return DB::table('permintaan_dana')->insertGetId([
            'id_bidang' => $s['bidang'],
            'id_kegiatan' => $s['kegiatan'],
            'diajukan_oleh' => $s['anggota']->id_pengguna,
            'tanggal' => '2026-12-09',
            'nomor_nota' => 'NOTA-' . uniqid(),
            'nominal' => 1500000,
            'peruntukan' => 'Pembelian konsumsi kegiatan.',
            'id_kategori_keuangan' => $s['kategori'],
            'status' => 'diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_permintaan_dana');
    }

    public function test_anggota_bidang_dapat_membatalkan_permintaan_diajukan_milik_bidangnya(): void
    {
        Log::spy();
        $s = $this->siapkan();
        $id = $this->buatPermintaan($s);

        $this->actingAs($s['anggota'])
            ->postJson(route('permintaan-dana.batalkan', $id))
            ->assertOk()
            ->assertJson([
                'pesan' => 'Permintaan dana berhasil dibatalkan.',
                'id_permintaan_dana' => $id,
                'status' => 'dibatalkan',
            ]);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status' => 'dibatalkan',
        ]);

        // Data permintaan tidak dihapus.
        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'nominal' => 1500000,
        ]);

        $this->assertDatabaseHas('riwayat_status_permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status_sebelumnya' => 'diajukan',
            'status_baru' => 'dibatalkan',
            'diubah_oleh' => $s['anggota']->id_pengguna,
        ]);

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($s, $id) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'batalkan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($s['anggota']->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id;
            })
            ->once();
    }

    public function test_permintaan_dengan_status_selain_diajukan_tidak_dapat_dibatalkan(): void
    {
        $s = $this->siapkan();
        $id = $this->buatPermintaan($s);

        DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $id)
            ->update(['status' => 'disetujui']);

        $this->actingAs($s['anggota'])
            ->postJson(route('permintaan-dana.batalkan', $id))
            ->assertStatus(409);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status' => 'disetujui',
        ]);

        $this->assertDatabaseMissing('riwayat_status_permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status_baru' => 'dibatalkan',
        ]);
    }

    public function test_status_lainnya_juga_tidak_dapat_dibatalkan(): void
    {
        $s = $this->siapkan();

        // Coba satu per satu
        foreach (['dikembalikan', 'ditolak', 'dicairkan', 'selesai', 'dibatalkan'] as $status) {
            // Siapkan: permintaan dengan status tersebut
            $id = $this->buatPermintaan($s);
            DB::table('permintaan_dana')->where('id_permintaan_dana', $id)->update(['status' => $status]);

            // Jalankan dan cek: ditolak
            $this->actingAs($s['anggota'])
                ->postJson(route('permintaan-dana.batalkan', $id))
                ->assertStatus(409);

            // Cek: status tidak berubah
            $this->assertDatabaseHas('permintaan_dana', [
                'id_permintaan_dana' => $id,
                'status' => $status,
            ]);
        }
    }

    public function test_anggota_bidang_tidak_dapat_membatalkan_permintaan_bidang_lain(): void
    {
        $pemilik = $this->siapkan('Pendidikan', 'pemilik_batal001');
        $pengakses = $this->siapkan('Ekonomi', 'pengakses_batal001');
        $id = $this->buatPermintaan($pemilik);

        $this->actingAs($pengakses['anggota'])
            ->postJson(route('permintaan-dana.batalkan', $id))
            ->assertNotFound();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'id_bidang' => $pemilik['bidang'],
            'status' => 'diajukan',
        ]);
    }

    public function test_pengguna_tanpa_bidang_ditolak_membatalkan_permintaan(): void
    {
        $s = $this->siapkan();
        $id = $this->buatPermintaan($s);
        $tanpaBidang = $this->pengguna('Anggota Bidang', null, 'anggota_nobidang001');

        $this->actingAs($tanpaBidang)
            ->postJson(route('permintaan-dana.batalkan', $id))
            ->assertForbidden();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status' => 'diajukan',
        ]);
    }

    public function test_pengguna_tanpa_sesi_ditolak_membatalkan_permintaan(): void
    {
        $s = $this->siapkan();
        $id = $this->buatPermintaan($s);

        $this->postJson(route('permintaan-dana.batalkan', $id))
            ->assertUnauthorized();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status' => 'diajukan',
        ]);
    }

    public function test_permintaan_yang_tidak_ditemukan_menghasilkan_404(): void
    {
        $s = $this->siapkan();

        $this->actingAs($s['anggota'])
            ->postJson(route('permintaan-dana.batalkan', 999999))
            ->assertNotFound();
    }
}
