<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-069 T-061: feature test ubah transaksi sebelum diposting (US-171).
 *
 * Yang dicek: sukses, diposting ditolak, batal ditolak, validasi, non-Bendahara.
 */
class UbahTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idRekening;

    // Dijalankan otomatis sebelum setiap test.
    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = $this->buatPengguna('Bendahara', 'bendahara_t061');

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T061',
            'jenis'         => 'bank',
            'aktif'         => true,
        ]);
    }

    // ---------- Fungsi bantu ----------

    private function buatPengguna(string $peran, string $username): Pengguna
    {
        // Pakai peran yang sudah ada. Kalau belum ada, buat baru.
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
        ]);
    }

    private function buatTransaksi(string $status = 'belum_diposting', string $jenis = 'masuk'): int
    {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal'           => '2026-12-01',
            'id_rekening'       => $this->idRekening,
            'jenis'             => $jenis,
            'keterangan'        => 'Keterangan lama',
            'nominal'           => 100000,
            // Hanya pemasukan yang punya status pembayaran.
            'status_pembayaran' => $jenis === 'masuk' ? 'lunas' : null,
            'status_posting'    => $status,
            'dicatat_oleh'      => $this->bendahara->id_pengguna,
        ]);
    }

    // Isian form yang benar. Bisa diganti sebagian lewat $ganti.
    private function isian(array $ganti = []): array
    {
        return array_merge([
            'tanggal'           => '2026-12-05',
            'id_rekening'       => $this->idRekening,
            'nominal'           => 250000,
            'keterangan'        => 'Keterangan baru',
            'status_pembayaran' => 'lunas',
        ], $ganti);
    }

    private function ubah(int $idTransaksi, array $isian, ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->putJson(route('keuangan.transaksi.update', $idTransaksi), $isian);
    }

    private function pastikanTidakBerubah(int $idTransaksi): void
    {
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $idTransaksi,
            'keterangan'            => 'Keterangan lama',
            'nominal'               => 100000,
        ]);
    }

    // ---------- 0. Form Edit (T-060) ----------

    public function test_bendahara_dapat_membuka_form_edit_transaksi(): void
    {
        $id = $this->buatTransaksi();

        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertOk()
            ->assertViewIs('keuangan.transaksi.edit')
            ->assertViewHas('transaksi', function ($transaksi) use ($id) {
                return (int) $transaksi->id_transaksi_keuangan === $id
                    && $transaksi->keterangan === 'Keterangan lama';
            })
            ->assertViewHas('daftarRekening')
            ->assertViewHas('daftarBidang')
            ->assertViewHas('daftarKategori');
    }

    public function test_form_edit_pemasukan_menampilkan_status_pembayaran_terpilih(): void
    {
        $id = $this->buatTransaksi();
        DB::table('transaksi_keuangan')->where('id_transaksi_keuangan', $id)
            ->update(['status_pembayaran' => 'belum_lunas']);

        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertOk()
            ->assertSee('name="status_pembayaran"', false)
            ->assertSee('value="belum_lunas"', false);
    }

    public function test_form_edit_pengeluaran_tidak_menampilkan_status_pembayaran(): void
    {
        $id = $this->buatTransaksi('belum_diposting', 'keluar');

        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertOk()->assertDontSee('name="status_pembayaran"', false);
    }

    public function test_form_edit_transaksi_diposting_ditolak(): void
    {
        $id = $this->buatTransaksi('diposting');

        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertStatus(409);
    }

    public function test_form_edit_transaksi_batal_ditolak(): void
    {
        $id = $this->buatTransaksi('batal');

        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertStatus(409);
    }

    public function test_form_edit_transaksi_tidak_ditemukan(): void
    {
        $respons = $this->actingAs($this->bendahara)
            ->get(route('keuangan.transaksi.edit', 999999));

        $respons->assertNotFound();
    }

    public function test_non_bendahara_tidak_dapat_membuka_form_edit(): void
    {
        $id = $this->buatTransaksi();
        $admin = $this->buatPengguna('Admin', 'admin_form_edit_t061');

        $respons = $this->actingAs($admin)
            ->get(route('keuangan.transaksi.edit', $id));

        $respons->assertForbidden();
    }

    // ---------- 1. Sukses ----------

    public function test_bendahara_berhasil_mengubah_transaksi(): void
    {
        // Siapkan
        $id = $this->buatTransaksi();

        // Jalankan
        $respons = $this->ubah($id, $this->isian());

        // Cek
        $respons->assertOk();
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'keterangan'            => 'Keterangan baru',
            'nominal'               => 250000,
            'status_posting'        => 'belum_diposting',
        ]);
    }

    public function test_bendahara_dapat_mengubah_status_pembayaran_pemasukan(): void
    {
        $id = $this->buatTransaksi();

        $respons = $this->ubah($id, $this->isian(['status_pembayaran' => 'belum_lunas']));

        $respons->assertOk();
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_pembayaran'     => 'belum_lunas',
            'status_posting'        => 'belum_diposting',
        ]);
    }

    public function test_status_pembayaran_tidak_sah_ditolak(): void
    {
        $id = $this->buatTransaksi();

        $respons = $this->ubah($id, $this->isian(['status_pembayaran' => 'cicil']));

        $respons->assertStatus(422)->assertJsonValidationErrors('status_pembayaran');
        $this->pastikanTidakBerubah($id);
    }

    public function test_pengeluaran_dapat_diubah_tanpa_status_pembayaran_dan_tetap_kosong(): void
    {
        $id = $this->buatTransaksi('belum_diposting', 'keluar');

        // Isian status_pembayaran dari luar diabaikan untuk pengeluaran.
        $respons = $this->ubah($id, $this->isian(['status_pembayaran' => 'lunas']));

        $respons->assertOk();
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'keterangan'            => 'Keterangan baru',
            'status_pembayaran'     => null,
        ]);
    }

    // ---------- 2. Sudah diposting ----------

    public function test_transaksi_diposting_tidak_bisa_diubah(): void
    {
        $id = $this->buatTransaksi('diposting');

        $respons = $this->ubah($id, $this->isian());

        $respons->assertStatus(409);
        $this->pastikanTidakBerubah($id);
    }

    // ---------- 3. Sudah batal ----------

    public function test_transaksi_batal_tidak_bisa_diubah(): void
    {
        $id = $this->buatTransaksi('batal');

        $respons = $this->ubah($id, $this->isian());

        $respons->assertStatus(409);
        $this->pastikanTidakBerubah($id);
    }

    // ---------- 4. Validasi ----------

    public function test_kolom_wajib_kosong_ditolak(): void
    {
        $id = $this->buatTransaksi();

        $respons = $this->ubah($id, []);

        $respons->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal', 'id_rekening', 'nominal', 'keterangan', 'status_pembayaran']);
        $this->pastikanTidakBerubah($id);
    }

    public function test_nominal_nol_ditolak(): void
    {
        $id = $this->buatTransaksi();

        $respons = $this->ubah($id, $this->isian(['nominal' => 0]));

        $respons->assertStatus(422)->assertJsonValidationErrors('nominal');
        $this->pastikanTidakBerubah($id);
    }

    public function test_kategori_yang_tidak_sesuai_jenis_ditolak(): void
    {
        // Transaksi masuk tidak boleh pakai kategori keluar.
        $id = $this->buatTransaksi();
        $idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Keluar T061',
            'jenis'         => 'keluar',
            'aktif'         => true,
        ]);

        $respons = $this->ubah($id, $this->isian(['id_kategori_keuangan' => $idKategori]));

        $respons->assertStatus(422)->assertJsonValidationErrors('id_kategori_keuangan');
        $this->pastikanTidakBerubah($id);
    }

    // ---------- 5. Bukan Bendahara ----------

    public function test_non_bendahara_ditolak(): void
    {
        $id = $this->buatTransaksi();
        $admin = $this->buatPengguna('Admin', 'admin_t061');

        $respons = $this->ubah($id, $this->isian(), $admin);

        $respons->assertForbidden();
        $this->pastikanTidakBerubah($id);
    }
}