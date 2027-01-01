<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-132 (B-071): feature test laporan keuangan organisasi.
 */
class LaporanKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private Pengguna $penasihat;
    private int $idBidang;
    private int $idRekening;
    private int $idKategori;
    private int $idKegiatan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji T132',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $this->bendahara = $this->buatPengguna('Bendahara', 'bendahara_t132');
        $this->penasihat = $this->buatPengguna('Penasihat', 'penasihat_t132');

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T132',
            'jenis' => 'bank',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');

        $this->idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Uji T132',
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->idBidang,
            'nama_program' => 'Program Uji T132',
            'tujuan' => 'Tujuan program uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Pelatihan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat' => 'Aula',
            'anggaran' => 5000000,
            'keterangan' => null,
            'dibuat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $this->idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Uji T132',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-20',
            'deskripsi' => 'Kegiatan pengujian laporan',
            'dibuat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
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

    private function buatTransaksi(
        string $jenis,
        float $nominal,
        string $status = 'diposting',
        ?string $dihapusPada = null,
        ?string $tanggal = null
    ): int {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => $tanggal ?? '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => $jenis,
            'keterangan' => 'Transaksi laporan T132',
            'nominal' => $nominal,
            'status_pembayaran' => $jenis === 'masuk' ? 'lunas' : null,
            'status_posting' => $status,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'dihapus_pada' => $dihapusPada,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_transaksi_keuangan');
    }

    private function laporan(?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->getJson(route('keuangan.laporan.index'));
    }

    public function test_laporan_menghitung_pemasukan_pengeluaran_dan_saldo(): void
    {
        $this->buatTransaksi('masuk', 1000000);
        $this->buatTransaksi('keluar', 250000);

        $this->laporan()
            ->assertOk()
            ->assertJsonPath('ringkasan.total_pemasukan', 1000000)
            ->assertJsonPath('ringkasan.total_pengeluaran', 250000)
            ->assertJsonPath('ringkasan.saldo', 750000)
            ->assertJsonPath('ringkasan.jumlah_transaksi_diposting', 2);
    }

    public function test_transaksi_belum_diposting_dan_batal_tidak_dihitung(): void
    {
        $this->buatTransaksi('masuk', 1000000, 'diposting');
        $this->buatTransaksi('keluar', 300000, 'belum_diposting');
        $this->buatTransaksi('keluar', 200000, 'batal');

        $this->laporan()
            ->assertOk()
            ->assertJsonPath('total_pemasukan', 1000000)
            ->assertJsonPath('total_pengeluaran', 0)
            ->assertJsonPath('ringkasan.jumlah_transaksi_diposting', 1);
    }

    public function test_transaksi_yang_dihapus_tidak_dihitung(): void
    {
        $this->buatTransaksi('masuk', 1000000);
        $this->buatTransaksi('keluar', 400000, 'diposting', now()->toDateTimeString());

        $this->laporan()
            ->assertOk()
            ->assertJsonPath('total_pemasukan', 1000000)
            ->assertJsonPath('total_pengeluaran', 0);
    }

    public function test_rincian_per_rekening_sama_dengan_total_laporan(): void
    {
        $this->buatTransaksi('masuk', 900000);
        $this->buatTransaksi('keluar', 200000);

        $respons = $this->laporan()->assertOk();

        $respons->assertJsonPath('per_rekening.0.total_pemasukan', 900000)
            ->assertJsonPath('per_rekening.0.total_pengeluaran', 200000)
            ->assertJsonPath('per_rekening.0.saldo', 700000)
            ->assertJsonPath('per_rekening.0.jumlah_transaksi', 2);
    }

    public function test_dana_dicairkan_ditampilkan_terpisah_dari_pengeluaran(): void
    {
        $this->buatTransaksi('keluar', 100000);

        DB::table('permintaan_dana')->insert([
            'id_bidang' => $this->idBidang,
            'id_kegiatan' => $this->idKegiatan,
            'diajukan_oleh' => $this->bendahara->id_pengguna,
            'tanggal' => '2026-12-09',
            'nomor_nota' => 'NOTA-T132-001',
            'nominal' => 500000,
            'peruntukan' => 'Dana kegiatan uji',
            'id_kategori_keuangan' => $this->idKategori,
            'status' => 'dicairkan',
            'id_rekening_asal' => $this->idRekening,
            'jumlah_dicairkan' => 450000,
            'tanggal_pencairan' => '2026-12-10',
            'dicairkan_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->laporan()
            ->assertOk()
            ->assertJsonPath('total_pengeluaran', 100000)
            ->assertJsonPath('dana_dicairkan.total', 450000)
            ->assertJsonPath('dana_dicairkan.jumlah_permintaan', 1);
    }

    public function test_laporan_kosong_mengembalikan_nilai_nol_dan_pesan(): void
    {
        $this->laporan()
            ->assertOk()
            ->assertJsonPath('total_pemasukan', 0)
            ->assertJsonPath('total_pengeluaran', 0)
            ->assertJsonPath('saldo', 0)
            ->assertJsonPath('ringkasan.jumlah_transaksi_diposting', 0)
            ->assertJsonPath('pesan', 'Belum ada transaksi');
    }

    public function test_bendahara_dan_penasihat_dapat_melihat_laporan(): void
    {
        $this->buatTransaksi('masuk', 100000);

        $this->laporan($this->bendahara)->assertOk();
        $this->laporan($this->penasihat)->assertOk();
    }

    public function test_admin_tidak_dapat_melihat_laporan(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_t132');

        $this->laporan($admin)->assertForbidden();
    }


    public function test_bendahara_dapat_mengunduh_laporan_keuangan_pdf(): void
    {
        $this->buatTransaksi('masuk', 1000000);

        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(fn ($view, $data) =>
                $view === 'keuangan.laporan.pdf'
                && $data['ringkasan']['total_pemasukan'] === 1000000
                && $data['ringkasan']['jumlah_transaksi_diposting'] === 1
            )
            ->andReturnSelf();

        Pdf::shouldReceive('setPaper')->once()->andReturnSelf();
        Pdf::shouldReceive('download')
            ->once()
            ->with('laporan-keuangan-2026-semester-2.pdf')
            ->andReturn(response('pdf'));

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.laporan.pdf', [
                'tahun' => 2026,
                'semester' => 2,
            ]))
            ->assertOk();
    }

    public function test_filter_periode_hanya_menghitung_transaksi_semester_terpilih(): void
    {
        $this->buatTransaksi('masuk', 1000000, 'diposting', null, '2026-03-10');
        $this->buatTransaksi('masuk', 500000, 'diposting', null, '2026-12-10');

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.laporan.index', [
                'tahun' => 2026,
                'semester' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('total_pemasukan', 500000)
            ->assertJsonPath('ringkasan.jumlah_transaksi_diposting', 1);
    }

    public function test_admin_tidak_dapat_mengunduh_laporan_keuangan_pdf(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_pdf_t027');

        $this->actingAs($admin)
            ->get(route('keuangan.laporan.pdf', [
                'tahun' => 2026,
                'semester' => 2,
            ]))
            ->assertForbidden();
    }

    public function test_pengunjung_tanpa_login_diarahkan_ke_login_saat_mengunduh_pdf(): void
    {
        $this->get(route('keuangan.laporan.pdf', [
            'tahun' => 2026,
            'semester' => 2,
        ]))->assertRedirect(route('login'));
    }



    public function test_filter_semester_dana_dicairkan_menggunakan_tanggal_pencairan(): void
    {
        foreach ([
            ['tanggal' => '2026-03-10', 'nominal' => 300000],
            ['tanggal' => '2026-12-10', 'nominal' => 450000],
        ] as $data) {
            DB::table('permintaan_dana')->insert([
                'id_bidang' => $this->idBidang,
                'id_kegiatan' => $this->idKegiatan,
                'diajukan_oleh' => $this->bendahara->id_pengguna,
                'tanggal' => '2026-02-01',
                'nomor_nota' => 'NOTA-' . $data['nominal'],
                'nominal' => $data['nominal'],
                'peruntukan' => 'Dana kegiatan uji',
                'id_kategori_keuangan' => $this->idKategori,
                'status' => 'dicairkan',
                'id_rekening_asal' => $this->idRekening,
                'jumlah_dicairkan' => $data['nominal'],
                'tanggal_pencairan' => $data['tanggal'],
                'dicairkan_oleh' => $this->bendahara->id_pengguna,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.laporan.index', [
                'tahun' => 2026,
                'semester' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('dana_dicairkan.total', 450000)
            ->assertJsonPath('dana_dicairkan.jumlah_permintaan', 1);
    }

    public function test_download_pdf_menolak_tahun_yang_tidak_valid(): void
    {
        $this->actingAs($this->bendahara)
            ->get(route('keuangan.laporan.pdf', [
                'tahun' => 1999,
                'semester' => 2,
            ]))
            ->assertSessionHasErrors('tahun');
    }

    public function test_download_pdf_menolak_semester_yang_tidak_valid(): void
    {
        $this->actingAs($this->bendahara)
            ->get(route('keuangan.laporan.pdf', [
                'tahun' => 2026,
                'semester' => 3,
            ]))
            ->assertSessionHasErrors('semester');
    }



    public function test_pdf_periode_kosong_menghasilkan_laporan_dengan_nilai_nol(): void
    {
        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(fn ($view, $data) =>
                $view === 'keuangan.laporan.pdf'
                && (float) $data['ringkasan']['total_pemasukan'] === 0.0
                && (float) $data['ringkasan']['total_pengeluaran'] === 0.0
                && (float) $data['ringkasan']['saldo'] === 0.0
                && $data['ringkasan']['jumlah_transaksi_diposting'] === 0
                && $data['pesan'] === 'Belum ada transaksi'
            )
            ->andReturnSelf();

        Pdf::shouldReceive('setPaper')->once()->andReturnSelf();
        Pdf::shouldReceive('download')
            ->once()
            ->with('laporan-keuangan-2026-semester-2.pdf')
            ->andReturn(response('pdf'));

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.laporan.pdf', [
                'tahun' => 2026,
                'semester' => 2,
            ]))
            ->assertOk();
    }

}
