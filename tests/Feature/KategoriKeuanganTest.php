<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\LogKeamanan;
use Database\Seeders\KategoriKeuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-003 (B-092): pengujian tambah dan daftar kategori transaksi (mata anggaran).
 * Hanya Bendahara yang boleh menambah dan melihat kategori (AC B-092 #5).
 * Skenario: tambah valid tiap jenis, tampil di daftar, muncul di pilihan formulir
 * transaksi sesuai jenis, daftar awal seeder, nama kosong/duplikat, peran lain,
 * tanpa sesi, log, CSRF, escape XSS, dan tabel yang bisa digulir di layar sempit.
 */
class KategoriKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idBidang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = $this->buatBidang('Bendahara');
        $this->bendahara = $this->buatPengguna('Bendahara', $this->idBidang, 'bendahara_uji003');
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

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama_kategori' => 'Iuran Anggota',
            'jenis'         => 'masuk',
        ], $ubah);
    }

    private function simpan(array $data)
    {
        return $this->actingAs($this->bendahara)
            ->postJson(route('keuangan.kategori.store'), $data);
    }

    // ---------- Tambah dan tampil di daftar (AC #1) ----------

    public static function jenisSah(): array
    {
        return [
            'masuk'    => ['masuk'],
            'keluar'   => ['keluar'],
            'keduanya' => ['keduanya'],
        ];
    }

    #[DataProvider('jenisSah')]
    public function test_bendahara_berhasil_menambah_kategori_tiap_jenis(string $jenis): void
    {
        $respons = $this->simpan($this->dataValid(['jenis' => $jenis]));

        $respons->assertStatus(201)
            ->assertJsonPath('pesan', 'Data berhasil disimpan.')
            ->assertJsonPath('nama_kategori', 'Iuran Anggota')
            ->assertJsonPath('jenis', $jenis)
            ->assertJsonPath('aktif', true);

        $this->assertDatabaseHas('kategori_keuangan', [
            'id_kategori_keuangan' => $respons->json('id_kategori_keuangan'),
            'nama_kategori'        => 'Iuran Anggota',
            'jenis'                => $jenis,
            'aktif'                => true,
        ]);
    }

    public function test_nama_dipangkas_spasi_awal_dan_akhir(): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => '   Iuran Rapi   ']))->assertStatus(201);

        $this->assertDatabaseHas('kategori_keuangan', ['nama_kategori' => 'Iuran Rapi']);
    }

    public function test_status_aktif_dari_request_diabaikan(): void
    {
        $this->simpan($this->dataValid(['aktif' => false, 'aktif_manual' => 0]))->assertStatus(201);

        $this->assertDatabaseHas('kategori_keuangan', [
            'nama_kategori' => 'Iuran Anggota',
            'aktif'         => true,
        ]);
    }

    public function test_kategori_baru_tampil_di_daftar_json(): void
    {
        $this->simpan($this->dataValid())->assertStatus(201);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nama_kategori', 'Iuran Anggota')
            ->assertJsonPath('data.0.jenis', 'masuk')
            ->assertJsonPath('data.0.aktif', true)
            ->assertJsonPath('pesan', null);
    }

    public function test_kategori_baru_tampil_di_halaman_daftar(): void
    {
        $this->actingAs($this->bendahara)
            ->post(route('keuangan.kategori.store'), $this->dataValid(['jenis' => 'keduanya']))
            ->assertRedirect(route('keuangan.kategori.index'))
            ->assertSessionHas('sukses', 'Data berhasil disimpan.');

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertSee('Iuran Anggota')
            ->assertSee('Masuk dan Keluar');
    }

    public function test_daftar_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('pesan', 'Belum ada kategori transaksi.');

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertSee('Belum ada kategori transaksi.');
    }

    // ---------- Muncul di pilihan formulir transaksi sesuai jenis (AC #2) ----------

    public function test_kategori_baru_langsung_muncul_di_pilihan_formulir_pemasukan_sesuai_jenis(): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Masuk', 'jenis' => 'masuk']))->assertStatus(201);
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Keduanya', 'jenis' => 'keduanya']))->assertStatus(201);
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Keluar', 'jenis' => 'keluar']))->assertStatus(201);

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.pemasukan.create'))
            ->assertOk()
            ->assertViewHas('daftarKategori', function ($daftar) {
                $nama = $daftar->pluck('nama_kategori');

                return $nama->contains('Baru Masuk')
                    && $nama->contains('Baru Keduanya')
                    && ! $nama->contains('Baru Keluar');
            });
    }

    public function test_kategori_baru_langsung_muncul_di_pilihan_formulir_pengeluaran_sesuai_jenis(): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Masuk', 'jenis' => 'masuk']))->assertStatus(201);
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Keduanya', 'jenis' => 'keduanya']))->assertStatus(201);
        $this->simpan($this->dataValid(['nama_kategori' => 'Baru Keluar', 'jenis' => 'keluar']))->assertStatus(201);

        // assertSee jalan baik formulirnya sudah view maupun masih JSON
        $this->actingAs($this->bendahara)
            ->get(route('keuangan.pengeluaran.create'))
            ->assertOk()
            ->assertSee('Baru Keluar')
            ->assertSee('Baru Keduanya')
            ->assertDontSee('Baru Masuk');
    }

    // ---------- Daftar awal (AC #3) ----------

    public function test_daftar_awal_berisi_donasi_dan_biaya_operasional_saja(): void
    {
        $this->seed(KategoriKeuanganSeeder::class);
        $this->seed(KategoriKeuanganSeeder::class);

        $this->assertDatabaseCount('kategori_keuangan', 2);
        $this->assertDatabaseHas('kategori_keuangan', ['nama_kategori' => 'Donasi', 'jenis' => 'masuk', 'aktif' => true]);
        $this->assertDatabaseHas('kategori_keuangan', ['nama_kategori' => 'Biaya Operasional', 'jenis' => 'keluar', 'aktif' => true]);
        $this->assertDatabaseMissing('kategori_keuangan', ['nama_kategori' => 'Sewa Stand']);
        $this->assertDatabaseMissing('kategori_keuangan', ['nama_kategori' => 'Keperluan Bazar']);

        $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    // ---------- Nama kosong atau sudah ada (AC #4) ----------

    public static function namaKosong(): array
    {
        return [
            'string kosong' => [''],
            'hanya spasi'   => ['    '],
            'null'          => [null],
        ];
    }

    #[DataProvider('namaKosong')]
    public function test_nama_kosong_ditolak_dengan_pesan_di_kolom_nama(?string $nama): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => $nama]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_kategori' => 'Nama kategori wajib diisi.']);

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    public static function namaDuplikat(): array
    {
        return [
            'persis sama'          => ['Donasi'],
            'beda huruf besar'     => ['DONASI'],
            'dengan spasi tepi'    => ['  Donasi  '],
        ];
    }

    #[DataProvider('namaDuplikat')]
    public function test_nama_yang_sudah_ada_ditolak_dengan_pesan_di_kolom_nama(string $nama): void
    {
        $this->buatKategori('Donasi', 'masuk');

        $this->simpan($this->dataValid(['nama_kategori' => $nama, 'jenis' => 'keluar']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_kategori' => 'Nama kategori sudah ada.']);

        $this->assertDatabaseCount('kategori_keuangan', 1);
    }

    public function test_nama_yang_sudah_ada_walau_nonaktif_tetap_ditolak(): void
    {
        $this->buatKategori('Kategori Lama', 'masuk', false);

        $this->simpan($this->dataValid(['nama_kategori' => 'Kategori Lama']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_kategori' => 'Nama kategori sudah ada.']);
    }

    public function test_nama_lebih_dari_100_karakter_ditolak(): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => str_repeat('a', 101)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_kategori' => 'Nama kategori maksimal 100 karakter.']);
    }

    public static function jenisTidakSah(): array
    {
        return [
            'kosong'       => ['', 'Jenis kategori wajib dipilih.'],
            'di luar daftar' => ['transfer', 'Jenis kategori tidak tersedia.'],
            'huruf besar'  => ['MASUK', 'Jenis kategori tidak tersedia.'],
        ];
    }

    #[DataProvider('jenisTidakSah')]
    public function test_jenis_tidak_sah_ditolak(string $jenis, string $pesan): void
    {
        $this->simpan($this->dataValid(['jenis' => $jenis]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['jenis' => $pesan]);

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    public function test_nama_duplikat_lewat_form_biasa_kembali_dengan_galat_di_kolom_nama(): void
    {
        $this->buatKategori('Donasi', 'masuk');

        $this->actingAs($this->bendahara)
            ->from(route('keuangan.kategori.index'))
            ->post(route('keuangan.kategori.store'), $this->dataValid(['nama_kategori' => 'Donasi']))
            ->assertRedirect(route('keuangan.kategori.index'))
            ->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah ada.']);

        $this->actingAs($this->bendahara)
            ->withSession(['errors' => session('errors')])
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertSee('Nama kategori sudah ada.');
    }

    // ---------- Otorisasi (AC #5) ----------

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
    public function test_peran_selain_bendahara_ditolak_menambah(string $peran): void
    {
        $pengguna = $this->buatPengguna($peran, $this->idBidang, 'uji003_' . md5($peran));

        $this->actingAs($pengguna)
            ->postJson(route('keuangan.kategori.store'), $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    #[DataProvider('peranSelainBendahara')]
    public function test_peran_selain_bendahara_ditolak_melihat_daftar(string $peran): void
    {
        $pengguna = $this->buatPengguna($peran, $this->idBidang, 'uji003_' . md5($peran));

        $this->actingAs($pengguna)->get(route('keuangan.kategori.index'))->assertForbidden();
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->post(route('keuangan.kategori.store'), $this->dataValid())->assertRedirect(route('login'));
        $this->get(route('keuangan.kategori.index'))->assertRedirect(route('login'));
        $this->postJson(route('keuangan.kategori.store'), $this->dataValid())->assertUnauthorized();

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    // ---------- Log (AC #5) ----------

    public function test_penambahan_tercatat_di_log_dengan_id_acak(): void
    {
        Log::spy();

        $respons = $this->simpan($this->dataValid());
        $respons->assertStatus(201);
        $idKategori = (int) $respons->json('id_kategori_keuangan');
        $idAnonim = LogKeamanan::idAnonim((int) $this->bendahara->id_pengguna);

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($idKategori, $idAnonim) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'tambah_kategori_keuangan'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null) === $idAnonim
                    && (int) ($konteks['id_kategori_keuangan'] ?? 0) === $idKategori
                    && ($konteks['peran'] ?? null) === 'Bendahara'
                    && isset($konteks['waktu'], $konteks['ip'])
                    && ! str_contains(json_encode($konteks), 'bendahara_uji003');
            })
            ->once();
    }

    public function test_penambahan_yang_gagal_validasi_tidak_dicatat_sebagai_berhasil(): void
    {
        Log::spy();

        $this->simpan($this->dataValid(['nama_kategori' => '']))->assertStatus(422);

        Log::shouldNotHaveReceived('info');
    }

    // ---------- CSRF (AC #6) ----------

    public function test_simpan_tanpa_token_csrf_ditolak(): void
    {
        // Pemeriksaan CSRF dilewati otomatis saat env "testing"; ganti sementara agar aktif.
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->post(route('keuangan.kategori.store'), $this->dataValid())
            ->assertStatus(419);

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    public function test_simpan_dengan_token_csrf_salah_ditolak(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->withSession(['_token' => 'token-benar'])
            ->post(route('keuangan.kategori.store'), $this->dataValid(['_token' => 'token-salah']))
            ->assertStatus(419);

        $this->assertDatabaseCount('kategori_keuangan', 0);
    }

    public function test_simpan_dengan_token_csrf_benar_diterima(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->withSession(['_token' => 'token-benar'])
            ->post(route('keuangan.kategori.store'), $this->dataValid(['_token' => 'token-benar']))
            ->assertRedirect(route('keuangan.kategori.index'));

        $this->assertDatabaseCount('kategori_keuangan', 1);
    }

    public function test_formulir_memuat_token_csrf(): void
    {
        $this->actingAs($this->bendahara)
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    // ---------- Tampilan (AC #7) dan escape ----------

    public function test_tabel_dibungkus_wadah_gulir_mendatar_dan_formulir_satu_kolom_di_layar_sempit(): void
    {
        $this->buatKategori('Donasi', 'masuk');

        $html = $this->actingAs($this->bendahara)
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false)
            ->getContent();

        // .bidang-table-wrapper memakai overflow-x: auto (public/css/admin.css).
        $this->assertMatchesRegularExpression(
            '/<div class="bidang-table-wrapper">\s*<table class="bidang-table/',
            $html
        );
        $this->assertStringContainsString('@media (max-width: 600px)', $html);
        $this->assertMatchesRegularExpression(
            '/\.kategori-grid\s*\{\s*grid-template-columns:\s*minmax\(0,\s*1fr\);/',
            $html
        );
    }

    public function test_nama_berisi_tag_skrip_tampil_sebagai_teks_biasa(): void
    {
        $this->simpan($this->dataValid(['nama_kategori' => '<script>alert(1)</script>']))->assertStatus(201);

        $this->actingAs($this->bendahara)
            ->get(route('keuangan.kategori.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
