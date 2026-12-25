<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PencarianTransaksiKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private Pengguna $penasihat;
    private Pengguna $admin;
    private int $idRekening;

    protected function setUp(): void
    {
        parent::setUp();

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji B095',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $this->bendahara = $this->buatPengguna(
            'Bendahara',
            'bendahara_b095',
            $idBidang
        );

        $this->penasihat = $this->buatPengguna(
            'Penasihat',
            'penasihat_b095',
            $idBidang
        );

        $this->admin = $this->buatPengguna(
            'Admin',
            'admin_b095',
            $idBidang
        );

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji B095',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');
    }

    private function buatPengguna(
        string $namaPeran,
        string $namaPengguna,
        int $idBidang
    ): Pengguna {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $namaPeran)
            ->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $namaPeran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => $namaPeran . ' Uji B095',
            'nama_pengguna' => $namaPengguna,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatTransaksi(
        string $keterangan,
        string $statusPosting = 'belum_diposting',
        ?string $dihapusPada = null
    ): int {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => 'keluar',
            'keterangan' => $keterangan,
            'nominal' => 150000,
            'status_pembayaran' => null,
            'status_posting' => $statusPosting,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_transaksi_keuangan');
    }

    private function cari(string $kataKunci, ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->getJson(route('api.keuangan.transaksi.cari', [
                'cari' => $kataKunci,
            ]));
    }

    public function test_pencarian_mengembalikan_transaksi_yang_cocok(): void
    {
        $this->buatTransaksi('Pembelian perlengkapan kantor');
        $this->buatTransaksi('Biaya perjalanan dinas');

        $this->cari('perlengkapan')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment([
                'keterangan' => 'Pembelian perlengkapan kantor',
            ]);
    }

    public function test_pencarian_wildcard_persen_diperlakukan_literal(): void
    {
        $this->buatTransaksi('Transaksi dengan 100% nilai');
        $this->buatTransaksi('Transaksi tanpa persentase');

        $this->cari('%')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment([
                'keterangan' => 'Transaksi dengan 100% nilai',
            ]);
    }

    public function test_pencarian_wildcard_garis_bawah_diperlakukan_literal(): void
    {
        $this->buatTransaksi('Biaya kantor_unit');
        $this->buatTransaksi('Biaya kantor unit');

        $this->cari('_')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment([
                'keterangan' => 'Biaya kantor_unit',
            ]);
    }

    public function test_transaksi_batal_dan_terhapus_tidak_muncul(): void
    {
        $this->buatTransaksi('Biaya aktif');
        $this->buatTransaksi('Biaya batal', 'batal');
        $this->buatTransaksi('Biaya terhapus', 'belum_diposting', now()->toDateTimeString());

        $this->cari('Biaya')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment([
                'keterangan' => 'Biaya aktif',
            ])
            ->assertJsonMissing([
                'keterangan' => 'Biaya batal',
            ])
            ->assertJsonMissing([
                'keterangan' => 'Biaya terhapus',
            ]);
    }

    public function test_bendahara_dapat_mencari_transaksi(): void
    {
        $this->buatTransaksi('Pencarian Bendahara');

        $this->cari('Pencarian', $this->bendahara)
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_penasihat_dapat_mencari_transaksi(): void
    {
        $this->buatTransaksi('Pencarian Penasihat');

        $this->cari('Pencarian', $this->penasihat)
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_admin_tidak_dapat_mencari_transaksi(): void
    {
        $this->cari('Pencarian', $this->admin)
            ->assertForbidden();
    }

    public function test_guest_tidak_dapat_mengakses_pencarian(): void
    {
        $this->getJson(route('api.keuangan.transaksi.cari', [
            'cari' => 'Pencarian',
        ]))->assertUnauthorized();
    }

    public function test_kata_kunci_kosong_ditolak(): void
    {
        $this->cari('')
            ->assertStatus(422);
    }

    public function test_kata_kunci_lebih_dari_seratus_karakter_ditolak(): void
    {
        $this->cari(str_repeat('a', 101))
            ->assertStatus(422);
    }
}
