<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuktiTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private Pengguna $penasihat;
    private int $idRekening;

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji Bukti Transaksi',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $idPeran = DB::table('peran')->where('nama_peran', 'Bendahara')->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Bendahara',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        $this->bendahara = Pengguna::create([
            'nama_lengkap' => 'Bendahara Uji Bukti',
            'nama_pengguna' => 'bendahara_bukti_test',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);

        $idPeranPenasihat = DB::table('peran')
            ->where('nama_peran', 'Penasihat')
            ->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Penasihat',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        $this->penasihat = Pengguna::create([
            'nama_lengkap' => 'Penasihat Uji Bukti',
            'nama_pengguna' => 'penasihat_bukti_test',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeranPenasihat,
            'id_bidang' => $idBidang,
        ]);

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji Bukti',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');
    }

    private function buatTransaksi(string $statusPosting = 'belum_diposting'): int
    {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => 'keluar',
            'keterangan' => 'Transaksi uji bukti',
            'nominal' => 150000,
            'status_pembayaran' => null,
            'status_posting' => $statusPosting,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'dihapus_pada' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_transaksi_keuangan');
    }

    public function test_bendahara_berhasil_mengunggah_pdf(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $response = $this->actingAs($this->bendahara)
            ->post(route('keuangan.transaksi.bukti.store', $idTransaksi), [
                'bukti' => UploadedFile::fake()->createWithContent(
                    'nota.pdf',
                    self::PDF
                ),
            ]);

        $response->assertCreated()
            ->assertJsonPath('bukti.id_transaksi_keuangan', $idTransaksi)
            ->assertJsonPath('bukti.nama_asli', 'nota.pdf')
            ->assertJsonPath('bukti.mime_type', 'application/pdf');

        $idBukti = $response->json('bukti.id_bukti_transaksi');

        $this->assertDatabaseHas('bukti_transaksi', [
            'id_bukti_transaksi' => $idBukti,
            'id_transaksi_keuangan' => $idTransaksi,
            'nama_asli' => 'nota.pdf',
            'mime_type' => 'application/pdf',
            'diunggah_oleh' => $this->bendahara->id_pengguna,
        ]);

        $path = DB::table('bukti_transaksi')
            ->where('id_bukti_transaksi', $idBukti)
            ->value('path_penyimpanan');

        Storage::disk('local')->assertExists($path);
    }

    public function test_transaksi_yang_sudah_diposting_ditolak(): void
    {
        $idTransaksi = $this->buatTransaksi('diposting');

        $this->actingAs($this->bendahara)
            ->post(route('keuangan.transaksi.bukti.store', $idTransaksi), [
                'bukti' => UploadedFile::fake()->createWithContent(
                    'nota.pdf',
                    self::PDF
                ),
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('bukti_transaksi', 0);
    }

    public function test_file_palsu_ditolak(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $this->actingAs($this->bendahara)
            ->post(route('keuangan.transaksi.bukti.store', $idTransaksi), [
                'bukti' => UploadedFile::fake()->createWithContent(
                    'palsu.pdf',
                    'Ini bukan PDF'
                ),
            ])
            ->assertSessionHasErrors('bukti');

        $this->assertDatabaseCount('bukti_transaksi', 0);
    }


    public function test_penasihat_dapat_membaca_bukti_pdf(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $path = 'bukti-transaksi/'.$idTransaksi.'/fixture.pdf';
        Storage::disk('local')->put($path, self::PDF);

        $idBukti = DB::table('bukti_transaksi')->insertGetId([
            'id_transaksi_keuangan' => $idTransaksi,
            'nama_asli' => 'nota-uji.pdf',
            'path_penyimpanan' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen(self::PDF),
            'diunggah_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bukti_transaksi');

        $response = $this->actingAs($this->penasihat)
            ->get(route('keuangan.transaksi.bukti.buka', [
                'idTransaksi' => $idTransaksi,
                'idBukti' => $idBukti,
            ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertSame(self::PDF, $response->streamedContent());
    }

    public function test_bukti_dari_transaksi_lain_tidak_dapat_dibaca(): void
    {
        $idTransaksiPertama = $this->buatTransaksi();
        $idTransaksiKedua = $this->buatTransaksi();

        $path = 'bukti-transaksi/'.$idTransaksiPertama.'/fixture.pdf';
        Storage::disk('local')->put($path, self::PDF);

        $idBukti = DB::table('bukti_transaksi')->insertGetId([
            'id_transaksi_keuangan' => $idTransaksiPertama,
            'nama_asli' => 'nota-uji.pdf',
            'path_penyimpanan' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen(self::PDF),
            'diunggah_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bukti_transaksi');

        $this->actingAs($this->penasihat)
            ->get(route('keuangan.transaksi.bukti.buka', [
                'idTransaksi' => $idTransaksiKedua,
                'idBukti' => $idBukti,
            ]))
            ->assertNotFound();
    }



    public function test_unggahan_melebihi_5_mb_ditolak(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $response = $this->actingAs($this->bendahara)
            ->post(route('keuangan.transaksi.bukti.store', $idTransaksi), [
                'bukti' => UploadedFile::fake()->create(
                    'nota.pdf',
                    5121,
                    'application/pdf'
                ),
            ]);

        $response->assertSessionHasErrors('bukti');

        $this->assertDatabaseCount('bukti_transaksi', 0);
    }

    public function test_pengguna_tanpa_login_ditolak_mengunggah_bukti(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $this->post(route('keuangan.transaksi.bukti.store', $idTransaksi), [
            'bukti' => UploadedFile::fake()->createWithContent(
                'nota.pdf',
                self::PDF
            ),
        ])->assertStatus(302);

        $this->assertDatabaseCount('bukti_transaksi', 0);
    }



    private function buatBuktiUntukDaftar(int $idTransaksi, string $nama): void
    {
        $path = 'bukti-transaksi/'.$idTransaksi.'/'.str_replace(' ', '-', $nama);

        Storage::disk('local')->put($path, self::PDF);

        DB::table('bukti_transaksi')->insert([
            'id_transaksi_keuangan' => $idTransaksi,
            'nama_asli' => $nama,
            'path_penyimpanan' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen(self::PDF),
            'diunggah_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_bendahara_dapat_melihat_daftar_bukti_transaksi(): void
    {
        $idTransaksi = $this->buatTransaksi();
        $idTransaksiLain = $this->buatTransaksi();

        $this->buatBuktiUntukDaftar($idTransaksi, 'nota-target.pdf');
        $this->buatBuktiUntukDaftar($idTransaksiLain, 'nota-transaksi-lain.pdf');

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.bukti.index', $idTransaksi))
            ->assertOk()
            ->assertSee('Bukti Transaksi')
            ->assertSee('nota-target.pdf')
            ->assertDontSee('nota-transaksi-lain.pdf');
    }

    public function test_penasihat_dapat_melihat_daftar_bukti_transaksi(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $this->buatBuktiUntukDaftar($idTransaksi, 'nota-penasihat.pdf');

        $this->actingAs($this->penasihat)
            ->get(route('keuangan.transaksi.bukti.index', $idTransaksi))
            ->assertOk()
            ->assertSee('Bukti Transaksi')
            ->assertSee('nota-penasihat.pdf');
    }

    public function test_role_selain_bendahara_dan_penasihat_ditolak_dari_daftar_bukti(): void
    {
        $idTransaksi = $this->buatTransaksi();

        $idPeran = DB::table('peran')->where('nama_peran', 'Anggota Bidang')->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Anggota Bidang',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        $anggota = Pengguna::create([
            'nama_lengkap' => 'Anggota Uji Bukti',
            'nama_pengguna' => 'anggota_bukti_test',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);

        $this->actingAs($anggota)
            ->get(route('keuangan.transaksi.bukti.index', $idTransaksi))
            ->assertForbidden();
    }

    public function test_daftar_bukti_transaksi_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.bukti.index', 999999))
            ->assertNotFound();
    }

}
