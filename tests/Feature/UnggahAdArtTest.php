<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-027 (B-107, US-064): feature test unggah AD/ART.
 */
class UnggahAdArtTest extends TestCase
{
    use DatabaseTransactions;

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";

    private array $berkasSementara = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->berkasSementara, 'is_file'));

        parent::tearDown();
    }

    private function buatPengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujiadart_' . Str::lower(Str::random(8));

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

    /**
     * Berkas sungguhan di disk, supaya tipe dibaca dari isinya.
     * UploadedFile::fake() menebak tipe dari nama, jadi berkas palsu tidak teruji.
     */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'adart');
        file_put_contents($jalur, $isi);
        $this->berkasSementara[] = $jalur;

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    private function unggah(UploadedFile $berkas, string $judul = 'AD/ART Pengujian')
    {
        return $this->post(
            route('admin.dokumen.store', ['jenis' => 'ad_art']),
            ['judul' => $judul, 'berkas' => $berkas],
            ['Accept' => 'application/json']
        );
    }

    private function assertDitolak($respons): void
    {
        $respons->assertStatus(422)->assertJsonValidationErrors('berkas');

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/ad_art'));
    }

    public function test_admin_berhasil_mengunggah_pdf_ke_penyimpanan_privat(): void
    {
        $admin = $this->buatPengguna('Admin');

        $id = $this->actingAs($admin)
            ->unggah($this->berkas('ad-art.pdf', self::PDF))
            ->assertCreated()
            ->json('data.id_dokumen');

        $baris = DB::table('dokumen')->where('id_dokumen', $id)->first();

        $this->assertSame('ad_art', $baris->jenis);
        $this->assertSame('ad-art.pdf', $baris->nama_file_asli);
        $this->assertSame('application/pdf', $baris->mime_type);
        $this->assertEquals($admin->id_pengguna, $baris->diunggah_oleh);
        $this->assertStringStartsWith('dokumen/ad_art/', $baris->path_file);
        Storage::disk('local')->assertExists($baris->path_file);
    }

    public function test_daftar_menampilkan_pengunggah_dan_tanggal(): void
    {
        $admin = $this->buatPengguna('Admin');
        $this->actingAs($admin);

        $id = $this->unggah($this->berkas('ad-art.pdf', self::PDF))
            ->assertCreated()
            ->json('data.id_dokumen');

        $data = $this->getJson(route('api.dokumen.index'))->assertOk()->json('data');
        $dokumen = collect($data)->firstWhere('id_dokumen', $id);

        $this->assertSame($admin->nama_lengkap, $dokumen['nama_pengunggah']);
        $this->assertNotEmpty($dokumen['diunggah_pada']);
    }

    public function test_selain_pdf_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['ad-art.docx', 'ad-art.jpg', 'ad-art.png', 'ad-art.exe'] as $nama) {
            $this->assertDitolak($this->unggah($this->berkas($nama, self::PDF)));
        }
    }

    public function test_berkas_palsu_berekstensi_pdf_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $palsu = [
            "MZ\x90\x00\x03\x00\x00\x00 program yang diganti nama",
            '<html><script>alert(1)</script></html>',
            'teks biasa',
        ];

        foreach ($palsu as $isi) {
            $this->assertDitolak($this->unggah($this->berkas('palsu.pdf', $isi)));
        }
    }

    public function test_ukuran_tepat_5_mb_diterima(): void
    {
        $isi = str_pad(self::PDF, 5120 * 1024, ' ');

        $this->actingAs($this->buatPengguna('Admin'))
            ->unggah($this->berkas('pas.pdf', $isi))
            ->assertCreated();
    }

    public function test_ukuran_lebih_dari_5_mb_ditolak(): void
    {
        $isi = str_pad(self::PDF, 5120 * 1024 + 1, ' ');

        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertDitolak($this->unggah($this->berkas('besar.pdf', $isi)));
    }

    public function test_judul_dan_berkas_wajib_diisi(): void
    {
        $this->actingAs($this->buatPengguna('Admin'))
            ->postJson(route('admin.dokumen.store', ['jenis' => 'ad_art']), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'berkas']);
    }

    public function test_selain_admin_tidak_dapat_mengunggah(): void
    {
        $peran = ['Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran))
                ->unggah($this->berkas('ad-art.pdf', self::PDF))
                ->assertForbidden();
        }

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/ad_art'));
    }

    public function test_tanpa_sesi_tidak_dapat_mengunggah_atau_membuka_berkas(): void
    {
        $this->unggah($this->berkas('ad-art.pdf', self::PDF))->assertUnauthorized();

        $this->getJson(route('dokumen.berkas', ['id' => 1]))->assertUnauthorized();
    }
}