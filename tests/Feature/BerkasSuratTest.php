<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-065 (B-037): feature test berkas surat.
 * Mencakup US-070 dan US-206 serta AC B-037 no. 1, 3, 4, 5 (sisi server), 6, 7, 9.
 * AC no. 2 (tombol 'Lihat berkas'/'Belum ada berkas') dan no. 8 (ponsel 375 px)
 * adalah urusan tampilan, bukan endpoint, jadi dicek di uji manual T-066.
 */
class BerkasSuratTest extends TestCase
{
    use RefreshDatabase;

    private const ISI_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    // ===== helper =====

    private function disk(string $nama = 'local'): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($nama);

        return $disk;
    }

    private function buatPengguna(string $namaPeran, string $username): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function admin(string $username = 'admin.berkas'): Pengguna
    {
        return $this->buatPengguna('Admin', $username);
    }

    private function buatSurat(string $jenis, int $dibuatOleh): int
    {
        $unik = uniqid($jenis . '-');

        if ($jenis === 'masuk') {
            return DB::table('surat_masuk')->insertGetId([
                'nomor_agenda' => 'AG-' . $unik,
                'nomor_surat' => 'NS-' . $unik,
                'asal_surat' => 'Instansi Uji',
                'tanggal_surat' => '2026-01-10',
                'tanggal_diterima' => '2026-01-11',
                'lampiran' => '1 berkas',
                'perihal' => 'Perihal uji',
                'dibuat_oleh' => $dibuatOleh,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_surat_masuk');
        }

        return DB::table('surat_keluar')->insertGetId([
            'nomor_surat' => 'NS-' . $unik,
            'tanggal' => '2026-01-12',
            'tujuan' => 'Tujuan Uji',
            'perihal' => 'Perihal uji',
            'status_terkirim' => 'belum',
            'dibuat_oleh' => $dibuatOleh,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_surat_keluar');
    }

    private function tabel(string $jenis): string
    {
        return $jenis === 'masuk' ? 'surat_masuk' : 'surat_keluar';
    }

    private function kunci(string $jenis): string
    {
        return $jenis === 'masuk' ? 'id_surat_masuk' : 'id_surat_keluar';
    }

    private function barisSurat(string $jenis, int $id): object
    {
        return DB::table($this->tabel($jenis))->where($this->kunci($jenis), $id)->first();
    }

    private function pdfValid(string $nama = 'surat.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, self::ISI_PDF);
    }

    private function urlBerkas(string $jenis, int|string $id): string
    {
        return "/surat/{$jenis}/{$id}/berkas";
    }

    /** Pasang berkas langsung ke disk dan DB (tanpa lewat endpoint unggah). */
    private function siapkanBerkas(string $jenis, int $id, string $isi = self::ISI_PDF, string $namaAsli = 'surat-asli.pdf'): string
    {
        $path = "berkas-surat/{$jenis}/" . uniqid('acak') . '.pdf';
        $this->disk()->put($path, $isi);

        DB::table($this->tabel($jenis))->where($this->kunci($jenis), $id)->update([
            'berkas_nama_asli' => $namaAsli,
            'berkas_path' => $path,
            'berkas_ukuran' => strlen($isi),
            'berkas_mime' => 'application/pdf',
            'berkas_diunggah_oleh' => DB::table('pengguna')->value('id_pengguna'),
            'berkas_diunggah_pada' => now(),
        ]);

        return $path;
    }

    private function semuaBerkasDiDisk(): array
    {
        return $this->disk()->allFiles('berkas-surat');
    }

    public static function jenisSurat(): array
    {
        return ['surat masuk' => ['masuk'], 'surat keluar' => ['keluar']];
    }

    // ===== unggah: berhasil (AC 1) =====

    #[DataProvider('jenisSurat')]
    public function test_admin_dapat_unggah_pdf_valid_dan_tertaut_pada_surat(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);

        $respons = $this->actingAs($admin)
            ->postJson($this->urlBerkas($jenis, $id), ['berkas' => $this->pdfValid('surat.pdf')])
            ->assertOk()
            ->assertJsonPath('jenis', $jenis)
            ->assertJsonPath('id_surat', $id)
            ->assertJsonPath('berkas.nama_asli', 'surat.pdf');

        $baris = $this->barisSurat($jenis, $id);

        $this->assertSame('surat.pdf', $baris->berkas_nama_asli);
        $this->assertSame('application/pdf', $baris->berkas_mime);
        $this->assertSame(strlen(self::ISI_PDF), (int) $baris->berkas_ukuran);
        $this->assertSame($admin->id_pengguna, (int) $baris->berkas_diunggah_oleh);
        $this->assertNotNull($baris->berkas_diunggah_pada);
        $this->assertStringStartsWith("berkas-surat/{$jenis}/", $baris->berkas_path);
        $this->disk()->assertExists($baris->berkas_path);

        // Path di disk tidak boleh bocor ke klien.
        $this->assertStringNotContainsString('berkas-surat/', $respons->getContent());
        $this->assertStringNotContainsString('berkas_path', $respons->getContent());
    }

    public function test_unggah_pada_surat_masuk_tidak_memengaruhi_surat_keluar(): void
    {
        $admin = $this->admin();
        $idMasuk = $this->buatSurat('masuk', $admin->id_pengguna);
        $idKeluar = $this->buatSurat('keluar', $admin->id_pengguna);

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $idMasuk), ['berkas' => $this->pdfValid()])
            ->assertOk();

        $this->assertNotNull($this->barisSurat('masuk', $idMasuk)->berkas_path);
        $this->assertNull($this->barisSurat('keluar', $idKeluar)->berkas_path);
        $this->assertSame(0, DB::table('surat_keluar')->whereNotNull('berkas_path')->count());
    }

    public function test_unggah_lewat_form_biasa_redirect_dengan_pesan_sukses(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $this->actingAs($admin)
            ->post($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertRedirect(route('surat.index', ['jenis' => 'masuk']))
            ->assertSessionHas('sukses', 'Berkas surat berhasil diunggah.');
    }

    public function test_pdf_tepat_di_batas_5_mb_diterima(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $isi = '%PDF-1.4' . str_repeat('a', (5120 * 1024) - 8);
        $this->assertSame(5120 * 1024, strlen($isi));

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), [
                'berkas' => UploadedFile::fake()->createWithContent('batas.pdf', $isi),
            ])
            ->assertOk();
    }

    // ===== unggah: ditolak (AC 3) =====

    private function assertUnggahDitolak(string $jenis, int $id, UploadedFile $berkas): void
    {
        $this->postJson($this->urlBerkas($jenis, $id), ['berkas' => $berkas])
            ->assertStatus(422)
            ->assertJsonValidationErrors('berkas');

        // Catatan surat tetap tanpa berkas dan tidak ada berkas yatim.
        $this->assertNull($this->barisSurat($jenis, $id)->berkas_path);
        $this->assertNull($this->barisSurat($jenis, $id)->berkas_nama_asli);
        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    #[DataProvider('jenisSurat')]
    public function test_berkas_bukan_pdf_ditolak(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);
        $this->actingAs($admin);

        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('catatan.txt', 'isi teks biasa'));
        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('foto.png', "\x89PNG\r\n\x1a\n" . str_repeat('x', 50)));
        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('program.exe', "MZ\x90\x00" . str_repeat("\x00", 50)));
    }

    #[DataProvider('jenisSurat')]
    public function test_berkas_yang_hanya_diganti_ekstensi_menjadi_pdf_ditolak(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);
        $this->actingAs($admin);

        // .exe dan .docx (ZIP) yang dinamai .pdf
        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('virus.pdf', "MZ\x90\x00" . str_repeat("\x00", 50)));
        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('dokumen.pdf', "PK\x03\x04" . str_repeat("\x00", 50)));
        $this->assertUnggahDitolak($jenis, $id, UploadedFile::fake()->createWithContent('teks.pdf', 'ini hanya teks biasa'));
    }

    public function test_berkas_melebihi_batas_ukuran_ditolak_dengan_pesan_jelas(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $isi = '%PDF-1.4' . str_repeat('a', (5120 * 1024) + 1);

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), [
                'berkas' => UploadedFile::fake()->createWithContent('besar.pdf', $isi),
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.berkas.0', 'Ukuran berkas maksimal 5 MB.');

        $this->assertNull($this->barisSurat('masuk', $id)->berkas_path);
        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    public function test_unggah_tanpa_memilih_berkas_ditolak(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), [])
            ->assertStatus(422)
            ->assertJsonPath('errors.berkas.0', 'Berkas wajib dipilih.');
    }

    public function test_unggah_pada_surat_yang_tidak_ada_atau_jenis_salah_menghasilkan_404(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->postJson($this->urlBerkas('masuk', 9999), ['berkas' => $this->pdfValid()])->assertNotFound();
        $this->postJson($this->urlBerkas('keluar', 9999), ['berkas' => $this->pdfValid()])->assertNotFound();
        $this->postJson($this->urlBerkas('lainnya', 1), ['berkas' => $this->pdfValid()])->assertNotFound();

        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    // ===== keamanan penyimpanan (AC 4, AC 5) =====

    public function test_berkas_disimpan_dengan_nama_acak_di_luar_folder_publik(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid('../../evil<script>.pdf')])
            ->assertOk();

        $path = $this->barisSurat('masuk', $id)->berkas_path;

        $this->assertStringNotContainsString('evil', $path);
        $this->assertStringNotContainsString('..', $path);
        $this->assertStringNotContainsString('script', $path);
        $this->assertMatchesRegularExpression('#^berkas-surat/masuk/[A-Za-z0-9]{20,}\.pdf$#', $path);

        // Tidak ada di disk publik, dan disk 'local' bukan folder publik.
        $this->disk('public')->assertMissing($path);
        $this->assertStringNotContainsString(
            str_replace('\\', '/', public_path()),
            str_replace('\\', '/', (string) config('filesystems.disks.local.root'))
        );
    }

    public function test_dua_unggahan_dengan_nama_sama_mendapat_path_berbeda(): void
    {
        $admin = $this->admin();
        $a = $this->buatSurat('masuk', $admin->id_pengguna);
        $b = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->actingAs($admin);

        $this->postJson($this->urlBerkas('masuk', $a), ['berkas' => $this->pdfValid('sama.pdf')])->assertOk();
        $this->postJson($this->urlBerkas('masuk', $b), ['berkas' => $this->pdfValid('sama.pdf')])->assertOk();

        $this->assertNotSame(
            $this->barisSurat('masuk', $a)->berkas_path,
            $this->barisSurat('masuk', $b)->berkas_path
        );
    }

    public function test_akses_langsung_ke_path_berkas_ditolak(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $path = $this->siapkanBerkas('masuk', $id);

        // Tanpa lewat endpoint, path berkas tidak melayani apa pun.
        // Route bawaan /storage/... untuk disk local menjawab 403 (bukan 404), keduanya berarti ditolak.
        $urlLangsung = [
            '/' . $path,
            '/storage/' . $path,
            '/storage/app/private/' . $path,
        ];

        // Tamu
        foreach ($urlLangsung as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [403, 404], "Tamu: {$url} seharusnya ditolak.");
        }

        // Admin sekalipun tidak boleh lewat path langsung
        $this->actingAs($admin);
        foreach ($urlLangsung as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [403, 404], "Admin: {$url} seharusnya ditolak.");
        }
    }

    // ===== RBAC (AC 4) =====

    #[DataProvider('jenisSurat')]
    public function test_peran_selain_admin_ditolak_unggah_dan_buka(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);

        foreach (['Sekretariat', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang', 'Bendahara'] as $i => $namaPeran) {
            $akun = $this->buatPengguna($namaPeran, 'peran.berkas.' . $i);

            $this->actingAs($akun)
                ->postJson($this->urlBerkas($jenis, $id), ['berkas' => $this->pdfValid()])
                ->assertForbidden();

            $this->actingAs($akun)
                ->getJson($this->urlBerkas($jenis, $id))
                ->assertForbidden();
        }

        $this->assertNull($this->barisSurat($jenis, $id)->berkas_path);
        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    public function test_peran_selain_admin_tidak_dapat_membaca_isi_berkas_yang_sudah_ada(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->siapkanBerkas('masuk', $id);

        $anggota = $this->buatPengguna('Anggota Bidang', 'anggota.baca');

        $this->actingAs($anggota)
            ->get($this->urlBerkas('masuk', $id))
            ->assertForbidden();
    }

    public function test_tanpa_sesi_ditolak_unggah_dan_buka(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->siapkanBerkas('masuk', $id);

        $this->postJson($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])->assertUnauthorized();
        $this->getJson($this->urlBerkas('masuk', $id))->assertUnauthorized();

        // Permintaan biasa diarahkan ke halaman login.
        $this->get($this->urlBerkas('masuk', $id))->assertRedirect(route('login'));
    }

    // ===== ganti berkas (AC 6) =====

    #[DataProvider('jenisSurat')]
    public function test_ganti_berkas_menggantikan_berkas_lama_dan_hanya_satu_yang_aktif(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);
        $this->actingAs($admin);

        $this->postJson($this->urlBerkas($jenis, $id), ['berkas' => $this->pdfValid('lama.pdf')])->assertOk();
        $pathLama = $this->barisSurat($jenis, $id)->berkas_path;
        $this->disk()->assertExists($pathLama);

        $this->postJson($this->urlBerkas($jenis, $id), ['berkas' => $this->pdfValid('baru.pdf')])->assertOk();
        $baris = $this->barisSurat($jenis, $id);

        $this->assertNotSame($pathLama, $baris->berkas_path);
        $this->assertSame('baru.pdf', $baris->berkas_nama_asli);
        $this->disk()->assertMissing($pathLama);
        $this->disk()->assertExists($baris->berkas_path);
        $this->assertSame([$baris->berkas_path], $this->semuaBerkasDiDisk());
    }

    public function test_unggah_ulang_yang_ditolak_tidak_mengubah_berkas_lama(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $pathLama = $this->siapkanBerkas('masuk', $id, namaAsli: 'lama.pdf');
        $this->actingAs($admin);

        $this->postJson($this->urlBerkas('masuk', $id), [
            'berkas' => UploadedFile::fake()->createWithContent('virus.pdf', "MZ\x90\x00"),
        ])->assertStatus(422);

        $baris = $this->barisSurat('masuk', $id);
        $this->assertSame($pathLama, $baris->berkas_path);
        $this->assertSame('lama.pdf', $baris->berkas_nama_asli);
        $this->disk()->assertExists($pathLama);
    }

    // ===== gagal di tengah jalan (AC 7) =====

    private function gagalkanUpdateBerkas(): void
    {
        // Query update berkas sempat berjalan di dalam transaksi, lalu galat dilempar:
        // transaksi harus di-rollback dan berkas baru dibersihkan dari disk.
        DB::listen(function ($query) {
            if (stripos($query->sql, 'update') === 0 && str_contains($query->sql, 'berkas_path')) {
                throw new \RuntimeException('Simulasi galat server saat menyimpan.');
            }
        });
    }

    public function test_unggah_gagal_di_tengah_jalan_tidak_meninggalkan_berkas_yatim(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        Log::spy();

        $this->gagalkanUpdateBerkas();

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertStatus(500)
            ->assertJsonPath('pesan', 'Berkas surat belum bisa disimpan. Silakan coba lagi.');

        $baris = $this->barisSurat('masuk', $id);
        $this->assertNull($baris->berkas_path);
        $this->assertNull($baris->berkas_nama_asli);
        $this->assertSame([], $this->semuaBerkasDiDisk());

        Log::shouldHaveReceived('error')->once();
    }

    public function test_ganti_berkas_gagal_di_tengah_jalan_berkas_lama_tetap_utuh(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $pathLama = $this->siapkanBerkas('masuk', $id, namaAsli: 'lama.pdf');

        $this->gagalkanUpdateBerkas();

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid('baru.pdf')])
            ->assertStatus(500);

        $baris = $this->barisSurat('masuk', $id);
        $this->assertSame($pathLama, $baris->berkas_path);
        $this->assertSame('lama.pdf', $baris->berkas_nama_asli);
        $this->assertSame([$pathLama], $this->semuaBerkasDiDisk());
    }

    public function test_pesan_galat_tidak_membocorkan_detail_teknis(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->gagalkanUpdateBerkas();

        $isi = $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertStatus(500)
            ->getContent();

        $this->assertStringNotContainsString('Simulasi galat', $isi);
        $this->assertStringNotContainsString('RuntimeException', $isi);
        $this->assertStringNotContainsString('berkas_path', $isi);
    }

    // ===== buka berkas (US-206, AC 2, AC 4) =====

    #[DataProvider('jenisSurat')]
    public function test_admin_dapat_membuka_berkas_langsung_dari_sistem(string $jenis): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat($jenis, $admin->id_pengguna);
        $this->siapkanBerkas($jenis, $id, self::ISI_PDF, 'surat-resmi.pdf');

        $respons = $this->actingAs($admin)
            ->get($this->urlBerkas($jenis, $id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringStartsWith('application/pdf', $respons->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $respons->headers->get('Content-Disposition'));
        $this->assertSame(self::ISI_PDF, $respons->streamedContent());
    }

    public function test_buka_berkas_tidak_mengarahkan_ke_tautan_luar(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->siapkanBerkas('masuk', $id);

        $respons = $this->actingAs($admin)->get($this->urlBerkas('masuk', $id))->assertOk();

        $this->assertFalse($respons->isRedirect());
        $this->assertNull($respons->headers->get('Location'));
        $this->assertStringNotContainsString('drive.google', (string) $respons->headers);
    }

    public function test_buka_berkas_pada_surat_tanpa_berkas_menghasilkan_404(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);

        $this->actingAs($admin)
            ->getJson($this->urlBerkas('masuk', $id))
            ->assertNotFound();
    }

    public function test_buka_berkas_pada_surat_yang_tidak_ada_atau_jenis_salah_menghasilkan_404(): void
    {
        $this->actingAs($this->admin());

        $this->getJson($this->urlBerkas('masuk', 9999))->assertNotFound();
        $this->getJson($this->urlBerkas('keluar', 9999))->assertNotFound();
        $this->getJson($this->urlBerkas('lainnya', 1))->assertNotFound();
    }

    public function test_berkas_tercatat_tetapi_hilang_dari_disk_menghasilkan_404_dan_dicatat_peringatan(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $path = $this->siapkanBerkas('masuk', $id);
        $this->disk()->delete($path);
        Log::spy();

        $this->actingAs($admin)
            ->getJson($this->urlBerkas('masuk', $id))
            ->assertNotFound();

        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('info');
    }

    public function test_nama_asli_berbahaya_tidak_merusak_header_unduhan(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->siapkanBerkas('masuk', $id, self::ISI_PDF, "a\"b;<script>alert(1).pdf");

        $respons = $this->actingAs($admin)->get($this->urlBerkas('masuk', $id))->assertOk();

        $disposisi = $respons->headers->get('Content-Disposition');
        $this->assertStringStartsWith('inline', $disposisi);
        $this->assertStringNotContainsString("\n", $disposisi);
        $this->assertStringNotContainsString("\r", $disposisi);
    }

    // ===== log (AC 5) =====

    public function test_unggah_tercatat_di_log_tanpa_isi_dan_tanpa_nama_berkas(): void
    {
        $admin = $this->admin('admin.log.unggah');
        $id = $this->buatSurat('keluar', $admin->id_pengguna);
        Log::spy();

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('keluar', $id), ['berkas' => $this->pdfValid('rahasia-banget.pdf')])
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($admin, $id) {
                $json = json_encode($konteks);

                return $pesan === 'Berkas surat diunggah'
                    && $konteks['pengguna_id'] === $admin->id_pengguna
                    && $konteks['jenis'] === 'keluar'
                    && $konteks['id_surat'] === $id
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'rahasia-banget')
                    && ! str_contains($json, 'berkas-surat/')
                    && ! str_contains($json, '%PDF');
            })
            ->once();
    }

    public function test_buka_berkas_tercatat_di_log_tanpa_isi_dan_tanpa_nama_berkas(): void
    {
        $admin = $this->admin('admin.log.buka');
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->siapkanBerkas('masuk', $id, self::ISI_PDF, 'rahasia-banget.pdf');
        Log::spy();

        $this->actingAs($admin)->get($this->urlBerkas('masuk', $id))->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($admin, $id) {
                $json = json_encode($konteks);

                return $pesan === 'Berkas surat dibuka'
                    && $konteks['pengguna_id'] === $admin->id_pengguna
                    && $konteks['jenis'] === 'masuk'
                    && $konteks['id_surat'] === $id
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'rahasia-banget')
                    && ! str_contains($json, 'berkas-surat/')
                    && ! str_contains($json, '%PDF');
            })
            ->once();
    }

    public function test_unggah_yang_ditolak_tidak_dicatat_sebagai_berhasil(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        Log::spy();

        $this->actingAs($admin)
            ->postJson($this->urlBerkas('masuk', $id), [
                'berkas' => UploadedFile::fake()->createWithContent('virus.pdf', "MZ\x90\x00"),
            ])
            ->assertStatus(422);

        Log::shouldNotHaveReceived('info');
    }

    // ===== CSRF (AC 9) =====

    /**
     * Laravel melewati verifikasi CSRF saat unit test. Lingkungan dipindah ke 'local'
     * hanya untuk uji ini supaya middleware CSRF aktif seperti di produksi.
     */
    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_unggah_tanpa_token_csrf_ditolak(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->post($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertStatus(419);

        $this->assertNull($this->barisSurat('masuk', $id)->berkas_path);
        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    public function test_unggah_dengan_token_csrf_salah_ditolak(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->post($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertStatus(419);

        $this->assertNull($this->barisSurat('masuk', $id)->berkas_path);
        $this->assertSame([], $this->semuaBerkasDiDisk());
    }

    public function test_unggah_dengan_token_csrf_benar_diterima(): void
    {
        $admin = $this->admin();
        $id = $this->buatSurat('masuk', $admin->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->post($this->urlBerkas('masuk', $id), ['berkas' => $this->pdfValid()])
            ->assertRedirect(route('surat.index', ['jenis' => 'masuk']));

        $this->assertNotNull($this->barisSurat('masuk', $id)->berkas_path);
    }
}