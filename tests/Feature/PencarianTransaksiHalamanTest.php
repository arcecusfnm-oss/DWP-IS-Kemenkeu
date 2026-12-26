<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-158 (B-095, US-187): pencarian di halaman daftar, huruf, karakter khusus, dan hak akses. */
class PencarianTransaksiHalamanTest extends TestCase
{
    use RefreshDatabase;

    private int $idRekening;
    private Pengguna $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji Cari',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');

        $this->bendahara = $this->buatPengguna('Bendahara');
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
            'nama_pengguna' => 'uji_cari_' . $urut,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    private function buatTransaksi(string $jenis, string $keterangan): void
    {
        DB::table('transaksi_keuangan')->insert([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => $jenis,
            'keterangan' => $keterangan,
            'nominal' => 150000,
            'status_posting' => 'belum_diposting',
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function cariApi(string $kataKunci)
    {
        return $this->actingAs($this->bendahara)
            ->getJson(route('api.keuangan.transaksi.cari', ['cari' => $kataKunci]));
    }

    public static function halamanDaftar(): array
    {
        return [
            'pemasukan' => ['keuangan.pemasukan.index', 'masuk'],
            'pengeluaran' => ['keuangan.pengeluaran.index', 'keluar'],
        ];
    }

    #[DataProvider('halamanDaftar')]
    public function test_halaman_hanya_menampilkan_yang_cocok_tanpa_peduli_huruf(string $rute, string $jenis): void
    {
        $this->buatTransaksi($jenis, 'Iuran Anggota Januari');
        $this->buatTransaksi($jenis, 'IURAN anggota Februari');
        $this->buatTransaksi($jenis, 'Konsumsi rapat');

        $this->actingAs($this->bendahara)
            ->get(route($rute, ['cari' => 'iuRAN']))
            ->assertOk()
            ->assertSee('Iuran Anggota Januari')
            ->assertSee('IURAN anggota Februari')
            ->assertDontSee('Konsumsi rapat')
            ->assertSee('aria-label="Hapus pencarian"', false);
    }

    #[DataProvider('halamanDaftar')]
    public function test_halaman_tanpa_hasil_menampilkan_data_tidak_ditemukan(string $rute, string $jenis): void
    {
        $this->buatTransaksi($jenis, 'Iuran Anggota');

        $this->actingAs($this->bendahara)
            ->get(route($rute, ['cari' => 'zzzz']))
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertDontSee('Iuran Anggota');

        $this->get(route($rute))
            ->assertOk()
            ->assertSee('Iuran Anggota')
            ->assertDontSee('Data tidak ditemukan');
    }

    public static function teksBerbahaya(): array
    {
        return [
            'potongan SQL' => ["' OR 1=1 --"],
            'tag script' => ['<script>alert(1)</script>'],
            'persen' => ['%%%'],
            'garis miring terbalik' => ['\\'],
        ];
    }

    #[DataProvider('teksBerbahaya')]
    public function test_karakter_khusus_diperlakukan_sebagai_teks_biasa(string $kataKunci): void
    {
        $this->buatTransaksi('masuk', 'Iuran Anggota');

        $this->cariApi($kataKunci)->assertOk()->assertJsonPath('total', 0);

        $this->get(route('keuangan.pemasukan.index', ['cari' => $kataKunci]))
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->assertDatabaseCount('transaksi_keuangan', 1);
    }

    public function test_api_tidak_membedakan_huruf_besar_dan_kecil(): void
    {
        $this->buatTransaksi('masuk', 'Iuran Anggota');
        $this->buatTransaksi('keluar', 'Pengembalian IURAN');

        $this->cariApi('iuran')->assertOk()->assertJsonPath('total', 2);
        $this->cariApi('IURAN')->assertOk()->assertJsonPath('total', 2);
    }

    public function test_api_tanpa_hasil_mengembalikan_daftar_kosong(): void
    {
        $this->buatTransaksi('masuk', 'Iuran Anggota');

        $this->cariApi('zzzz')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);
    }

    public static function peranTanpaHak(): array
    {
        return [
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranTanpaHak')]
    public function test_peran_tanpa_hak_tidak_dapat_mencari(string $peran): void
    {
        $this->actingAs($this->buatPengguna($peran));

        $this->getJson(route('api.keuangan.transaksi.cari', ['cari' => 'iuran']))->assertForbidden();
        $this->get(route('keuangan.pemasukan.index', ['cari' => 'iuran']))->assertForbidden();
        $this->get(route('keuangan.pengeluaran.index', ['cari' => 'iuran']))->assertForbidden();
    }
}
