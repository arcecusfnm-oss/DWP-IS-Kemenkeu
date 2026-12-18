<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * B-086 T-120: feature test ubah permintaan dana (US-138).
 *
 * File ini melengkapi test ubah yang ada di AjukanPermintaanDanaTest.
 */
class UbahPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $anggota;
    private int $idKegiatan;
    private int $idKategori;
    private int $idPermintaan;

    // Sebelum tiap test: siapkan satu bidang dan satu permintaan dana.
    protected function setUp(): void
    {
        parent::setUp();

        [$this->anggota, $this->idKegiatan, $idBidang] = $this->buatBidangLengkap('Bidang Uji T120', 'anggota_t120');

        $this->idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Uji T120',
            'jenis'         => 'keluar',
            'aktif'         => true,
        ]);

        $this->idPermintaan = DB::table('permintaan_dana')->insertGetId([
            'id_bidang'            => $idBidang,
            'id_kegiatan'          => $this->idKegiatan,
            'diajukan_oleh'        => $this->anggota->id_pengguna,
            'tanggal'              => '2026-12-01',
            'nomor_nota'           => 'NOTA-LAMA',
            'nominal'              => 100000,
            'peruntukan'           => 'Peruntukan lama',
            'id_kategori_keuangan' => $this->idKategori,
            'status'               => 'diajukan',
        ], 'id_permintaan_dana');
    }

    // ---------- Fungsi bantu ----------

    // Membuat bidang, anggotanya, program kerja, dan kegiatan.
    private function buatBidangLengkap(string $namaBidang, string $username): array
    {
        $idBidang = DB::table('bidang')->insertGetId(['nama_bidang' => $namaBidang]);

        $idPeran = DB::table('peran')->where('nama_peran', 'Anggota Bidang')->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => 'Anggota Bidang']);

        $anggota = Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $idBidang,
        ]);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program ' . $namaBidang,
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Aula',
            'anggaran'        => 5000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $anggota->id_pengguna,
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan ' . $namaBidang,
            'tanggal_mulai'    => '2026-11-10',
            'tanggal_selesai'  => '2026-11-12',
            'deskripsi'        => 'Deskripsi',
            'dibuat_oleh'      => $anggota->id_pengguna,
        ], 'id_kegiatan');

        return [$anggota, $idKegiatan, $idBidang];
    }

    // Kirim perubahan. Isian benar, bisa diganti sebagian lewat $ganti.
    private function ubah(array $ganti = [])
    {
        $isian = array_merge([
            'id_kegiatan'          => $this->idKegiatan,
            'tanggal'              => '2026-12-05',
            'nomor_nota'           => 'NOTA-BARU',
            'nominal'              => 250000,
            'peruntukan'           => 'Peruntukan baru',
            'id_kategori_keuangan' => $this->idKategori,
        ], $ganti);

        return $this->actingAs($this->anggota)
            ->putJson(route('permintaan-dana.update', $this->idPermintaan), $isian);
    }

    private function pastikanTidakBerubah(): void
    {
        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $this->idPermintaan,
            'id_kegiatan'        => $this->idKegiatan,
            'nomor_nota'         => 'NOTA-LAMA',
            'nominal'            => 100000,
        ]);
    }

    // ---------- Status yang terkunci ----------

    public static function statusTerkunci(): array
    {
        return [
            'ditolak'    => ['ditolak'],
            'dicairkan'  => ['dicairkan'],
            'selesai'    => ['selesai'],
            'dibatalkan' => ['dibatalkan'],
        ];
    }

    #[DataProvider('statusTerkunci')]
    public function test_status_terkunci_tidak_bisa_diubah(string $status): void
    {
        DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $this->idPermintaan)
            ->update(['status' => $status]);

        $this->ubah()->assertStatus(409);

        $this->pastikanTidakBerubah();
    }

    public function test_status_dikembalikan_menjadi_diajukan_setelah_diubah(): void
    {
        DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $this->idPermintaan)
            ->update(['status' => 'dikembalikan']);

        $this->ubah()
            ->assertOk()
            ->assertJsonPath('pesan', 'Permintaan dana berhasil diubah.');

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $this->idPermintaan,
            'status' => 'diajukan',
            'nomor_nota' => 'NOTA-BARU',
            'nominal' => 250000,
        ]);
    }

    // ---------- Validasi ----------

    public function test_kolom_wajib_kosong_ditolak(): void
    {
        $respons = $this->actingAs($this->anggota)
            ->putJson(route('permintaan-dana.update', $this->idPermintaan), []);

        $respons->assertStatus(422)->assertJsonValidationErrors([
            'id_kegiatan', 'tanggal', 'nomor_nota', 'nominal', 'peruntukan', 'id_kategori_keuangan',
        ]);
        $this->pastikanTidakBerubah();
    }

    public function test_nominal_nol_ditolak(): void
    {
        $this->ubah(['nominal' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nominal');

        $this->pastikanTidakBerubah();
    }

    public function test_kategori_pemasukan_ditolak(): void
    {
        $idMasuk = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Masuk T120',
            'jenis'         => 'masuk',
            'aktif'         => true,
        ]);

        $this->ubah(['id_kategori_keuangan' => $idMasuk])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_kategori_keuangan');

        $this->pastikanTidakBerubah();
    }

    // ---------- Bidang lain ----------

    public function test_tidak_bisa_pindah_ke_kegiatan_bidang_lain(): void
    {
        [, $idKegiatanLain] = $this->buatBidangLengkap('Bidang Lain T120', 'anggota_lain_t120');

        $this->ubah(['id_kegiatan' => $idKegiatanLain])->assertForbidden();

        $this->pastikanTidakBerubah();
    }
}