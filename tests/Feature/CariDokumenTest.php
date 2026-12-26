<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-032 (B-108, US-015): feature test cari dokumen berdasarkan judul.
 */
class CariDokumenTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujicari_' . Str::lower(Str::random(8));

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

    private function buatDokumen(string $judul, array $ubah = []): int
    {
        return DB::table('dokumen')->insertGetId(array_merge([
            'jenis' => 'ad_art',
            'judul' => $judul,
            'nama_file_asli' => 'berkas.pdf',
            'path_file' => 'dokumen/ad_art/' . Str::random(20) . '.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_file' => 100,
            'diunggah_oleh' => $this->buatPengguna('Admin')->id_pengguna,
            'diunggah_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah), 'id_dokumen');
    }

    private function cari(string $kataKunci)
    {
        return $this->getJson(route('api.dokumen.index', ['cari' => $kataKunci]))->assertOk();
    }

    private function daftarId($respons): array
    {
        return array_column($respons->json('data'), 'id_dokumen');
    }

    public function test_hanya_judul_yang_memuat_kata_kunci_yang_muncul(): void
    {
        $cocok = $this->buatDokumen('Notulen Qxzrapat Tahunan');
        $tidakCocok = $this->buatDokumen('Kebijakan Lain');
        $this->actingAs($this->buatPengguna('Admin'));

        $hasil = $this->daftarId($this->cari('Qxzrapat'));

        $this->assertContains($cocok, $hasil);
        $this->assertNotContains($tidakCocok, $hasil);
    }

    public function test_huruf_besar_dan_kecil_tidak_berpengaruh(): void
    {
        $id = $this->buatDokumen('Anggaran Dasar QxzOrganisasi');
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['qxzorganisasi', 'QXZORGANISASI', 'qXzOrGaNiSaSi'] as $kataKunci) {
            $this->assertContains($id, $this->daftarId($this->cari($kataKunci)));
        }
    }

    public function test_tanpa_hasil_menampilkan_data_tidak_ditemukan(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->cari('tidakada' . Str::random(20))
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Data tidak ditemukan');
    }

    public function test_dokumen_terhapus_tidak_muncul(): void
    {
        $aktif = $this->buatDokumen('Qxzhapus Aktif');
        $terhapus = $this->buatDokumen('Qxzhapus Lama', ['dihapus_pada' => now()]);
        $this->actingAs($this->buatPengguna('Admin'));

        $hasil = $this->daftarId($this->cari('Qxzhapus'));

        $this->assertContains($aktif, $hasil);
        $this->assertNotContains($terhapus, $hasil);
    }

    public function test_karakter_khusus_dianggap_teks_biasa(): void
    {
        $persen = $this->buatDokumen('Qxzlike 100% hadir');
        $garisBawah = $this->buatDokumen('Qxzlike data_anggota');
        $biasa = $this->buatDokumen('Qxzlike 1000 dataXanggota');
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertSame([$persen], $this->daftarId($this->cari('100%')));
        $this->assertSame([$garisBawah], $this->daftarId($this->cari('data_anggota')));
        $this->assertNotContains($biasa, $this->daftarId($this->cari('%')));
    }

    public function test_kata_kunci_lebih_dari_100_karakter_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'))
            ->getJson(route('api.dokumen.index', ['cari' => str_repeat('a', 101)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('cari');
    }

    public function test_semua_peran_dapat_mencari(): void
    {
        $id = $this->buatDokumen('Qxzperan Dokumen');
        $peran = ['Admin', 'Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran));

            $this->assertContains($id, $this->daftarId($this->cari('Qxzperan')));
        }
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('api.dokumen.index', ['cari' => 'apa']))->assertUnauthorized();
    }
}
