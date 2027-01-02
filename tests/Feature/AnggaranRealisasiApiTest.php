<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-022 (B-101): tes dasar endpoint laporan anggaran vs realisasi.
 */
class AnggaranRealisasiApiTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idBidangLain;
    private int $idRekening;
    private Pengguna $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = $this->buatBidang('Bidang A T022');
        $this->idBidangLain = $this->buatBidang('Bidang B T022');
        $this->bendahara = $this->buatPengguna('Bendahara', 'bendahara_t022', $this->idBidang);

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T022', 'jenis' => 'bank', 'aktif' => true,
            'created_at' => now(), 'updated_at' => now(),
        ], 'id_rekening');
    }

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama, 'created_at' => now(), 'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatPengguna(string $peran, string $username, int $idBidang): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran, 'created_at' => now(), 'updated_at' => now(),
            ], 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatProgram(string $nama, int $idBidang, ?int $anggaran = null, string $status = 'Disetujui'): int
    {
        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Pelatihan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat' => 'Aula',
            'anggaran' => 1,
            'status' => $status,
            'dibuat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        if ($anggaran !== null) {
            DB::table('anggaran_program_kerja')->insert([
                'id_bidang' => $idBidang,
                'id_program_kerja' => $idProgram,
                'tahun_anggaran' => 2026,
                'nominal' => $anggaran,
                'dibuat_oleh' => $this->bendahara->id_pengguna,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $idProgram;
    }

    private function buatPengeluaran(int $idProgram, int $nominal, string $status = 'diposting'): void
    {
        DB::table('transaksi_keuangan')->insert([
            'tanggal' => '2026-12-10',
            'id_rekening' => $this->idRekening,
            'jenis' => 'keluar',
            'keterangan' => 'Pengeluaran uji T022',
            'nominal' => $nominal,
            'status_posting' => $status,
            'id_program_kerja' => $idProgram,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function laporan(Pengguna $pelaku, array $filter = [])
    {
        return $this->actingAs($pelaku)
            ->getJson(route('api.keuangan.anggaran-realisasi.index', $filter));
    }

    public function test_selisih_persentase_dan_hanya_terposting(): void
    {
        $idProgram = $this->buatProgram('A Normal', $this->idBidang, 10000000);
        $this->buatPengeluaran($idProgram, 6000000);
        $this->buatPengeluaran($idProgram, 500000, 'belum_diposting');

        $this->laporan($this->bendahara, ['tahun' => 2026])
            ->assertOk()
            ->assertJsonPath('data.0.anggaran', '10000000.00')
            ->assertJsonPath('data.0.realisasi', '6000000.00')
            ->assertJsonPath('data.0.selisih', '4000000.00')
            ->assertJsonPath('data.0.persentase', 60)
            ->assertJsonPath('data.0.melebihi_anggaran', false);
    }

    public function test_melebihi_anggaran_dan_program_tanpa_anggaran(): void
    {
        $idLebih = $this->buatProgram('A Lebih', $this->idBidang, 1000000);
        $this->buatPengeluaran($idLebih, 1200000);
        $this->buatProgram('B Kosong', $this->idBidang);
        $this->buatProgram('C Ditolak', $this->idBidang, 5000000, 'Ditolak');

        $this->laporan($this->bendahara)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.persentase', 120)
            ->assertJsonPath('data.0.melebihi_anggaran', true)
            ->assertJsonPath('data.1.anggaran', '0.00')
            ->assertJsonPath('data.1.persentase', 0)
            ->assertJsonPath('data.1.melebihi_anggaran', false)
            ->assertJsonPath('ringkasan.jumlah_melebihi', 1);
    }

    public function test_akses_per_bidang(): void
    {
        $this->buatProgram('Milik A', $this->idBidang, 1000000);
        $this->buatProgram('Milik B', $this->idBidangLain, 2000000);

        $this->getJson(route('api.keuangan.anggaran-realisasi.index'))->assertUnauthorized();

        $this->laporan($this->bendahara)->assertOk()->assertJsonCount(2, 'data');

        $anggota = $this->buatPengguna('Anggota Bidang', 'anggota_t022', $this->idBidang);

        $this->laporan($anggota)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_program', 'Milik A');

        $this->laporan($anggota, ['id_bidang' => $this->idBidangLain])->assertForbidden();

        $this->laporan($this->buatPengguna('Admin', 'admin_t022', $this->idBidang))->assertForbidden();
    }
}
