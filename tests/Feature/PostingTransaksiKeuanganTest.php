<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-094 (B-070): feature test posting transaksi keuangan.
 */
class PostingTransaksiKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idRekening;

    protected function setUp(): void
    {
        parent::setUp();

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji T094',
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
            'nama_lengkap' => 'Bendahara T094',
            'nama_pengguna' => 'bendahara_t094',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T094',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');
    }

    private function buatTransaksi(
        string $jenis = 'keluar',
        string $statusPosting = 'belum_diposting',
        ?string $statusPembayaran = null,
        ?string $dihapusPada = null
    ): int {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => $jenis,
            'keterangan' => 'Transaksi uji posting',
            'nominal' => 150000,
            'status_pembayaran' => $statusPembayaran,
            'status_posting' => $statusPosting,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_transaksi_keuangan');
    }

    private function posting(int $id, array $data = [], ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->postJson(route('keuangan.transaksi.posting', $id), $data);
    }

    public function test_bendahara_berhasil_memposting_pengeluaran(): void
    {
        $id = $this->buatTransaksi();

        $this->posting($id)
            ->assertOk()
            ->assertJson([
                'id_transaksi_keuangan' => $id,
                'status_posting' => 'diposting',
            ]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'diposting',
            'diposting_oleh' => $this->bendahara->id_pengguna,
        ]);

        $this->assertNotNull(DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $id)
            ->value('diposting_pada'));
    }

    public function test_pemasukan_lunas_dapat_diposting(): void
    {
        $id = $this->buatTransaksi('masuk', 'belum_diposting', 'lunas');

        $this->posting($id)->assertOk();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'diposting',
        ]);
    }

    public function test_pemasukan_belum_lunas_tidak_dapat_diposting(): void
    {
        $id = $this->buatTransaksi('masuk', 'belum_diposting', 'belum_lunas');

        $this->posting($id)->assertStatus(409);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'belum_diposting',
            'diposting_oleh' => null,
            'diposting_pada' => null,
        ]);
    }

    public function test_transaksi_yang_sudah_diposting_ditolak(): void
    {
        $id = $this->buatTransaksi('keluar', 'diposting');

        $this->posting($id)->assertStatus(409);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'diposting',
        ]);
    }

    public function test_transaksi_batal_tidak_dapat_diposting(): void
    {
        $id = $this->buatTransaksi('keluar', 'batal');

        $this->posting($id)->assertStatus(409);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'batal',
        ]);
    }

    public function test_transaksi_yang_dihapus_tidak_ditemukan(): void
    {
        $id = $this->buatTransaksi(
            'keluar',
            'belum_diposting',
            null,
            now()->toDateTimeString()
        );

        $this->posting($id)->assertNotFound();
    }

    public function test_transaksi_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->posting(999999)->assertNotFound();
    }

    public function test_data_pemosting_dari_request_diabaikan(): void
    {
        $id = $this->buatTransaksi();

        $this->posting($id, [
            'diposting_oleh' => 999999,
            'diposting_pada' => '2000-01-01 00:00:00',
        ])->assertOk();

        $transaksi = DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $id)
            ->first();

        $this->assertSame($this->bendahara->id_pengguna, (int) $transaksi->diposting_oleh);
        $this->assertNotSame('2000-01-01 00:00:00', $transaksi->diposting_pada);
    }

    public function test_non_bendahara_tidak_dapat_memposting(): void
    {
        $id = $this->buatTransaksi();

        $idPeran = DB::table('peran')->where('nama_peran', 'Admin')->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Admin',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        $admin = Pengguna::create([
            'nama_lengkap' => 'Admin T094',
            'nama_pengguna' => 'admin_t094',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $this->bendahara->id_bidang,
        ]);

        $this->posting($id, [], $admin)->assertForbidden();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'belum_diposting',
        ]);
    }
}
