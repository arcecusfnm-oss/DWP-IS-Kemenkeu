<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-117 (B-102): feature test alokasi dana ke bidang (endpoint T-115).
 *
 * Skenario: alokasi valid (AC 1, AC 4), tampil pada rekap bidang (AC 2),
 * nominal tidak sah dan bidang tidak ada (AC 3), non-Bendahara (AC 5).
 * Tambahan: tanpa sesi (AC 5), tanpa CSRF dan log bebas data sensitif (AC 6),
 * serta akses rekap (endpoint T-120).
 *
 * Mandiri: peran, bidang, rekening, dan akun dibuat di dalam test.
 * RefreshDatabase, pola yang sama dengan AnggotaBidangSayaTest (T-54).
 */
class AlokasiDanaTest extends TestCase
{
    use RefreshDatabase;

    private Bidang $ekonomi;

    private Bidang $pendidikan;

    private Pengguna $bendahara;

    private int $idRekening;

    // ---------------------------------------------------------------- setup

    protected function setUp(): void
    {
        parent::setUp();

        $this->ekonomi    = $this->bidang('Ekonomi');
        $this->pendidikan = $this->bidang('Pendidikan');
        $this->bendahara  = $this->buatAkun('Bendahara', $this->bidang('Bendahara')->id_bidang);
        $this->idRekening = $this->buatRekening('Rekening Uji T117', true);
    }

    private function buatAkun(string $namaPeran, ?int $idBidang): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);
        $username = 'uji_' . uniqid();

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap'           => 'Akun ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => Hash::make('Rahasia123!'),
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran'               => $peran->id_peran,
            'id_bidang'              => $idBidang,
            'created_at'             => now(),
            'updated_at'             => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function bidang(string $nama): Bidang
    {
        return Bidang::firstOrCreate(['nama_bidang' => $nama]);
    }

    private function buatRekening(string $nama, bool $aktif): int
    {
        return DB::table('rekening')->insertGetId([
            'nama_rekening' => $nama,
            'jenis'         => 'bank',
            'aktif'         => $aktif,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], 'id_rekening');
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'id_bidang'        => $this->ekonomi->id_bidang,
            'nominal'          => 1000000,
            'id_rekening_asal' => $this->idRekening,
            'tanggal'          => '2026-12-24',
            'keterangan'       => 'Alokasi uji T-117',
        ], $ubah);
    }

    private function catat(array $ubah = [])
    {
        return $this->actingAs($this->bendahara)
            ->postJson(route('bendahara.alokasi-dana.store'), $this->dataValid($ubah));
    }

    // ------------------------------------------------- AC 1 dan AC 4: alokasi valid

    public function test_bendahara_berhasil_mencatat_alokasi_beserta_pencatat_dan_waktu(): void
    {
        $this->catat(['nominal' => '1500000.75'])
            ->assertCreated()
            ->assertJsonPath('data.id_bidang', $this->ekonomi->id_bidang)
            ->assertJsonPath('data.nominal', '1500000.75');

        $this->assertDatabaseHas('alokasi_dana', [
            'id_bidang'        => $this->ekonomi->id_bidang,
            'id_rekening_asal' => $this->idRekening,
            'nominal'          => '1500000.75',
            'tanggal'          => '2026-12-24',
            'keterangan'       => 'Alokasi uji T-117',
            'dicatat_oleh'     => $this->bendahara->id_pengguna,
        ]);
        $this->assertNotNull(DB::table('alokasi_dana')->value('created_at'));
    }

    public function test_alokasi_tidak_mengubah_saldo_laporan_keuangan(): void
    {
        $this->catat()->assertCreated();

        // Laporan keuangan dihitung dari transaksi_keuangan, jadi tabel itu harus tetap kosong.
        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    // ------------------------------------------------- AC 2: tampil pada rekap bidang

    public function test_alokasi_tampil_pada_rekap_bidang_terkait(): void
    {
        $this->catat(['nominal' => '1000000.25'])->assertCreated();
        $this->catat(['nominal' => '500000.50'])->assertCreated();

        $respons = $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.alokasi-dana.rekap'));

        $respons->assertOk()
            ->assertJsonPath('total_seluruh_bidang', '1500000.75');

        $rekap = collect($respons->json('data'))->keyBy('nama_bidang');

        $this->assertSame(2, $rekap['Ekonomi']['jumlah_alokasi']);
        $this->assertSame('1500000.75', $rekap['Ekonomi']['total_nominal']);

        // Bidang tanpa alokasi tetap tampil dengan nilai nol.
        $this->assertSame(0, $rekap['Pendidikan']['jumlah_alokasi']);
        $this->assertSame('0.00', $rekap['Pendidikan']['total_nominal']);
    }

    // ------------------------------------------------- T-122: rekap alokasi tambahan

    public function test_rekap_menghitung_total_alokasi_dari_beberapa_bidang(): void
    {
        $this->catat([
            'id_bidang' => $this->ekonomi->id_bidang,
            'nominal' => '1000000.25',
        ])->assertCreated();

        $this->catat([
            'id_bidang' => $this->pendidikan->id_bidang,
            'nominal' => '2500000.50',
        ])->assertCreated();

        $respons = $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.alokasi-dana.rekap'));

        $respons->assertOk()
            ->assertJsonPath('total_seluruh_bidang', '3500000.75');

        $rekap = collect($respons->json('data'))->keyBy('nama_bidang');

        $this->assertSame(1, $rekap['Ekonomi']['jumlah_alokasi']);
        $this->assertSame('1000000.25', $rekap['Ekonomi']['total_nominal']);

        $this->assertSame(1, $rekap['Pendidikan']['jumlah_alokasi']);
        $this->assertSame('2500000.50', $rekap['Pendidikan']['total_nominal']);
    }

    public function test_rekap_tanpa_alokasi_menghasilkan_total_nol(): void
    {
        $respons = $this->actingAs($this->bendahara)
            ->getJson(route('keuangan.alokasi-dana.rekap'));

        $respons->assertOk()
            ->assertJsonPath('total_seluruh_bidang', '0.00');

        foreach ($respons->json('data') as $baris) {
            $this->assertSame(0, $baris['jumlah_alokasi']);
            $this->assertSame('0.00', $baris['total_nominal']);
        }
    }

    public function test_tamu_tidak_dapat_mengakses_rekap_alokasi(): void
    {
        $this->getJson(route('keuangan.alokasi-dana.rekap'))
            ->assertUnauthorized();
    }

    // ------------------------------------------------- AC 3: isian tidak sah

    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak_422_dan_tidak_tersimpan(string $kolom, mixed $nilai): void
    {
        $this->catat([$kolom => $nilai])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($kolom);

        $this->assertDatabaseCount('alokasi_dana', 0);
    }

    public function test_rekening_tidak_aktif_ditolak_422(): void
    {
        $idNonaktif = $this->buatRekening('Rekening Nonaktif T117', false);

        $this->catat(['id_rekening_asal' => $idNonaktif])->assertUnprocessable();

        $this->assertDatabaseCount('alokasi_dana', 0);
    }

    // ------------------------------------------------- AC 5: pembatasan peran dan tanpa sesi

    #[DataProvider('peranTidakBerhak')]
    public function test_peran_selain_bendahara_ditolak_403(string $namaPeran): void
    {
        $akun = $this->buatAkun($namaPeran, $this->ekonomi->id_bidang);

        $this->actingAs($akun)
            ->postJson(route('bendahara.alokasi-dana.store'), $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('alokasi_dana', 0);
    }

    public function test_tanpa_sesi_ditolak_dan_diarahkan_ke_halaman_masuk(): void
    {
        $this->postJson(route('bendahara.alokasi-dana.store'), $this->dataValid())->assertUnauthorized();

        $this->post(route('bendahara.alokasi-dana.store'), $this->dataValid())->assertRedirect(route('login'));

        $this->assertDatabaseCount('alokasi_dana', 0);
    }

    #[DataProvider('aksesRekap')]
    public function test_akses_rekap_sesuai_peran(string $namaPeran, int $status): void
    {
        $akun = $this->buatAkun($namaPeran, $this->ekonomi->id_bidang);

        $this->actingAs($akun)
            ->getJson(route('keuangan.alokasi-dana.rekap'))
            ->assertStatus($status);
    }

    public function test_log_tidak_memuat_nominal_dan_keterangan(): void
    {
        \Illuminate\Support\Facades\Log::spy();

        $this->catat(['keterangan' => 'RAHASIA-LOG-CHECK'])->assertCreated();

        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')
            ->withArgs(fn (string $pesan, array $konteks = []) => $pesan === 'keuangan.alokasi_dana_dicatat'
                && ! array_key_exists('nominal', $konteks)
                && ! array_key_exists('keterangan', $konteks))
            ->once();
    }

    // ------------------------------------------------- AC 6: CSRF

    public function test_tanpa_token_csrf_ditolak_419(): void
    {
        // CSRF dilewati otomatis saat env testing, aktifkan dengan env local.
        $this->app['env'] = 'local';

        $this->actingAs($this->bendahara)
            ->post(route('bendahara.alokasi-dana.store'), $this->dataValid())
            ->assertStatus(419);

        $this->assertDatabaseCount('alokasi_dana', 0);
    }

    public function test_log_pencatatan_alokasi_tidak_memuat_data_sensitif(): void
    {
        Log::spy();

        $this->catat(['keterangan' => 'RAHASIA-LOG-T117'])->assertCreated();

        Log::shouldHaveReceived('info')
            ->withArgs(function (string $pesan, array $konteks = []): bool {
                return $pesan === 'keuangan.alokasi_dana_dicatat'
                    && isset($konteks['id_alokasi_dana'])
                    && ! array_key_exists('nominal', $konteks)
                    && ! array_key_exists('keterangan', $konteks)
                    && ! str_contains((string) json_encode($konteks), 'RAHASIA-LOG-T117');
            })
            ->once();
    }

    // ------------------------------------------------- data provider

    public static function isianTidakSah(): array
    {
        return [
            'nominal kosong'      => ['nominal', null],
            'nominal nol'         => ['nominal', 0],
            'nominal negatif'     => ['nominal', -1000],
            'nominal bukan angka' => ['nominal', 'seribu'],
            'nominal tiga desimal' => ['nominal', '0.001'],
            'nominal terlalu besar' => ['nominal', '9999999999999999'],
            'bidang kosong'       => ['id_bidang', null],
            'bidang tidak ada'    => ['id_bidang', 999999],
            'rekening tidak ada'  => ['id_rekening_asal', 999999],
            'tanggal kosong'      => ['tanggal', null],
            'tanggal tidak sah'   => ['tanggal', 'bukan-tanggal'],
        ];
    }

    public static function peranTidakBerhak(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penasihat'        => ['Penasihat'],
            'Pimpinan Bidang'  => ['Pimpinan Bidang'],
            'Anggota Bidang'   => ['Anggota Bidang'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
        ];
    }

    public static function aksesRekap(): array
    {
        return [
            'Penasihat boleh membaca'  => ['Penasihat', 200],
            'Admin ditolak'            => ['Admin', 403],
            'Pimpinan Bidang ditolak'  => ['Pimpinan Bidang', 403],
            'Anggota Bidang ditolak'   => ['Anggota Bidang', 403],
            'Penanggung Jawab boleh membaca' => ['Penanggung Jawab', 200],
            'Ketua DWP boleh membaca'  => ['Ketua DWP', 200],
        ];
    }
}