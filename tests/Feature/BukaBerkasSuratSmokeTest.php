<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test T-063 (B-037, US-206): endpoint buka berkas surat.
 * Test lengkap B-037 ada di T-065.
 */
class BukaBerkasSuratSmokeTest extends TestCase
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

    /** Surat tanpa berkas; $berkas menambahkan berkas ke disk palsu dan ke kolom berkas_*. */
    private function buatSurat(string $jenis, bool $denganBerkas = false, string $namaAsli = 'Surat Resmi.pdf'): int
    {
        $this->urut++;
        $dasar = ['dibuat_oleh' => $this->admin()->id_pengguna, 'created_at' => now(), 'updated_at' => now()];

        $data = $jenis === 'masuk'
            ? ['nomor_agenda' => $this->urut.'/I/2031/'.uniqid(), 'nomor_surat' => 'M-'.uniqid(),
                'asal_surat' => 'Asal', 'tanggal_surat' => '2031-01-10', 'tanggal_diterima' => '2031-01-12',
                'lampiran' => '1 berkas', 'perihal' => 'Perihal']
            : ['nomor_surat' => 'K-'.uniqid(), 'tanggal' => '2031-01-10', 'tujuan' => 'Tujuan',
                'perihal' => 'Perihal', 'status_terkirim' => 'belum'];

        if ($denganBerkas) {
            $path = 'berkas-surat/'.$jenis.'/'.uniqid().'.pdf';
            $this->disk->put($path, self::PDF);

            $data += [
                'berkas_nama_asli' => $namaAsli,
                'berkas_path' => $path,
                'berkas_ukuran' => strlen(self::PDF),
                'berkas_mime' => 'application/pdf',
                'berkas_diunggah_oleh' => $this->admin()->id_pengguna,
                'berkas_diunggah_pada' => now(),
            ];
        }

        return DB::table(self::TABEL[$jenis])->insertGetId($data + $dasar, self::KUNCI[$jenis]);
    }

    private function url(string $jenis, int $id): string
    {
        return "/surat/{$jenis}/{$id}/berkas";
    }

    public static function daftarJenis(): array
    {
        return ['surat masuk' => ['masuk'], 'surat keluar' => ['keluar']];
    }

    #[DataProvider('daftarJenis')]
    public function test_admin_dapat_membuka_berkas_langsung_dari_sistem(string $jenis): void
    {
        $id = $this->buatSurat($jenis, true);

        $r = $this->actingAs($this->admin())->get($this->url($jenis, $id))->assertOk();

        $this->assertStringContainsString('application/pdf', $r->headers->get('Content-Type'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('inline', $r->headers->get('Content-Disposition'));
        $this->assertSame(self::PDF, $r->streamedContent());
    }

    public function test_respons_tidak_membocorkan_path_penyimpanan(): void
    {
        $id = $this->buatSurat('masuk', true);
        $path = DB::table('surat_masuk')->where('id_surat_masuk', $id)->value('berkas_path');

        $r = $this->actingAs($this->admin())->get($this->url('masuk', $id))->assertOk();

        $this->assertStringNotContainsString($path, (string) $r->headers);
        $this->assertStringNotContainsString('berkas-surat/', (string) $r->headers);
    }

    public function test_surat_tanpa_berkas_menghasilkan_404(): void
    {
        $id = $this->buatSurat('masuk', false);

        $this->actingAs($this->admin())->get($this->url('masuk', $id))->assertNotFound();
    }

    public function test_surat_tidak_ada_atau_jenis_salah_menghasilkan_404(): void
    {
        $a = $this->actingAs($this->admin());

        $a->get($this->url('masuk', 999999999))->assertNotFound();
        $a->get($this->url('keluar', 999999999))->assertNotFound();
        $a->get('/surat/lainnya/1/berkas')->assertNotFound();
    }

    public function test_berkas_ada_di_database_tetapi_hilang_dari_disk_menghasilkan_404(): void
    {
        $id = $this->buatSurat('masuk', true);
        $path = DB::table('surat_masuk')->where('id_surat_masuk', $id)->value('berkas_path');
        $this->disk->delete($path);

        $this->actingAs($this->admin())->get($this->url('masuk', $id))->assertNotFound();
    }

    public function test_selain_admin_dan_tanpa_sesi_ditolak(): void
    {
        $id = $this->buatSurat('masuk', true);
        $sekretariat = $this->akun('Anggota Bidang', Bidang::firstOrCreate(['nama_bidang' => 'Sekretariat']));
        $biasa = $this->akun('Anggota Bidang', Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']));

        foreach ([$sekretariat, $biasa] as $akun) {
            $this->actingAs($akun)->getJson($this->url('masuk', $id))->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->getJson($this->url('masuk', $id))->assertUnauthorized();
        $this->get($this->url('masuk', $id))->assertRedirect(route('login'));
    }

    public function test_akses_langsung_ke_path_penyimpanan_tidak_dilayani(): void
    {
        $id = $this->buatSurat('masuk', true);
        $path = DB::table('surat_masuk')->where('id_surat_masuk', $id)->value('berkas_path');

        // Berkas ada di disk private, bukan di folder publik.
        $this->assertFileDoesNotExist(public_path($path));
        $this->assertFileDoesNotExist(public_path('storage/'.$path));
    }

    public function test_pembukaan_berkas_tercatat_di_log_tanpa_nama_atau_isi_berkas(): void
    {
        Log::spy();

        $id = $this->buatSurat('masuk', true, 'RAHASIA_NAMA_BERKAS.pdf');

        $this->actingAs($this->admin())->get($this->url('masuk', $id))->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($id) {
                $json = json_encode($konteks);

                return $pesan === 'Berkas surat dibuka'
                    && $konteks['pengguna_id'] === $this->admin()->id_pengguna
                    && $konteks['id_surat'] === $id
                    && $konteks['jenis'] === 'masuk'
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'RAHASIA_NAMA_BERKAS');
            })
            ->once();
    }
}
