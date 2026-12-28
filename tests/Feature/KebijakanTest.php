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
 * T-042 (B-110): feature test unggah dan daftar dokumen kebijakan.
 */
class KebijakanTest extends TestCase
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
        $idPeran = DB::table('peran')
            ->where('nama_peran', $peran)
            ->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
            ]);

        $nama = 'ujikebijakan_' . Str::lower(Str::random(8));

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
     * Membuat berkas sementara sungguhan agar validasi isi ikut diuji.
     */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'kebijakan');
        file_put_contents($jalur, $isi);

        $this->berkasSementara[] = $jalur;

        return new UploadedFile(
            $jalur,
            $nama,
            null,
            null,
            true
        );
    }

    private function unggah(UploadedFile $berkas, string $judul = 'Kebijakan Pengujian')
    {
        return $this->post(
            route('admin.dokumen.store', ['jenis' => 'kebijakan']),
            [
                'judul' => $judul,
                'berkas' => $berkas,
            ],
            ['Accept' => 'application/json']
        );
    }

    private function assertDitolak($respons): void
    {
        $respons
            ->assertStatus(422)
            ->assertJsonValidationErrors('berkas');

        $this->assertSame(
            [],
            Storage::disk('local')->allFiles('dokumen/kebijakan')
        );
    }

    public function test_admin_berhasil_mengunggah_pdf(): void
    {
        $admin = $this->buatPengguna('Admin');

        $id = $this->actingAs($admin)
            ->unggah($this->berkas('kebijakan.pdf', self::PDF))
            ->assertCreated()
            ->json('data.id_dokumen');

        $baris = DB::table('dokumen')
            ->where('id_dokumen', $id)
            ->first();

        $this->assertSame('kebijakan', $baris->jenis);
        $this->assertSame('kebijakan.pdf', $baris->nama_file_asli);
        $this->assertSame('application/pdf', $baris->mime_type);
        $this->assertEquals($admin->id_pengguna, $baris->diunggah_oleh);
        $this->assertStringStartsWith('dokumen/kebijakan/', $baris->path_file);

        Storage::disk('local')->assertExists($baris->path_file);
    }

    public function test_admin_berhasil_mengunggah_docx(): void
    {
        $admin = $this->buatPengguna('Admin');

        /*
         * DOCX merupakan ZIP berisi struktur XML Word.
         * Kita buat ZIP minimal yang valid menggunakan ZipArchive.
         */
        $jalur = tempnam(sys_get_temp_dir(), 'docx');

        $zip = new \ZipArchive();

        $zip->open($jalur, \ZipArchive::OVERWRITE);

        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" '
            . 'ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>'
        );

        $zip->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body><w:p><w:r><w:t>Kebijakan Uji</w:t></w:r></w:p></w:body>'
            . '</w:document>'
        );

        $zip->close();

        $this->berkasSementara[] = $jalur;

        $berkas = new UploadedFile(
            $jalur,
            'kebijakan.docx',
            null,
            null,
            true
        );

        $id = $this->actingAs($admin)
            ->unggah($berkas)
            ->assertCreated()
            ->json('data.id_dokumen');

        $baris = DB::table('dokumen')
            ->where('id_dokumen', $id)
            ->first();

        $this->assertSame('kebijakan', $baris->jenis);
        $this->assertSame('kebijakan.docx', $baris->nama_file_asli);
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $baris->mime_type
        );

        Storage::disk('local')->assertExists($baris->path_file);
    }

    public function test_admin_berhasil_mengunggah_pdf_dan_docx(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin);

        $this->unggah($this->berkas('kebijakan.pdf', self::PDF))
            ->assertCreated();

        $this->unggah(
            $this->berkas('kebijakan.docx', $this->buatIsiDocx())
        )->assertCreated();
    }

    private function buatIsiDocx(): string
    {
        $jalur = tempnam(sys_get_temp_dir(), 'docxisi');
        $zip = new \ZipArchive();

        $zip->open($jalur, \ZipArchive::OVERWRITE);

        $zip->addFromString(
            '[Content_Types].xml',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" '
            . 'ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>'
        );

        $zip->addFromString(
            'word/document.xml',
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body><w:p/></w:body></w:document>'
        );

        $zip->close();

        $isi = file_get_contents($jalur);
        unlink($jalur);

        return $isi;
    }

    public function test_tipe_berkas_selain_pdf_dan_docx_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['kebijakan.jpg', 'kebijakan.png', 'kebijakan.exe', 'kebijakan.txt'] as $nama) {
            $this->assertDitolak(
                $this->unggah($this->berkas($nama, self::PDF))
            );
        }
    }

    public function test_berkas_palsu_berekstensi_pdf_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $isiPalsu = [
            "MZ\x90\x00\x03\x00\x00\x00 program yang diganti nama",
            '<html><script>alert(1)</script></html>',
            'teks biasa bukan PDF',
        ];

        foreach ($isiPalsu as $isi) {
            $this->assertDitolak(
                $this->unggah($this->berkas('palsu.pdf', $isi))
            );
        }
    }

    public function test_daftar_kebijakan_menampilkan_pengunggah_dan_tanggal(): void
    {
        $admin = $this->buatPengguna('Admin');

        $this->actingAs($admin);

        $id = $this->unggah(
            $this->berkas('kebijakan.pdf', self::PDF),
            'Kebijakan Pengujian'
        )
            ->assertCreated()
            ->json('data.id_dokumen');

        $data = $this->getJson(route('api.dokumen.index'))
            ->assertOk()
            ->json('data');

        $dokumen = collect($data)->firstWhere('id_dokumen', $id);

        $this->assertNotNull($dokumen);
        $this->assertSame('Kebijakan Pengujian', $dokumen['judul']);
        $this->assertSame($admin->nama_lengkap, $dokumen['nama_pengunggah']);
        $this->assertNotEmpty($dokumen['diunggah_pada']);
        $this->assertSame('Kebijakan', $dokumen['label_jenis']);
    }

    public function test_selain_admin_tidak_dapat_mengunggah_kebijakan(): void
    {
        $peran = [
            'Sekretariat',
            'Bendahara',
            'Penasihat',
            'Pimpinan Bidang',
            'Anggota Bidang',
        ];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran))
                ->unggah($this->berkas('kebijakan.pdf', self::PDF))
                ->assertForbidden();
        }

        $this->assertSame(
            [],
            Storage::disk('local')->allFiles('dokumen/kebijakan')
        );
    }

    public function test_tanpa_sesi_tidak_dapat_mengunggah_kebijakan(): void
    {
        $this->unggah($this->berkas('kebijakan.pdf', self::PDF))
            ->assertUnauthorized();
    }
}
