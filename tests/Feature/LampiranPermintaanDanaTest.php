<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LampiranPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(
        string $peran,
        ?int $idBidang,
        string $username
    ): Pengguna {
        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->buatPeran($peran),
            'id_bidang' => $idBidang,
        ]);
    }

    private function siapkan(string $namaBidang = 'Pendidikan'): array
    {
        $bidang = $this->buatBidang($namaBidang);
        $anggota = $this->buatPengguna(
            'Anggota Bidang',
            $bidang,
            'anggota_' . strtolower($namaBidang)
        );

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Uji Lampiran',
            'tujuan' => 'Tujuan program uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 5000000,
            'keterangan' => null,
            'status' => 'Disetujui',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan Uji Lampiran',
            'tanggal_mulai' => '2026-11-12',
            'tanggal_selesai' => '2026-11-15',
            'deskripsi' => 'Deskripsi kegiatan uji.',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $kategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Lampiran ' . uniqid(),
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        $permintaan = DB::table('permintaan_dana')->insertGetId([
            'id_bidang' => $bidang,
            'id_kegiatan' => $kegiatan,
            'diajukan_oleh' => $anggota->id_pengguna,
            'tanggal' => '2026-12-09',
            'nomor_nota' => 'NOTA-' . uniqid(),
            'nominal' => 1500000,
            'peruntukan' => 'Pembelian konsumsi kegiatan.',
            'id_kategori_keuangan' => $kategori,
            'status' => 'diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_permintaan_dana');

        return compact('bidang', 'anggota', 'permintaan');
    }

    private function unggah(Pengguna $anggota, int $idPermintaan, UploadedFile $file)
    {
        return $this->actingAs($anggota)->postJson(
            route('permintaan-dana.lampiran.store', $idPermintaan),
            ['lampiran' => $file]
        );
    }

    public function test_anggota_bidang_berhasil_mengunggah_pdf(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $file = UploadedFile::fake()->createWithContent(
            'dokumen.pdf',
            "%PDF-1.4\nDokumen PDF uji\n%%EOF"
        );

        $response = $this->unggah($s['anggota'], $s['permintaan'], $file);

        $response->assertCreated();

        $lampiran = DB::table('lampiran_permintaan_dana')
            ->where('id_permintaan_dana', $s['permintaan'])
            ->first();

        $this->assertNotNull($lampiran);
        $this->assertSame('dokumen.pdf', $lampiran->nama_asli);
        $this->assertSame($s['anggota']->id_pengguna, (int) $lampiran->diunggah_oleh);
        Storage::disk('local')->assertExists($lampiran->path_penyimpanan);
    }

    public function test_anggota_bidang_berhasil_mengunggah_jpg_dan_png(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $jpg = UploadedFile::fake()->image('foto.jpg');
        $this->unggah($s['anggota'], $s['permintaan'], $jpg)->assertCreated();

        $png = UploadedFile::fake()->image('foto.png');
        $this->unggah($s['anggota'], $s['permintaan'], $png)->assertCreated();

        $this->assertSame(
            2,
            DB::table('lampiran_permintaan_dana')
                ->where('id_permintaan_dana', $s['permintaan'])
                ->count()
        );
    }

    public function test_tipe_file_selain_pdf_jpg_jpeg_png_ditolak(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $file = UploadedFile::fake()->create('dokumen.txt', 100, 'text/plain');

        $this->unggah($s['anggota'], $s['permintaan'], $file)
            ->assertUnprocessable();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

    public function test_file_pdf_melebihi_batas_5_mb_ditolak(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $file = UploadedFile::fake()->createWithContent(
            'terlalu_besar.pdf',
            "%PDF-1.4\n" . str_repeat('A', 5 * 1024 * 1024 + 100)
        );

        $this->unggah($s['anggota'], $s['permintaan'], $file)
            ->assertUnprocessable();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

    public function test_ekstensi_pdf_dengan_konten_bukan_pdf_ditolak(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $file = UploadedFile::fake()->createWithContent(
            'dokumen_palsu.pdf',
            'Ini sebenarnya hanya teks biasa, bukan dokumen PDF.'
        );

        $this->unggah($s['anggota'], $s['permintaan'], $file)
            ->assertUnprocessable();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

    public function test_anggota_bidang_lain_tidak_dapat_mengunggah_lampiran(): void
    {
        Storage::fake('local');
        $s = $this->siapkan('Pendidikan');

        $bidangLain = $this->buatBidang('Ekonomi');
        $anggotaLain = $this->buatPengguna(
            'Anggota Bidang',
            $bidangLain,
            'anggota_ekonomi'
        );

        $file = UploadedFile::fake()->createWithContent(
            'dokumen.pdf',
            "%PDF-1.4\nDokumen PDF uji\n%%EOF"
        );

        $this->unggah($anggotaLain, $s['permintaan'], $file)
            ->assertForbidden();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

    public function test_peran_selain_anggota_bidang_tidak_dapat_mengunggah(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $bendahara = $this->buatPengguna(
            'Bendahara',
            $s['bidang'],
            'bendahara_lampiran'
        );

        $file = UploadedFile::fake()->createWithContent(
            'dokumen.pdf',
            "%PDF-1.4\nDokumen PDF uji\n%%EOF"
        );

        $this->unggah($bendahara, $s['permintaan'], $file)
            ->assertForbidden();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

    public function test_pengguna_tanpa_login_tidak_dapat_mengunggah(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();

        $file = UploadedFile::fake()->createWithContent(
            'dokumen.pdf',
            "%PDF-1.4\nDokumen PDF uji\n%%EOF"
        );

        $this->postJson(
            route('permintaan-dana.lampiran.store', $s['permintaan']),
            ['lampiran' => $file]
        )->assertUnauthorized();

        $this->assertDatabaseCount('lampiran_permintaan_dana', 0);
    }

        private function buatLampiran(array $s): int
    {
        $path = "lampiran-permintaan-dana/{$s['permintaan']}/rab.pdf";
        Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");

        return DB::table('lampiran_permintaan_dana')->insertGetId([
            'id_permintaan_dana' => $s['permintaan'],
            'nama_asli' => 'rab_kegiatan.pdf',
            'path_penyimpanan' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 15,
            'diunggah_oleh' => $s['anggota']->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_lampiran_permintaan_dana');
    }

    public function test_bendahara_melihat_nama_lampiran_di_semua_status(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();
        $this->buatLampiran($s);
        $bendahara = $this->buatPengguna('Bendahara', null, 'bendahara_detail');

        foreach (['diajukan', 'disetujui', 'dicairkan'] as $status) {
            DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $s['permintaan'])
                ->update(['status' => $status]);

            $this->actingAs($bendahara)
                ->get(route('keuangan.permintaan-dana.show', $s['permintaan']))
                ->assertOk()
                ->assertSee('rab_kegiatan.pdf');
        }
    }

    public function test_admin_tidak_dapat_melihat_lampiran(): void
    {
        Storage::fake('local');
        $s = $this->siapkan();
        $idLampiran = $this->buatLampiran($s);
        $admin = $this->buatPengguna('Admin', null, 'admin_lampiran');

        $this->actingAs($admin)
            ->getJson(route('permintaan-dana.lampiran.store', $s['permintaan']) . '/' . $idLampiran)
            ->assertForbidden();
    }
}
