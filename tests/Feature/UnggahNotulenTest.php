<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

/**
 * T-037 (B-109, US-065): feature test unggah notulen rapat.
 */
class UnggahNotulenTest extends TestCase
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
        $nama = 'ujinotulen_' . Str::lower(Str::random(8));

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

    private function jalurSementara(): string
    {
        return $this->berkasSementara[] = tempnam(sys_get_temp_dir(), 'notulen');
    }

    private function berkas(string $nama, string $isi): UploadedFile
    {
        $jalur = $this->jalurSementara();
        file_put_contents($jalur, $isi);

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    /** Arsip ZIP sungguhan; bawaannya berisi susunan minimal DOCX. */
    private function docx(string $nama = 'notulen.docx', ?array $isi = null): UploadedFile
    {
        $isi ??= [
            '[Content_Types].xml' => '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            'word/document.xml' => '<document/>',
        ];

        $jalur = $this->jalurSementara();
        $zip = new ZipArchive;
        $zip->open($jalur, ZipArchive::OVERWRITE);

        foreach ($isi as $namaIsi => $konten) {
            $zip->addFromString($namaIsi, $konten);
        }

        $zip->close();

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    private function unggah(UploadedFile $berkas)
    {
        return $this->post(
            route('admin.dokumen.store', ['jenis' => 'notulen']),
            ['judul' => 'Notulen Pengujian', 'berkas' => $berkas],
            ['Accept' => 'application/json']
        );
    }

    private function assertDitolak($respons): void
    {
        $respons->assertStatus(422)->assertJsonValidationErrors('berkas');

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/notulen'));
    }

    private function assertTersimpan($respons, string $mime): void
    {
        $id = $respons->assertCreated()->json('data.id_dokumen');
        $baris = DB::table('dokumen')->where('id_dokumen', $id)->first();

        $this->assertSame('notulen', $baris->jenis);
        $this->assertSame($mime, $baris->mime_type);
        Storage::disk('local')->assertExists($baris->path_file);
    }

    public function test_admin_berhasil_mengunggah_pdf(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertTersimpan(
            $this->unggah($this->berkas('notulen.pdf', self::PDF)),
            'application/pdf'
        );
    }

    public function test_admin_berhasil_mengunggah_docx(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertTersimpan(
            $this->unggah($this->docx()),
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
    }

    public function test_daftar_menampilkan_pengunggah_dan_tanggal(): void
    {
        $admin = $this->buatPengguna('Admin');
        $this->actingAs($admin);

        $id = $this->unggah($this->docx())->assertCreated()->json('data.id_dokumen');

        $data = $this->getJson(route('api.dokumen.index'))->assertOk()->json('data');
        $dokumen = collect($data)->firstWhere('id_dokumen', $id);

        $this->assertSame('Notulen Rapat', $dokumen['label_jenis']);
        $this->assertSame($admin->nama_lengkap, $dokumen['nama_pengunggah']);
        $this->assertNotEmpty($dokumen['diunggah_pada']);
    }

    public function test_tipe_lain_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['notulen.jpg', 'notulen.png', 'notulen.xlsx', 'notulen.exe'] as $nama) {
            $this->assertDitolak($this->unggah($this->berkas($nama, self::PDF)));
        }
    }

    public function test_berkas_palsu_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertDitolak($this->unggah($this->berkas('palsu.pdf', 'teks biasa')));
        $this->assertDitolak($this->unggah($this->berkas('palsu.docx', 'teks biasa')));
        $this->assertDitolak($this->unggah($this->docx('zip-biasa.docx', ['catatan.txt' => 'isi'])));
        $this->assertDitolak($this->unggah($this->docx('ber-macro.docx', [
            '[Content_Types].xml' => '<Types>wordprocessingml.document.main+xml</Types>',
            'word/document.xml' => '<document/>',
            'word/vbaProject.bin' => 'macro',
        ])));
    }

    public function test_ukuran_lebih_dari_5_mb_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $isi = str_pad(self::PDF, 5120 * 1024 + 1, ' ');

        $this->assertDitolak($this->unggah($this->berkas('besar.pdf', $isi)));
    }

    public function test_selain_admin_mendapat_403(): void
    {
        $peran = ['Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran))
                ->unggah($this->docx())
                ->assertForbidden();
        }

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/notulen'));
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $this->post(route('admin.dokumen.store', ['jenis' => 'notulen']))
            ->assertRedirect(route('login'));
    }
}
