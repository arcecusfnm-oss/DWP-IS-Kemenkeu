<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-140 (B-072, US-009): nama sistem tampil di header/judul halaman masuk,
 * halaman yang butuh login, dan halaman galat (404 dan 500).
 *
 * Nama sistem tidak ditulis keras di test: diambil dari
 * config('app.nama_sistem') (config/app.php, env NAMA_SISTEM).
 *
 * Pemetaan ke AC:
 * - AC 1: nama memuat "Kemenkeu" dan tampil di header tiap layout
 * - AC 2: ganti nilai config di satu tempat, semua halaman ikut berubah
 * - AC 3: env kosong atau tidak diatur memakai nama bawaan yang memuat "Kemenkeu"
 * - AC 4: urusan CSS (tidak terpotong di ponsel), di luar feature test; cek manual
 * - AC 5: halaman masuk, 404, dan 500 memuat nama sistem
 *
 * Lokasi nama sistem per halaman (sesuai blade):
 * - guest (/login)         : <h1 class="judul-masuk"> dan <title>
 * - ganti kata sandi       : <title> saja (halaman berdiri sendiri)
 * - admin/bidang/penasihat : <header class="topbar"> dan <title>
 * - error 404/500          : <strong class="nama-sistem"> dan <title>
 */
class HeaderNamaSistemTest extends TestCase
{
    use RefreshDatabase;

    private const ELEMEN_HEADER = 'header';

    // ===== helper =====

    private function buatAkun(string $namaPeran, string $username, bool $wajibGantiSandi = false): Pengguna
    {
        $bidang = Bidang::create(['nama_bidang' => 'Bidang ' . $username]);
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => $wajibGantiSandi ? 1 : 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => $bidang->id_bidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function namaSistem(): string
    {
        return (string) config('app.nama_sistem');
    }

    /** Ambil isi bagian halaman yang cocok dengan pola; gagal jelas kalau tidak ada. */
    private function ambilBagian(string $html, string $pola, string $pesanGagal): string
    {
        if (! preg_match_all($pola, $html, $cocok)) {
            $this->fail($pesanGagal);
        }

        return implode("\n", $cocok[0]);
    }

    private function ambilHeader(string $html): string
    {
        $elemen = preg_quote(self::ELEMEN_HEADER, '#');

        return $this->ambilBagian(
            $html,
            '#<' . $elemen . '\b[^>]*>.*?</' . $elemen . '>#is',
            'Halaman tidak punya elemen <' . self::ELEMEN_HEADER . '>. Sesuaikan ELEMEN_HEADER jika layout memakai elemen lain.'
        );
    }

    private function assertJudulMemuatNama(string $html): void
    {
        $judul = $this->ambilBagian($html, '#<title>.*?</title>#is', 'Halaman tidak punya <title>.');

        $this->assertStringContainsString(
            e($this->namaSistem()),
            $judul,
            '<title> tidak memuat nama sistem "' . $this->namaSistem() . '".'
        );
    }

    private function assertHeaderMemuatNama(TestResponse $respons): void
    {
        $html = $respons->getContent();

        $this->assertStringContainsString(
            e($this->namaSistem()),
            $this->ambilHeader($html),
            'Header tidak memuat nama sistem "' . $this->namaSistem() . '".'
        );
        $this->assertJudulMemuatNama($html);
    }

    private function assertH1MasukMemuatNama(string $html): void
    {
        $h1 = $this->ambilBagian(
            $html,
            '#<h1[^>]*judul-masuk[^>]*>.*?</h1>#is',
            'Halaman masuk tidak punya <h1 class="judul-masuk">.'
        );

        $this->assertStringContainsString(e($this->namaSistem()), $h1);
    }

    private function assertBarErrorMemuatNama(string $html): void
    {
        $bar = $this->ambilBagian(
            $html,
            '#<strong class="nama-sistem">.*?</strong>#is',
            'Halaman galat tidak punya <strong class="nama-sistem">.'
        );

        $this->assertStringContainsString(e($this->namaSistem()), $bar);
        $this->assertJudulMemuatNama($html);
    }

    public static function peranBidang(): array
    {
        return [
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    public static function envKosong(): array
    {
        return [
            'tidak diatur' => [null],
            'string kosong' => [''],
            'hanya spasi' => ['   '],
        ];
    }

    // ===== AC 1 dan 3: sumber nama sistem =====

    public function test_nama_sistem_memuat_kata_kemenkeu(): void
    {
        $this->assertStringContainsStringIgnoringCase('Kemenkeu', $this->namaSistem());
    }

    #[DataProvider('envKosong')]
    public function test_env_kosong_memakai_nama_bawaan_yang_memuat_kemenkeu(?string $nilaiEnv): void
    {
        $lama = [
            'putenv' => getenv('NAMA_SISTEM'),
            'env' => $_ENV['NAMA_SISTEM'] ?? null,
            'server' => $_SERVER['NAMA_SISTEM'] ?? null,
        ];

        try {
            if ($nilaiEnv === null) {
                putenv('NAMA_SISTEM');
                unset($_ENV['NAMA_SISTEM'], $_SERVER['NAMA_SISTEM']);
            } else {
                putenv('NAMA_SISTEM=' . $nilaiEnv);
                $_ENV['NAMA_SISTEM'] = $nilaiEnv;
                $_SERVER['NAMA_SISTEM'] = $nilaiEnv;
            }

            // Muat ulang file config supaya fallback-nya dihitung lagi.
            $konfigurasi = require config_path('app.php');
        } finally {
            $lama['putenv'] === false ? putenv('NAMA_SISTEM') : putenv('NAMA_SISTEM=' . $lama['putenv']);

            if ($lama['env'] === null) {
                unset($_ENV['NAMA_SISTEM']);
            } else {
                $_ENV['NAMA_SISTEM'] = $lama['env'];
            }

            if ($lama['server'] === null) {
                unset($_SERVER['NAMA_SISTEM']);
            } else {
                $_SERVER['NAMA_SISTEM'] = $lama['server'];
            }
        }

        $this->assertNotSame('', trim($konfigurasi['nama_sistem']));
        $this->assertStringContainsStringIgnoringCase('Kemenkeu', $konfigurasi['nama_sistem']);
    }

    // ===== AC 2: satu konfigurasi mengatur semua halaman =====

    public function test_ganti_config_nama_sistem_mengubah_semua_halaman(): void
    {
        config(['app.nama_sistem' => 'DWP Kemenkeu-IS']);

        // halaman masuk
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertH1MasukMemuatNama($html);
        $this->assertJudulMemuatNama($html);

        // layout admin
        $admin = $this->buatAkun('Admin', 'admin.ganti.nama');
        $this->assertHeaderMemuatNama(
            $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
        );

        // halaman galat
        $this->assertBarErrorMemuatNama(
            $this->get('/halaman-yang-tidak-ada-xyz')->assertNotFound()->getContent()
        );
    }

    // ===== AC 5: halaman masuk (layout guest, tanpa <header>) =====

    public function test_halaman_masuk_memuat_nama_sistem_di_judul_dan_h1(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertH1MasukMemuatNama($html);
        $this->assertJudulMemuatNama($html);
    }

    // ===== AC 1: ganti kata sandi (halaman berdiri sendiri, nama hanya di <title>) =====

    public function test_halaman_ganti_kata_sandi_judul_memuat_nama_sistem(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'ganti.sandi', wajibGantiSandi: true);

        $respons = $this->actingAs($akun)->get(route('password.edit'))->assertOk();

        $this->assertJudulMemuatNama($respons->getContent());
    }

    // ===== AC 1: halaman yang butuh login, per layout (ada <header class="topbar">) =====

    public function test_layout_admin_header_memuat_nama_sistem(): void
    {
        $admin = $this->buatAkun('Admin', 'admin.header');

        $respons = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->assertHeaderMemuatNama($respons);
    }

    public function test_profil_admin_header_memuat_nama_sistem(): void
    {
        $admin = $this->buatAkun('Admin', 'admin.profil');

        $respons = $this->actingAs($admin)->get(route('admin.profil'))->assertOk();

        $this->assertHeaderMemuatNama($respons);
    }

    #[DataProvider('peranBidang')]
    public function test_layout_bidang_header_memuat_nama_sistem(string $namaPeran): void
    {
        $akun = $this->buatAkun($namaPeran, 'bidang.header.' . str_replace(' ', '.', strtolower($namaPeran)));

        $respons = $this->actingAs($akun)->get(route('program-kerja.bidang-saya'))->assertOk();

        $this->assertHeaderMemuatNama($respons);
    }

    public function test_layout_penasihat_header_memuat_nama_sistem(): void
    {
        $penasihat = $this->buatAkun('Penasihat', 'penasihat.header');

        $respons = $this->actingAs($penasihat)->get(route('penasihat.anggota-bidang.index'))->assertOk();

        $this->assertHeaderMemuatNama($respons);
    }

    public function test_daftar_program_kerja_penasihat_header_memuat_nama_sistem(): void
    {
        $penasihat = $this->buatAkun('Penasihat', 'penasihat.program');

        $respons = $this->actingAs($penasihat)->get(route('penasihat.program-kerja.index'))->assertOk();

        $this->assertHeaderMemuatNama($respons);
    }

    // ===== AC 5: halaman galat (nama di .bar-jendela > .nama-sistem) =====

    public function test_halaman_404_memuat_nama_sistem(): void
    {
        $respons = $this->get('/halaman-yang-tidak-ada-xyz')->assertNotFound();

        $this->assertBarErrorMemuatNama($respons->getContent());
    }

    public function test_view_500_memuat_nama_sistem(): void
    {
        // View di-render langsung supaya tidak tergantung handler exception.
        $html = view('errors.500', ['incidentId' => 'TEST-0001'])->render();

        $this->assertBarErrorMemuatNama($html);
    }

    public function test_halaman_500_asli_memuat_nama_sistem(): void
    {
        // Route /_test-error-500 hanya terdaftar di lingkungan local/testing.
        config(['app.debug' => false]);

        $respons = $this->get('/_test-error-500')->assertStatus(500);

        $this->assertBarErrorMemuatNama($respons->getContent());
    }
}