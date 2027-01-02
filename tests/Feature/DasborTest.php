<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-004 (B-120, US-011): dasbor semua peran.
 * AC 1-5. AC 6 (375 px) diuji manual.
 */
class DasborTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    private const HARI_INI = '2031-06-15';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(self::HARI_INI . ' 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public static function semuaPeran(): array
    {
        return [
            'admin' => ['Admin', null],
            'penanggung jawab' => ['Penanggung Jawab', null],
            'ketua bidang' => ['Pimpinan Bidang', 'Ekonomi'],
            'anggota bidang' => ['Anggota Bidang', 'Ekonomi'],
            'bendahara' => ['Bendahara', null],
            'penasihat' => ['Penasihat', null],
            'ketua dwp' => ['Ketua DWP', null],
        ];
    }

    // ---- AC 1 & 2: acara mendatang dan kegiatan terbaru tiap peran ----

    #[DataProvider('semuaPeran')]
    public function test_isi_dasbor_tiap_peran(string $peran, ?string $bidang): void
    {
        $akun = $this->masuk($peran, $bidang);
        $program = $this->programEkonomi($akun, 'Program Uji');
        $this->kegiatan($program, $akun, 'Acara Bulan Depan', '2031-07-01');
        $this->kegiatan($program, $akun, 'Acara Sedang Berjalan', '2031-06-14', '2031-06-16');
        $this->kegiatan($program, $akun, 'Kegiatan Bulan Lalu', '2031-05-01');

        $data = $this->getJson('/api/dasbor')->assertOk();

        $this->assertSame(
            ['Acara Sedang Berjalan', 'Acara Bulan Depan'],
            array_column($data->json('acara_mendatang.data'), 'nama_kegiatan')
        );
        $this->assertSame(
            ['Kegiatan Bulan Lalu'],
            array_column($data->json('kegiatan_terbaru.data'), 'nama_kegiatan')
        );
        $this->get($this->halaman($peran))
            ->assertOk()
            ->assertSee('Acara Sedang Berjalan')
            ->assertSee('Acara Bulan Depan')
            ->assertSee('Kegiatan Bulan Lalu');
    }

    public function test_daftar_dibatasi_lima_dan_terurut(): void
    {
        $akun = $this->masuk('Bendahara');
        $program = $this->programEkonomi($akun, 'Program Uji');

        foreach (range(1, 7) as $i) {
            $this->kegiatan($program, $akun, "Depan {$i}", "2031-07-0{$i}");
            $this->kegiatan($program, $akun, "Lalu {$i}", "2031-05-0{$i}");
        }

        $data = $this->getJson('/api/dasbor')->assertOk();

        $this->assertSame(
            ['Depan 1', 'Depan 2', 'Depan 3', 'Depan 4', 'Depan 5'],
            array_column($data->json('acara_mendatang.data'), 'nama_kegiatan')
        );
        $this->assertSame(
            ['Lalu 7', 'Lalu 6', 'Lalu 5', 'Lalu 4', 'Lalu 3'],
            array_column($data->json('kegiatan_terbaru.data'), 'nama_kegiatan')
        );
    }

    // ---- AC 3: tautan sesuai hak ----

    #[DataProvider('semuaPeran')]
    public function test_tautan_dasbor_sama_dengan_menu_dan_bisa_dibuka(string $peran, ?string $bidang): void
    {
        $this->masuk($peran, $bidang);
        $html = $this->get($this->halaman($peran))->assertOk()->getContent();

        $menu = $this->tautan($html, 'side-link');
        unset($menu['Dasbor']);
        $dasbor = $this->tautan($html, 'rk-tautan');

        $this->assertNotEmpty($dasbor);
        $this->assertSame($menu, $dasbor);
        $this->assertSame(
            array_keys($dasbor),
            array_column($this->getJson('/api/dasbor')->json('tautan_menu'), 'label')
        );

        foreach ($dasbor as $label => $url) {
            $this->assertLessThan(400, $this->get($url)->getStatusCode(), "{$peran}: {$label}");
        }
    }

    public static function hakTautan(): array
    {
        return [
            'admin' => ['Admin', null, ['Kelola Akun', 'Kelola Anggota'], ['Pemasukan']],
            'bendahara' => ['Bendahara', null, ['Pemasukan', 'Permintaan Dana'], ['Kelola Akun', 'Program Kerja']],
            'penasihat' => ['Penasihat', null, ['Program Kerja', 'Alokasi Dana'], ['Kelola Akun', 'Pemasukan', 'Persuratan']],
            'wakil ketua sekretariat' => ['Penanggung Jawab', 'Sekretariat', ['Persuratan'], ['Surat Keputusan', 'Kelola Akun']],
            'anggota ekonomi' => ['Anggota Bidang', 'Ekonomi', ['Dhawa Fest', 'Laporan Realisasi'], ['Persuratan', 'Pemasukan']],
            'anggota sekretariat' => ['Anggota Bidang', 'Sekretariat', ['Persuratan'], ['Surat Keputusan', 'Dhawa Fest']],
            'ketua bidang pendidikan' => ['Pimpinan Bidang', 'Pendidikan', ['Program Kerja'], ['Dhawa Fest', 'Laporan Realisasi']],
        ];
    }

    #[DataProvider('hakTautan')]
    public function test_tautan_mengikuti_peran_dan_bidang(string $peran, ?string $bidang, array $ada, array $tidakAda): void
    {
        $this->masuk($peran, $bidang);
        $label = array_column($this->getJson('/api/dasbor')->assertOk()->json('tautan_menu'), 'label');

        foreach ($ada as $nama) {
            $this->assertContains($nama, $label);
        }
        foreach ($tidakAda as $nama) {
            $this->assertNotContains($nama, $label);
        }
    }

    // ---- AC 4: bagian tanpa data ----

    #[DataProvider('semuaPeran')]
    public function test_bagian_kosong_menampilkan_pesan(string $peran, ?string $bidang): void
    {
        $this->masuk($peran, $bidang);

        $this->getJson('/api/dasbor')
            ->assertOk()
            ->assertJsonPath('acara_mendatang.data', [])
            ->assertJsonPath('kegiatan_terbaru.data', []);

        // Dasbor Anggota memakai daftar "Kegiatan Mendatang" bidangnya sendiri.
        $this->get($this->halaman($peran))
            ->assertOk()
            ->assertSee($peran === 'Anggota Bidang' ? 'Belum ada kegiatan mendatang.' : 'Belum ada acara mendatang.')
            ->assertSee('Belum ada kegiatan terbaru.');
    }

    // ---- AC 5: hanya data yang boleh dilihat, hanya setelah masuk ----

    #[DataProvider('semuaPeran')]
    public function test_kegiatan_terhapus_dan_terarsip_tidak_tampil(string $peran, ?string $bidang): void
    {
        $akun = $this->masuk($peran, $bidang);

        $aktif = $this->programEkonomi($akun, 'Program Aktif');
        $this->kegiatan($aktif, $akun, 'Kegiatan Terlihat', '2031-07-01');
        $this->kegiatan($aktif, $akun, 'Rahasia Hapus Depan', '2031-07-02', null, true);
        $this->kegiatan($aktif, $akun, 'Rahasia Hapus Lalu', '2031-05-02', null, true);

        $terhapus = $this->programEkonomi($akun, 'Program Terhapus');
        DB::table('program_kerja')->where('id_program_kerja', $terhapus)->update(['dihapus_pada' => now()]);
        $this->kegiatan($terhapus, $akun, 'Rahasia Program Terhapus', '2031-07-03');

        $terarsip = $this->programEkonomi($akun, 'Program Terarsip');
        DB::table('program_kerja')->where('id_program_kerja', $terarsip)->update(['diarsipkan_pada' => now()]);
        $this->kegiatan($terarsip, $akun, 'Rahasia Arsip Depan', '2031-07-04');
        $this->kegiatan($terarsip, $akun, 'Rahasia Arsip Lalu', '2031-05-04');

        $json = $this->getJson('/api/dasbor')->assertOk();

        $this->assertSame(['Kegiatan Terlihat'], array_column($json->json('acara_mendatang.data'), 'nama_kegiatan'));
        $this->assertSame([], $json->json('kegiatan_terbaru.data'));
        $this->get($this->halaman($peran))
            ->assertOk()
            ->assertSee('Kegiatan Terlihat')
            ->assertDontSee('Rahasia');
    }

    #[DataProvider('semuaPeran')]
    public function test_data_pribadi_anggota_tidak_tampil(string $peran, ?string $bidang): void
    {
        $akun = $this->masuk($peran, $bidang);
        DB::table('anggota')->insert([
            'nama_lengkap' => 'Anggota Privat',
            'nomor_telepon' => '081299998888',
            'alamat_lengkap' => 'Jalan Privat Nomor 7',
            'id_bidang' => $this->bidang('Ekonomi'),
            'status' => 'aktif',
            'dibuat_oleh' => $akun->id_pengguna,
        ]);

        foreach (['/api/dasbor', $this->halaman($peran)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Anggota Privat')
                ->assertDontSee('081299998888')
                ->assertDontSee('Jalan Privat Nomor 7');
        }
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $this->getJson('/api/dasbor')->assertUnauthorized();

        foreach (['dasbor.index', 'dasbor.bidang', 'admin.dashboard'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('login'));
        }
    }

    // ---- Pembantu ----

    private function masuk(string $peran, ?string $bidang = null): Pengguna
    {
        $akun = $this->akun($peran, $bidang ? $this->bidang($bidang) : null);
        $this->actingAs($akun);

        return $akun;
    }

    private function halaman(string $peran): string
    {
        return route(match ($peran) {
            'Admin' => 'admin.dashboard',
            'Anggota Bidang' => 'dasbor.bidang',
            default => 'dasbor.index',
        });
    }

    private function programEkonomi(Pengguna $pembuat, string $nama): int
    {
        return $this->program($this->bidang('Ekonomi'), $pembuat->id_pengguna, $nama, 'Disetujui');
    }

    private function kegiatan(int $idProgram, Pengguna $pembuat, string $nama, string $mulai, ?string $selesai = null, bool $dihapus = false): void
    {
        DB::table('kegiatan')->insert([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => $nama,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai ?? $mulai,
            'deskripsi' => 'Deskripsi uji',
            'dibuat_oleh' => $pembuat->id_pengguna,
            'dihapus_pada' => $dihapus ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Tautan berkelas $kelas: label => alamat, sesuai urutan di halaman. */
    private function tautan(string $html, string $kelas): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8">' . $html);

        $hasil = [];
        foreach ((new \DOMXPath($dom))->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' {$kelas} ')]") as $a) {
            $hasil[trim($a->textContent)] = $a->getAttribute('href');
        }

        return $hasil;
    }
}
