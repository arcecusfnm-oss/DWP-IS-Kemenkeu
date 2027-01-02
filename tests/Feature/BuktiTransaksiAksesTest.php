<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-153 (B-094): tipe, ukuran, dan hak akses bukti yang belum ditutup BuktiTransaksiTest. */
class BuktiTransaksiAksesTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n%%EOF";
    private const JPG = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
    private const PNG = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function buatPengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        static $urut = 0;
        $urut++;

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji ' . $urut,
            'nama_pengguna' => 'uji_bukti_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    private function buatTransaksi(array $ubah = []): int
    {
        $idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji ' . uniqid(),
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');

        return DB::table('transaksi_keuangan')->insertGetId(array_merge([
            'tanggal' => '2026-12-10',
            'id_rekening' => $idRekening,
            'jenis' => 'keluar',
            'keterangan' => 'Transaksi uji',
            'nominal' => 150000,
            'dicatat_oleh' => $this->buatPengguna('Bendahara')->id_pengguna,
            'status_posting' => 'belum_diposting',
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah), 'id_transaksi_keuangan');
    }

    private function unggah(int $idTransaksi, ?UploadedFile $berkas)
    {
        return $this->post(
            route('keuangan.transaksi.bukti.store', $idTransaksi),
            $berkas ? ['bukti' => $berkas] : [],
            ['Accept' => 'application/json']
        );
    }

    private function berkas(string $nama, string $isi): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function assertTidakAdaBukti(): void
    {
        $this->assertDatabaseCount('bukti_transaksi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function gambarSah(): array
    {
        return [
            'JPG' => ['nota.jpg', self::JPG, 'image/jpeg'],
            'JPEG' => ['nota.jpeg', self::JPG, 'image/jpeg'],
            'PNG' => ['nota.png', self::PNG, 'image/png'],
        ];
    }

    #[DataProvider('gambarSah')]
    public function test_bendahara_dapat_mengunggah_gambar(string $nama, string $isi, string $mime): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->unggah($id, $this->berkas($nama, $isi))
            ->assertCreated()
            ->assertJsonPath('bukti.nama_asli', $nama)
            ->assertJsonPath('bukti.mime_type', $mime);

        $path = DB::table('bukti_transaksi')->value('path_penyimpanan');
        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('nota', $path);
    }

    public static function berkasDitolak(): array
    {
        return [
            'tipe teks' => ['catatan.txt', 'halo', 'Bukti harus berformat PDF, JPG, atau PNG.'],
            'exe' => ['program.exe', "MZ\x90\x00", 'Bukti harus berformat PDF, JPG, atau PNG.'],
            'exe jadi jpg' => ['foto.jpg', "MZ\x90\x00", 'Isi berkas bukan PDF, JPG, atau PNG yang valid.'],
        ];
    }

    #[DataProvider('berkasDitolak')]
    public function test_berkas_salah_ditolak_dengan_pesan_jelas(string $nama, string $isi, string $pesan): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->unggah($id, $this->berkas($nama, $isi))
            ->assertUnprocessable()
            ->assertJsonPath('errors.bukti.0', $pesan);

        $this->assertTidakAdaBukti();
    }

    public function test_tepat_5_mb_diterima_dan_lebih_1_kb_ditolak(): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->unggah($id, $this->berkas('besar.pdf', str_pad(self::PDF, 5121 * 1024, 'A')))
            ->assertUnprocessable()
            ->assertJsonPath('errors.bukti.0', 'Ukuran bukti transaksi maksimal 5 MB.');
        $this->assertTidakAdaBukti();

        $this->unggah($id, $this->berkas('pas.pdf', str_pad(self::PDF, 5120 * 1024, 'A')))
            ->assertCreated();
    }

    public function test_tanpa_berkas_ditolak(): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));

        $this->unggah($id, null)
            ->assertUnprocessable()
            ->assertJsonPath('errors.bukti.0', 'Bukti transaksi wajib dipilih.');
    }

    public function test_transaksi_tidak_ada_atau_terhapus_ditolak(): void
    {
        $terhapus = $this->buatTransaksi(['dihapus_pada' => now()]);
        $this->actingAs($this->buatPengguna('Bendahara'));

        foreach ([$terhapus, 999999] as $id) {
            $this->unggah($id, $this->berkas('nota.pdf', self::PDF))->assertNotFound();
        }

        $this->assertTidakAdaBukti();
    }

    public static function bukanBendahara(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('bukanBendahara')]
    public function test_selain_bendahara_tidak_dapat_mengunggah(string $peran): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna($peran));

        $this->unggah($id, $this->berkas('nota.pdf', self::PDF))->assertForbidden();

        $this->assertTidakAdaBukti();
    }

    public function test_hanya_bendahara_dan_penasihat_yang_dapat_membuka_bukti(): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));
        $idBukti = $this->unggah($id, $this->berkas('nota.pdf', self::PDF))
            ->assertCreated()
            ->json('bukti.id_bukti_transaksi');
        $url = route('keuangan.transaksi.bukti.buka', [$id, $idBukti]);

        $this->get($url)->assertOk();

        // Wakil Ketua ikut hak baca Penasihat.
        $this->actingAs($this->buatPengguna('Penanggung Jawab'))->get($url)->assertOk();

        foreach (['Admin', 'Pimpinan Bidang', 'Anggota Bidang'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))->get($url)->assertForbidden();
        }

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_unggah_tanpa_token_csrf_ditolak(): void
    {
        $id = $this->buatTransaksi();
        $this->actingAs($this->buatPengguna('Bendahara'));

        // CSRF dilewati di env "testing", jadi dipindah ke "local" agar middleware aktif.
        $this->app->detectEnvironment(fn () => 'local');

        $this->unggah($id, $this->berkas('nota.pdf', self::PDF))->assertStatus(419);

        $this->assertTidakAdaBukti();
    }
}
