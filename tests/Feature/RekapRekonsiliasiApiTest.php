<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-015 (B-093): tes dasar endpoint rekap rekonsiliasi.
 */
class RekapRekonsiliasiApiTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idRekening;
    private int $idProgram;
    private Pengguna $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji T015', 'created_at' => now(), 'updated_at' => now(),
        ], 'id_bidang');

        $this->bendahara = $this->buatPengguna('Bendahara', 'bendahara_t015');

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T015', 'jenis' => 'bank', 'aktif' => true,
            'created_at' => now(), 'updated_at' => now(),
        ], 'id_rekening');

        $this->idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->idBidang,
            'nama_program' => 'Program Uji T015',
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Pelatihan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat' => 'Aula',
            'anggaran' => 10000000,
            'dibuat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

    private function buatPengguna(string $peran, string $username): Pengguna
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
            'id_bidang' => $this->idBidang,
        ]);
    }

    private function buatTransaksi(string $jenis, int $nominal, string $tanggal, ?int $idProgram = null, string $status = 'diposting'): void
    {
        DB::table('transaksi_keuangan')->insert([
            'tanggal' => $tanggal,
            'id_rekening' => $this->idRekening,
            'jenis' => $jenis,
            'keterangan' => 'Transaksi uji T015',
            'nominal' => $nominal,
            'status_posting' => $status,
            'id_program_kerja' => $idProgram,
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function rekap(array $filter = [])
    {
        return $this->actingAs($this->bendahara)
            ->getJson(route('api.keuangan.rekonsiliasi.index', $filter));
    }

    public function test_total_dan_selisih_hanya_dari_transaksi_terposting(): void
    {
        $this->buatTransaksi('masuk', 1000000, '2026-12-10', $this->idProgram);
        $this->buatTransaksi('keluar', 400000, '2026-12-11', $this->idProgram);
        $this->buatTransaksi('keluar', 100000, '2026-12-12');
        $this->buatTransaksi('keluar', 999000, '2026-12-13', $this->idProgram, 'belum_diposting');
        $this->buatTransaksi('masuk', 999000, '2026-12-14', $this->idProgram, 'batal');

        $this->rekap()
            ->assertOk()
            ->assertJsonPath('ringkasan.total_pemasukan', '1000000.00')
            ->assertJsonPath('ringkasan.total_pengeluaran', '500000.00')
            ->assertJsonPath('ringkasan.selisih', '500000.00')
            ->assertJsonPath('per_program.0.selisih', '600000.00')
            ->assertJsonPath('per_program.1.nama_program', 'Tanpa program kerja')
            ->assertJsonPath('pesan', null);
    }

    public function test_filter_periode_dan_program_kerja(): void
    {
        $this->buatTransaksi('masuk', 700000, '2026-11-30', $this->idProgram);
        $this->buatTransaksi('masuk', 200000, '2026-12-15', $this->idProgram);
        $this->buatTransaksi('masuk', 300000, '2026-12-15');

        $this->rekap([
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'id_program_kerja' => $this->idProgram,
        ])->assertOk()->assertJsonPath('ringkasan.total_pemasukan', '200000.00');
    }

    public function test_periode_kosong_dan_rentang_terbalik(): void
    {
        $this->rekap(['tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-01-31'])
            ->assertOk()
            ->assertJsonPath('ringkasan.selisih', '0.00')
            ->assertJsonPath('pesan', 'Data tidak ditemukan');

        $this->rekap(['tanggal_mulai' => '2026-12-31', 'tanggal_selesai' => '2026-12-01'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tanggal_selesai');
    }

    public function test_akses_dibatasi(): void
    {
        $this->getJson(route('api.keuangan.rekonsiliasi.index'))->assertUnauthorized();

        $this->actingAs($this->buatPengguna('Penasihat', 'penasihat_t015'))
            ->getJson(route('api.keuangan.rekonsiliasi.index'))->assertOk();

        foreach (['Admin', 'Pimpinan Bidang', 'Anggota Bidang'] as $i => $peran) {
            $this->actingAs($this->buatPengguna($peran, "tolak_t015_{$i}"))
                ->getJson(route('api.keuangan.rekonsiliasi.index'))->assertForbidden();
        }
    }
}
