<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test T-062 (B-037): endpoint unggah PDF berkas surat.
 * Test lengkap B-037 ada di T-065.
 */
class UnggahBerkasSuratSmokeTest extends TestCase
{
    use DatabaseTransactions;

    private const TABEL = ['masuk' => 'surat_masuk', 'keluar' => 'surat_keluar'];

    private const KUNCI = ['masuk' => 'id_surat_masuk', 'keluar' => 'id_surat_keluar'];

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

    private FilesystemAdapter $disk;

    private ?Pengguna $admin = null;

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk = Storage::fake('local');
    }

    private function akun(string $namaPeran, ?Bidang $bidang = null): Pengguna
    {
        $p = new Pengguna;
        $p->nama_lengkap = 'Uji '.$namaPeran;
        $p->nama_pengguna = 'uji_'.uniqid();
        $p->kata_sandi_hash = Hash::make('Rahasia#123');
        $p->status = 'aktif';
        $p->perlu_ganti_kata_sandi = false;
        $p->id_peran = Peran::firstOrCreate(['nama_peran' => $namaPeran])->id_peran;
        $p->id_bidang = $bidang?->id_bidang;
        $p->save();

        return $p;
    }

    private function admin(): Pengguna
    {
        return $this->admin ??= $this->akun('Admin');
    }

    private function buatSurat(string $jenis): int
    {
        $this->urut++;
        $dasar = ['dibuat_oleh' => $this->admin()->id_pengguna, 'created_at' => now(), 'updated_at' => now()];

        $data = $jenis === 'masuk'
            ? ['nomor_agenda' => $this->urut.'/I/2031/'.uniqid(), 'nomor_surat' => 'M-'.uniqid(),
                'asal_surat' => 'Asal', 'tanggal_surat' => '2031-01-10', 'tanggal_diterima' => '2031-01-12',
                'lampiran' => '1 berkas', 'perihal' => 'Perihal']
            : ['nomor_surat' => 'K-'.uniqid(), 'tanggal' => '2031-01-10', 'tujuan' => 'Tujuan',
                'perihal' => 'Perihal', 'status_terkirim' => 'belum'];

        return DB::table(self::TABEL[$jenis])->insertGetId($data + $dasar, self::KUNCI[$jenis]);
    }

    private function baris(string $jenis, int $id): object
    {
        return DB::table(self::TABEL[$jenis])->where(self::KUNCI[$jenis], $id)->first();
    }

    private function url(string $jenis, int $id): string
    {
        return "/surat/{$jenis}/{$id}/berkas";
    }

    private function pdf(string $nama = 'surat.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, self::PDF);
    }

    public static function daftarJenis(): array
    {
        return ['surat masuk' => ['masuk'], 'surat keluar' => ['keluar']];
    }

    #[DataProvider('daftarJenis')]
    public function test_admin_dapat_unggah_pdf_dan_berkas_tersimpan_privat(string $jenis): void
    {
        $id = $this->buatSurat($jenis);

        $this->actingAs($this->admin())
            ->postJson($this->url($jenis, $id), ['berkas' => $this->pdf('Surat Resmi.pdf')])
            ->assertOk()
            ->assertJsonPath('id_surat', $id);

        $b = $this->baris($jenis, $id);
        $this->assertNotNull($b->berkas_path);
        $this->assertStringStartsWith('berkas-surat/'.$jenis.'/', $b->berkas_path);
        $this->assertStringNotContainsString('Surat Resmi', $b->berkas_path); // nama acak
        $this->assertSame('Surat Resmi.pdf', $b->berkas_nama_asli);
        $this->assertSame('application/pdf', $b->berkas_mime);
        $this->assertSame($this->admin()->id_pengguna, (int) $b->berkas_diunggah_oleh);
        $this->disk->assertExists($b->berkas_path);
    }

    public function test_unggah_ulang_menggantikan_berkas_lama(): void
    {
        $id = $this->buatSurat('masuk');
        $a = $this->actingAs($this->admin());

        $a->postJson($this->url('masuk', $id), ['berkas' => $this->pdf()])->assertOk();
        $lama = $this->baris('masuk', $id)->berkas_path;

        $a->postJson($this->url('masuk', $id), ['berkas' => $this->pdf()])->assertOk();
        $baru = $this->baris('masuk', $id)->berkas_path;

        $this->assertNotSame($lama, $baru);
        $this->disk->assertMissing($lama);
        $this->disk->assertExists($baru);
        $this->assertCount(1, $this->disk->allFiles());
    }

    public function test_berkas_tidak_valid_ditolak_dan_surat_tetap_tanpa_berkas(): void
    {
        $id = $this->buatSurat('masuk');
        $a = $this->actingAs($this->admin());

        // bukan PDF
        $a->postJson($this->url('masuk', $id), [
            'berkas' => UploadedFile::fake()->create('dok.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertStatus(422)->assertJsonValidationErrors(['berkas']);

        // berkas lain yang hanya diganti nama menjadi .pdf
        $a->postJson($this->url('masuk', $id), [
            'berkas' => UploadedFile::fake()->createWithContent('palsu.pdf', "MZ\x90\x00 bukan pdf"),
        ])->assertStatus(422)->assertJsonValidationErrors(['berkas']);

        // melebihi 5 MB
        $a->postJson($this->url('masuk', $id), [
            'berkas' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors(['berkas']);

        // tanpa berkas
        $a->postJson($this->url('masuk', $id), [])
            ->assertStatus(422)->assertJsonValidationErrors(['berkas']);

        $this->assertNull($this->baris('masuk', $id)->berkas_path);
        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_surat_tidak_ada_atau_jenis_salah_menghasilkan_404(): void
    {
        $a = $this->actingAs($this->admin());

        $a->postJson($this->url('masuk', 999999999), ['berkas' => $this->pdf()])->assertNotFound();
        $a->postJson('/surat/lainnya/1/berkas', ['berkas' => $this->pdf()])->assertNotFound();

        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_selain_admin_dan_tanpa_sesi_ditolak(): void
    {
        $id = $this->buatSurat('masuk');
        $sekretariat = $this->akun('Anggota Bidang', Bidang::firstOrCreate(['nama_bidang' => 'Sekretariat']));
        $biasa = $this->akun('Anggota Bidang', Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']));

        foreach ([$sekretariat, $biasa] as $akun) {
            $this->actingAs($akun)
                ->postJson($this->url('masuk', $id), ['berkas' => $this->pdf()])
                ->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->postJson($this->url('masuk', $id), ['berkas' => $this->pdf()])->assertUnauthorized();

        $this->assertNull($this->baris('masuk', $id)->berkas_path);
        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_nama_berkas_asli_berbahaya_disimpan_apa_adanya_tetapi_path_tetap_acak(): void
    {
        $id = $this->buatSurat('masuk');

        $this->actingAs($this->admin())
            ->postJson($this->url('masuk', $id), ['berkas' => $this->pdf('<b>x<b>.pdf')])
            ->assertOk();

        $b = $this->baris('masuk', $id);
        $this->assertSame('<b>x<b>.pdf', $b->berkas_nama_asli); // di-escape saat ditampilkan (T-064)
        $this->assertStringNotContainsString('<b>', $b->berkas_path);
    }

    public function test_nama_berkas_dengan_garis_miring_tidak_bisa_mengubah_lokasi_simpan(): void
    {
        $id = $this->buatSurat('masuk');

        $this->actingAs($this->admin())
            ->postJson($this->url('masuk', $id), ['berkas' => $this->pdf('../../.env.pdf')])
            ->assertOk();

        $b = $this->baris('masuk', $id);
        $this->assertStringStartsWith('berkas-surat/masuk/', $b->berkas_path);
        $this->assertStringNotContainsString('..', $b->berkas_path);
    }

    public function test_unggah_tercatat_di_log_tanpa_nama_atau_isi_berkas(): void
    {
        Log::spy();

        $id = $this->buatSurat('masuk');

        $this->actingAs($this->admin())
            ->postJson($this->url('masuk', $id), ['berkas' => $this->pdf('RAHASIA_NAMA_BERKAS.pdf')])
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($id) {
                $json = json_encode($konteks);

                return $pesan === 'Berkas surat diunggah'
                    && $konteks['pengguna_id'] === $this->admin()->id_pengguna
                    && $konteks['id_surat'] === $id
                    && $konteks['jenis'] === 'masuk'
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'RAHASIA_NAMA_BERKAS');
            })
            ->once();
    }
}
