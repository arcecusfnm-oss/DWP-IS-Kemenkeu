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
 * T-052 (B-112, US-074): feature test unggah dokumentasi lama.
 */
class UnggahDokumentasiLamaTest extends TestCase
{
    use DatabaseTransactions;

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
        $nama = 'ujifoto_' . Str::lower(Str::random(8));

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

    /** Berkas sungguhan di disk, supaya tipe dibaca dari isinya. */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'foto');
        file_put_contents($jalur, $isi);
        $this->berkasSementara[] = $jalur;

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    private function unggah(UploadedFile $berkas)
    {
        return $this->post(
            route('admin.dokumen.store', ['jenis' => 'dokumentasi_lama']),
            ['judul' => 'Foto Pengujian', 'berkas' => $berkas],
            ['Accept' => 'application/json']
        );
    }

    private function assertDitolak($respons): void
    {
        $respons->assertStatus(422)->assertJsonValidationErrors('berkas');

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/dokumentasi_lama'));
    }

    public function test_admin_berhasil_mengunggah_jpg_dan_png(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['foto.jpg' => 'image/jpeg', 'foto.png' => 'image/png'] as $nama => $mime) {
            $id = $this->unggah(UploadedFile::fake()->image($nama))
                ->assertCreated()
                ->json('data.id_dokumen');

            $baris = DB::table('dokumen')->where('id_dokumen', $id)->first();

            $this->assertSame('dokumentasi_lama', $baris->jenis);
            $this->assertSame($mime, $baris->mime_type);
            Storage::disk('local')->assertExists($baris->path_file);
        }
    }

    public function test_daftar_menampilkan_pengunggah_dan_tanggal(): void
    {
        $admin = $this->buatPengguna('Admin');
        $this->actingAs($admin);

        $id = $this->unggah(UploadedFile::fake()->image('foto.jpg'))
            ->assertCreated()
            ->json('data.id_dokumen');

        $data = $this->getJson(route('api.dokumen.index'))->assertOk()->json('data');
        $dokumen = collect($data)->firstWhere('id_dokumen', $id);

        $this->assertSame('Dokumentasi Lama', $dokumen['label_jenis']);
        $this->assertSame($admin->nama_lengkap, $dokumen['nama_pengunggah']);
        $this->assertNotEmpty($dokumen['diunggah_pada']);
    }

    public function test_halaman_menjelaskan_foto_lengkap_di_hard_disk_eksternal(): void
    {
        $this->actingAs($this->buatPengguna('Admin'))
            ->get(route('dokumen.index'))
            ->assertOk()
            ->assertSee('Hanya dokumentasi terpilih yang diunggah di sini.')
            ->assertSee('hard disk eksternal');
    }

    public function test_pdf_dan_tipe_lain_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        foreach (['foto.pdf', 'foto.gif', 'foto.exe'] as $nama) {
            $this->assertDitolak($this->unggah($this->berkas($nama, "%PDF-1.4\n")));
        }
    }

    public function test_berkas_palsu_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertDitolak($this->unggah($this->berkas('palsu.jpg', 'teks biasa')));
        $this->assertDitolak($this->unggah($this->berkas('palsu.png', "MZ\x90\x00 program")));

        // Gambar PNG asli yang ekstensinya diganti menjadi JPG.
        // Disimpan di variabel agar berkas sementaranya tidak terhapus sebelum dibaca.
        $asli = UploadedFile::fake()->image('asli.png');
        $png = file_get_contents($asli->getRealPath());

        $this->assertDitolak($this->unggah($this->berkas('tertukar.jpg', $png)));
    }

    public function test_ukuran_lebih_dari_5_mb_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertDitolak($this->unggah(UploadedFile::fake()->image('besar.jpg')->size(5121)));
    }

    public function test_selain_admin_mendapat_403(): void
    {
        $peran = ['Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $namaPeran) {
            $this->actingAs($this->buatPengguna($namaPeran))
                ->unggah(UploadedFile::fake()->image('foto.jpg'))
                ->assertForbidden();
        }

        $this->assertSame([], Storage::disk('local')->allFiles('dokumen/dokumentasi_lama'));
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $this->post(route('admin.dokumen.store', ['jenis' => 'dokumentasi_lama']))
            ->assertRedirect(route('login'));
    }
}
