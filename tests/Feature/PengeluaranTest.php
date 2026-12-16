<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-026 (B-068): feature test pencatatan pengeluaran dan status pembayaran.
 */
class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idRekening;
    private int $idBidang;
    private int $idKategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji T026',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $this->bendahara = $this->buatPengguna('Bendahara', 'bendahara_t026');

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T026',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');

        $this->idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Keluar T026',
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');
    }

    private function buatPengguna(string $peran, string $username): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $this->idBidang,
        ]);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'nominal' => 250000,
            'keterangan' => 'Pembelian perlengkapan kegiatan',
            'id_bidang' => $this->idBidang,
            'id_kategori_keuangan' => $this->idKategori,
            'nomor_nota' => 'NOTA-T026-001',
        ], $ubah);
    }

    public function test_bendahara_berhasil_mencatat_pengeluaran(): void
    {
        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), $this->dataValid())
            ->assertCreated()
            ->assertJson([
                'jenis' => 'keluar',
                'status_posting' => 'belum_diposting',
            ]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'keluar',
            'keterangan' => 'Pembelian perlengkapan kegiatan',
            'nominal' => 250000,
            'status_pembayaran' => null,
            'status_posting' => 'belum_diposting',
            'dicatat_oleh' => $this->bendahara->id_pengguna,
        ]);
    }

    public function test_kategori_awal_digunakan_jika_kategori_tidak_diisi(): void
    {
        $idKategoriAwal = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Biaya Operasional',
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        $data = $this->dataValid();
        unset($data['id_kategori_keuangan']);

        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), $data)
            ->assertCreated();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_kategori_keuangan' => $idKategoriAwal,
            'jenis' => 'keluar',
        ]);
    }

    public function test_field_wajib_pengeluaran_divalidasi(): void
    {
        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'tanggal', 'id_rekening', 'nominal', 'keterangan',
            ]);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_nominal_nol_ditolak(): void
    {
        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), $this->dataValid([
                'nominal' => 0,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nominal');

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_kategori_pemasukan_ditolak_untuk_pengeluaran(): void
    {
        $kategoriMasuk = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Masuk T026',
            'jenis' => 'masuk',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), $this->dataValid([
                'id_kategori_keuangan' => $kategoriMasuk,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_kategori_keuangan');

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_rekening_nonaktif_ditolak(): void
    {
        $rekeningNonaktif = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Nonaktif T026',
            'jenis' => 'bank',
            'aktif' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');

        $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pengeluaran.store'), $this->dataValid([
                'id_rekening' => $rekeningNonaktif,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_rekening');
    }

    public function test_non_bendahara_tidak_bisa_mencatat_pengeluaran(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_t026');

        $this->actingAs($admin)
            ->postJson(route('keuangan.pengeluaran.store'), $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }
}
