<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-047 (B-111, US-067): feature test hapus dokumen.
 */
class HapusDokumenTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujihapus_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => null,
        ]);
    }

    private function buatDokumen(Pengguna $pengunggah, string $judul = 'Dokumen Qxzuji'): int
    {
        $path = 'dokumen/ad_art/' . Str::random(20) . '.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');

        return DB::table('dokumen')->insertGetId([
            'jenis' => 'ad_art',
            'judul' => $judul,
            'nama_file_asli' => 'berkas.pdf',
            'path_file' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_file' => 8,
            'diunggah_oleh' => $pengunggah->id_pengguna,
            'diunggah_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_dokumen');
    }

    private function baris(int $id): object
    {
        return DB::table('dokumen')->where('id_dokumen', $id)->first();
    }

    private function hapus(int $id)
    {
        return $this->deleteJson(route('admin.dokumen.hapus', ['id' => $id]));
    }

    private function daftarId(array $query = []): array
    {
        $data = $this->getJson(route('api.dokumen.index', $query))->assertOk()->json('data');

        return array_column($data, 'id_dokumen');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_admin_menghapus_dokumen_dan_hilang_dari_daftar(): void
    {
        $admin = $this->buatPengguna('Admin');
        $dihapus = $this->buatDokumen($admin);
        $lain = $this->buatDokumen($admin);
        $this->actingAs($admin);

        $this->hapus($dihapus)
            ->assertOk()
            ->assertJsonPath('pesan', 'Dokumen berhasil dihapus.');

        $daftar = $this->daftarId();
        $this->assertNotContains($dihapus, $daftar);
        $this->assertContains($lain, $daftar);
    }

    public function test_dokumen_hanya_ditandai_terhapus_dan_berkas_tetap_ada(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatDokumen($admin);
        $this->actingAs($admin);

        $this->hapus($id)->assertOk();

        $this->assertNotNull($this->baris($id)->dihapus_pada);
        Storage::disk('local')->assertExists($this->baris($id)->path_file);
    }

    public function test_dokumen_terhapus_tidak_muncul_di_pencarian_dan_tidak_bisa_dibuka(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatDokumen($admin, 'Qxzterhapus Laporan');
        $this->actingAs($admin);

        $this->assertContains($id, $this->daftarId(['cari' => 'Qxzterhapus']));

        $this->hapus($id)->assertOk();

        $this->assertNotContains($id, $this->daftarId(['cari' => 'Qxzterhapus']));
        $this->getJson(route('dokumen.berkas', ['id' => $id]))->assertNotFound();
    }

    public function test_id_yang_tidak_ada_atau_sudah_dihapus_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin');
        $id = $this->buatDokumen($admin);
        $this->actingAs($admin);

        $this->hapus(999999999)->assertNotFound();
        $this->hapus($id)->assertOk();
        $this->hapus($id)->assertNotFound();
    }

    public function test_selain_admin_mendapat_403(): void
    {
        $id = $this->buatDokumen($this->buatPengguna('Admin'));
        $peran = ['Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran));

            $this->hapus($id)->assertForbidden();
        }

        $this->assertNull($this->baris($id)->dihapus_pada);
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $id = $this->buatDokumen($this->buatPengguna('Admin'));

        $this->delete(route('admin.dokumen.hapus', ['id' => $id]))
            ->assertRedirect(route('login'));

        $this->assertNull($this->baris($id)->dihapus_pada);
    }
}
