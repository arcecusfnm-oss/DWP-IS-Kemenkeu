<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-164 (B-067): pengujian pencatatan dan daftar pemasukan organisasi (T-162).
 * Hanya Bendahara yang boleh mencatat dan melihat pemasukan (AC B-067 #4).
 * Skenario: valid, nominal tidak sah, tanggal tidak sah, kolom wajib kosong,
 * rekening/bidang/kategori di luar daftar, peran lain, tampil di daftar,
 * escape XSS, format nominal, log, dan CSRF.
 */
class CatatPemasukanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idRekening;
    private int $idBidang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = $this->buatBidang('Bendahara');
        $this->idRekening = $this->buatRekening('Rekening Uji T164');
        $this->bendahara = $this->buatPengguna('Bendahara', $this->idBidang, 'bendahara_uji164');
    }

    // ---------- Helper ----------

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function buatPengguna(string $peran, ?int $idBidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => $idBidang,
        ]);
    }

    private function buatRekening(string $nama, bool $aktif = true): int
    {
        return DB::table('rekening')->insertGetId([
            'nama_rekening' => $nama,
            'jenis'         => 'bank',
            'aktif'         => $aktif,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    private function buatKategori(string $nama, string $jenis = 'masuk', bool $aktif = true): int
    {
        return DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => $nama,
            'jenis'         => $jenis,
            'aktif'         => $aktif,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    /** Sisipkan transaksi langsung ke tabel (untuk uji daftar). */
    private function buatTransaksi(array $ubah = []): int
    {
        return DB::table('transaksi_keuangan')->insertGetId(array_merge([
            'tanggal'        => '2026-12-01',
            'id_rekening'    => $this->idRekening,
            'jenis'          => 'masuk',
            'keterangan'     => 'Donasi uji',
            'nominal'        => 100000,
            'status_posting' => 'belum_diposting',
            'dicatat_oleh'   => $this->bendahara->id_pengguna,
            'created_at'     => now(),
            'updated_at'     => now(),
        ], $ubah));
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'tanggal'     => '2026-12-01',
            'id_rekening' => $this->idRekening,
            'nominal'     => 1250000,
            'keterangan'  => 'Donasi dari Ibu Sari',
            'status_pembayaran' => 'lunas',
        ], $ubah);
    }

    private function simpan(array $data)
    {
        return $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.pemasukan.store'), $data);
    }

    // ---------- Skenario utama (AC #2) ----------

    public function test_bendahara_berhasil_mencatat_pemasukan(): void
    {
        $respons = $this->simpan($this->dataValid());

        $respons->assertStatus(201)
            ->assertJsonPath('jenis', 'masuk')
            ->assertJsonPath('status_posting', 'belum_diposting');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $respons->json('id_transaksi_keuangan'),
            'tanggal'               => '2026-12-01',
            'id_rekening'           => $this->idRekening,
            'jenis'                 => 'masuk',
            'status_posting'        => 'belum_diposting',
            'keterangan'            => 'Donasi dari Ibu Sari',
            'dicatat_oleh'          => $this->bendahara->id_pengguna,
        ]);
    }

    public function test_kolom_opsional_boleh_kosong_dan_tersimpan_null(): void
    {
        $respons = $this->simpan($this->dataValid([
            'id_bidang'            => null,
            'id_kategori_keuangan' => null,
            'nomor_nota'           => '',
        ]));

        $respons->assertStatus(201);

        $baris = DB::table('transaksi_keuangan')->first();
        $this->assertNull($baris->id_bidang);
        $this->assertNull($baris->id_kategori_keuangan);
        $this->assertNull($baris->nomor_nota);
    }

    public function test_kolom_opsional_terisi_tersimpan(): void
    {
        $idKategori = $this->buatKategori('Donasi Uji');

        $this->simpan($this->dataValid([
            'id_bidang'            => $this->idBidang,
            'id_kategori_keuangan' => $idKategori,
            'nomor_nota'           => 'NOTA-001',
        ]))->assertStatus(201);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_bidang'            => $this->idBidang,
            'id_kategori_keuangan' => $idKategori,
            'nomor_nota'           => 'NOTA-001',
        ]);
    }

    public function test_kategori_berjenis_keduanya_diterima(): void
    {
        $idKategori = $this->buatKategori('Lintas Jenis Uji', 'keduanya');

        $this->simpan($this->dataValid(['id_kategori_keuangan' => $idKategori]))
            ->assertStatus(201);
    }

    public function test_keterangan_dipangkas_spasi_awal_dan_akhir(): void
    {
        $this->simpan($this->dataValid(['keterangan' => '   Donasi rapi   ']))
            ->assertStatus(201);

        $this->assertDatabaseHas('transaksi_keuangan', ['keterangan' => 'Donasi rapi']);
    }

    public function test_jenis_status_dan_pencatat_dari_request_diabaikan(): void
    {
        $this->simpan($this->dataValid([
            'jenis'          => 'keluar',
            'status_posting' => 'diposting',
            'dicatat_oleh'   => 999999,
        ]))->assertStatus(201);

        $baris = DB::table('transaksi_keuangan')->first();
        $this->assertSame('masuk', $baris->jenis);
        $this->assertSame('belum_diposting', $baris->status_posting);
        $this->assertSame((int) $this->bendahara->id_pengguna, (int) $baris->dicatat_oleh);
    }

    public function test_simpan_lewat_form_biasa_diarahkan_ke_daftar_dengan_pesan_sukses(): void
    {
        $this->actingAs($this->bendahara)
            ->post(route('keuangan.pemasukan.store'), $this->dataValid())
            ->assertRedirect(route('keuangan.pemasukan.index'))
            ->assertSessionHas('sukses', 'Data berhasil disimpan.');

        $this->assertDatabaseCount('transaksi_keuangan', 1);
    }

    // ---------- Nominal (AC #3, #6) ----------

    public static function nominalTidakSah(): array
    {
        return [
            'nol'                   => [0, 'Nominal harus lebih dari 0.'],
            'negatif'               => [-100, 'Nominal harus lebih dari 0.'],
            'bukan angka'           => ['abc', 'Nominal harus berupa angka.'],
            'format rupiah bertitik' => ['1.250.000', 'Nominal harus berupa angka.'],
            'kosong'                => ['', 'Nominal wajib diisi.'],
        ];
    }

    #[DataProvider('nominalTidakSah')]
    public function test_nominal_tidak_sah_ditolak(mixed $nominal, string $pesan): void
    {
        $this->simpan($this->dataValid(['nominal' => $nominal]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal' => $pesan]);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_nominal_tersimpan_apa_adanya_tanpa_pembulatan(): void
    {
        $this->simpan($this->dataValid(['nominal' => 1250000]))->assertStatus(201);
        $this->simpan($this->dataValid(['nominal' => 1250000.5]))->assertStatus(201);

        $daftar = DB::table('transaksi_keuangan')->orderBy('id_transaksi_keuangan')->pluck('nominal')->all();

        $this->assertSame('1250000.00', (string) $daftar[0]);
        $this->assertSame('1250000.50', (string) $daftar[1]);
    }

    // ---------- Tanggal dan kolom wajib (AC #3) ----------

    public static function tanggalTidakSah(): array
    {
        return [
            '31 Februari'      => ['2026-02-31'],
            'format salah'     => ['31/02/2026'],
            'bukan tanggal'    => ['bukan-tanggal'],
            'bulan di luar 12' => ['2026-13-01'],
        ];
    }

    #[DataProvider('tanggalTidakSah')]
    public function test_tanggal_tidak_sah_ditolak(string $tanggal): void
    {
        $this->simpan($this->dataValid(['tanggal' => $tanggal]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public static function kolomWajib(): array
    {
        return [
            'tanggal'     => ['tanggal', 'Tanggal wajib diisi.'],
            'rekening'    => ['id_rekening', 'Rekening wajib dipilih.'],
            'nominal'     => ['nominal', 'Nominal wajib diisi.'],
            'keterangan'  => ['keterangan', 'Keterangan wajib diisi.'],
        ];
    }

    #[DataProvider('kolomWajib')]
    public function test_kolom_wajib_yang_kosong_ditolak_dengan_pesan_per_kolom(string $kolom, string $pesan): void
    {
        $data = $this->dataValid();
        unset($data[$kolom]);

        $this->simpan($data)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$kolom => $pesan]);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_semua_kolom_wajib_kosong_menolak_keempatnya_sekaligus(): void
    {
        $this->simpan([])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal', 'id_rekening', 'nominal', 'keterangan']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_kolom_opsional_tidak_ikut_dianggap_wajib(): void
    {
        $this->simpan([])
            ->assertStatus(422)
            ->assertJsonMissingValidationErrors(['id_bidang', 'id_kategori_keuangan', 'nomor_nota']);
    }

    public function test_keterangan_lebih_dari_2000_karakter_ditolak(): void
    {
        $this->simpan($this->dataValid(['keterangan' => str_repeat('a', 2001)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['keterangan' => 'Keterangan maksimal 2000 karakter.']);
    }

    public function test_nomor_nota_lebih_dari_100_karakter_ditolak(): void
    {
        $this->simpan($this->dataValid(['nomor_nota' => str_repeat('n', 101)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nomor_nota' => 'Nomor nota maksimal 100 karakter.']);
    }

    // ---------- Pilihan di luar daftar (AC #3) ----------

    public function test_rekening_yang_tidak_ada_ditolak(): void
    {
        $this->simpan($this->dataValid(['id_rekening' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_rekening' => 'Rekening tidak tersedia.']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_rekening_nonaktif_ditolak(): void
    {
        $idNonaktif = $this->buatRekening('Rekening Nonaktif Uji', false);

        $this->simpan($this->dataValid(['id_rekening' => $idNonaktif]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_rekening' => 'Rekening tidak tersedia.']);
    }

    public function test_rekening_bukan_angka_ditolak(): void
    {
        $this->simpan($this->dataValid(['id_rekening' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_rekening' => 'Rekening tidak tersedia.']);
    }

    public function test_bidang_yang_tidak_ada_ditolak(): void
    {
        $this->simpan($this->dataValid(['id_bidang' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_bidang' => 'Bidang tidak tersedia.']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_kategori_yang_tidak_ada_ditolak(): void
    {
        $this->simpan($this->dataValid(['id_kategori_keuangan' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_kategori_keuangan' => 'Kategori tidak tersedia.']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_kategori_khusus_pengeluaran_ditolak_untuk_pemasukan(): void
    {
        $idKeluar = $this->buatKategori('Khusus Keluar Uji', 'keluar');

        $this->simpan($this->dataValid(['id_kategori_keuangan' => $idKeluar]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_kategori_keuangan' => 'Kategori tidak tersedia.']);
    }

    public function test_kategori_nonaktif_ditolak(): void
    {
        $idNonaktif = $this->buatKategori('Kategori Nonaktif Uji', 'masuk', false);

        $this->simpan($this->dataValid(['id_kategori_keuangan' => $idNonaktif]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_kategori_keuangan' => 'Kategori tidak tersedia.']);
    }

    public function test_kegagalan_validasi_lewat_form_biasa_kembali_dengan_galat(): void
    {
        $this->actingAs($this->bendahara)
            ->post(route('keuangan.pemasukan.store'), $this->dataValid(['nominal' => 0]))
            ->assertSessionHasErrors(['nominal']);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    // ---------- Hak akses (AC #4) ----------

    public static function peranSelainBendahara(): array
    {
        return [
            'admin'            => ['Admin'],
            'pimpinan bidang'  => ['Pimpinan Bidang'],
            'anggota bidang'   => ['Anggota Bidang'],
            'penasihat'        => ['Penasihat'],
            'penanggung jawab' => ['Penanggung Jawab'],
        ];
    }

    #[DataProvider('peranSelainBendahara')]
    public function test_peran_selain_bendahara_ditolak_mencatat(string $peran): void
    {
        $pengguna = $this->buatPengguna($peran, $this->idBidang, 'uji164_' . md5($peran));

        $this->actingAs($pengguna)
            ->postJson(route('keuangan.pemasukan.store'), $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    #[DataProvider('peranSelainBendahara')]
    public function test_peran_selain_bendahara_ditolak_melihat_daftar_dan_formulir(string $peran): void
    {
        $pengguna = $this->buatPengguna($peran, $this->idBidang, 'uji164_' . md5($peran));

        $this->actingAs($pengguna)->get(route('keuangan.pemasukan.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('keuangan.pemasukan.create'))->assertForbidden();
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $this->post(route('keuangan.pemasukan.store'), $this->dataValid())->assertRedirect(route('login'));
        $this->get(route('keuangan.pemasukan.index'))->assertRedirect(route('login'));
        $this->get(route('keuangan.pemasukan.create'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    // ---------- Formulir ----------

    public function test_formulir_hanya_memuat_rekening_dan_kategori_aktif_yang_sesuai(): void
    {
        $this->buatRekening('Rekening Nonaktif Formulir', false);
        $this->buatKategori('Kategori Masuk Aktif', 'masuk');
        $this->buatKategori('Kategori Keluar Saja', 'keluar');
        $this->buatKategori('Kategori Nonaktif Formulir', 'masuk', false);

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.pemasukan.create'))
            ->assertOk()
            ->assertViewHas('daftarRekening', function ($daftar) {
                $nama = $daftar->pluck('nama_rekening');

                return $nama->contains('Rekening Uji T164')
                    && ! $nama->contains('Rekening Nonaktif Formulir');
            })
            ->assertViewHas('daftarKategori', function ($daftar) {
                $nama = $daftar->pluck('nama_kategori');

                return $nama->contains('Kategori Masuk Aktif')
                    && ! $nama->contains('Kategori Keluar Saja')
                    && ! $nama->contains('Kategori Nonaktif Formulir');
            });
    }

    // ---------- Tampil di daftar (AC #2, #6) ----------

    public function test_pemasukan_yang_dicatat_muncul_di_daftar_dengan_jenis_dan_status(): void
    {
        $this->simpan($this->dataValid(['keterangan' => 'Donasi tampil di daftar']))->assertStatus(201);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.keterangan', 'Donasi tampil di daftar')
            ->assertJsonPath('data.0.jenis', 'masuk')
            ->assertJsonPath('data.0.status_posting', 'belum_diposting')
            ->assertJsonPath('data.0.nama_rekening', 'Rekening Uji T164');
    }

    public function test_daftar_hanya_memuat_pemasukan_yang_belum_dihapus(): void
    {
        $this->buatTransaksi(['keterangan' => 'Pemasukan aktif']);
        $this->buatTransaksi(['keterangan' => 'Pengeluaran jangan tampil', 'jenis' => 'keluar']);
        $this->buatTransaksi(['keterangan' => 'Pemasukan terhapus', 'dihapus_pada' => now()]);

        $respons = $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->assertSame('Pemasukan aktif', $respons->json('data.0.keterangan'));
    }

    public function test_total_pemasukan_tidak_menghitung_yang_dibatalkan(): void
    {
        $this->buatTransaksi(['nominal' => 1000000, 'status_posting' => 'diposting']);
        $this->buatTransaksi(['nominal' => 250000, 'status_posting' => 'belum_diposting']);
        $this->buatTransaksi(['nominal' => 500000, 'status_posting' => 'batal']);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertJsonPath('totalPemasukan', 1250000);
    }

    public function test_daftar_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('pesan', 'Belum ada catatan pemasukan.');
    }

    public function test_pencarian_keterangan_tidak_membedakan_huruf_dan_memperlakukan_persen_sebagai_teks(): void
    {
        $this->buatTransaksi(['keterangan' => 'Donasi Alumni']);
        $this->buatTransaksi(['keterangan' => 'Iuran rutin']);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index', ['cari' => 'alumni']))
            ->assertJsonPath('total', 1);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.pemasukan.index', ['cari' => '%']))
            ->assertJsonPath('total', 0);
    }

    public function test_nominal_tampil_dengan_format_rupiah_di_halaman_daftar(): void
    {
        $this->buatTransaksi(['nominal' => 1250000, 'keterangan' => 'Donasi format']);

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertSee('1.250.000');
    }

    // ---------- Escape input (AC #4) ----------

    public function test_keterangan_berisi_tag_skrip_tampil_sebagai_teks_biasa(): void
    {
        $this->simpan($this->dataValid(['keterangan' => '<script>alert(1)</script>']))->assertStatus(201);

        $this->assertDatabaseHas('transaksi_keuangan', ['keterangan' => '<script>alert(1)</script>']);

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.pemasukan.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);    }

    // ---------- Log (AC #5) ----------

    public function test_pencatatan_tercatat_di_log_tanpa_data_sensitif(): void
    {
        Log::spy();

        $respons = $this->simpan($this->dataValid(['keterangan' => 'Rahasia donatur Pak Budi']));
        $respons->assertStatus(201);
        $idTransaksi = $respons->json('id_transaksi_keuangan');
        $idPelaku = (int) $this->bendahara->id_pengguna;

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($idTransaksi, $idPelaku) {
                return $pesan === 'Pemasukan organisasi dicatat'
                    && (int) $konteks['pelaku_id'] === $idPelaku
                    && (int) $konteks['id_transaksi_keuangan'] === (int) $idTransaksi
                    && ($konteks['peran'] ?? null) === 'Bendahara'
                    && isset($konteks['dicatat_pada'])
                    && ! array_key_exists('nominal', $konteks)
                    && ! array_key_exists('keterangan', $konteks)
                    && ! str_contains(json_encode($konteks), 'Rahasia donatur');
            })
            ->once();
    }

    // ---------- CSRF (AC #8) ----------

    public function test_simpan_tanpa_token_csrf_ditolak(): void
    {
        // Pemeriksaan CSRF dilewati otomatis saat env "testing"; ganti sementara agar aktif.
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->post(route('keuangan.pemasukan.store'), $this->dataValid())
            ->assertStatus(419);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_simpan_dengan_token_csrf_salah_ditolak(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->withSession(['_token' => 'token-benar'])
            ->post(route('keuangan.pemasukan.store'), $this->dataValid(['_token' => 'token-salah']))
            ->assertStatus(419);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_simpan_dengan_token_csrf_benar_diterima(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->withSession(['_token' => 'token-benar'])
            ->post(route('keuangan.pemasukan.store'), $this->dataValid(['_token' => 'token-benar']))
            ->assertRedirect(route('keuangan.pemasukan.index'));

        $this->assertDatabaseCount('transaksi_keuangan', 1);
    }

        public function test_nominal_lebih_dari_dua_desimal_atau_notasi_ilmiah_ditolak(): void
    {
        foreach (['0.001', '1250000.555', '1e3'] as $nominal) {
            $this->simpan($this->dataValid(['nominal' => $nominal]))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['nominal' => 'Nominal maksimal 2 angka di belakang koma.']);
        }

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_nominal_dengan_dua_desimal_diterima_dan_tersimpan_persis(): void
    {
        $this->simpan($this->dataValid(['nominal' => '0.01']))->assertStatus(201);
        $this->simpan($this->dataValid(['nominal' => '1250000.55']))->assertStatus(201);

        $daftar = DB::table('transaksi_keuangan')->orderBy('id_transaksi_keuangan')->pluck('nominal')->all();

        $this->assertSame('0.01', (string) $daftar[0]);
        $this->assertSame('1250000.55', (string) $daftar[1]);
    }   
}