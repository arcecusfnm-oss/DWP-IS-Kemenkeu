<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-169 (B-119, US-018): menu per peran.
 * AC 1-6. AC 7 (375 px) diuji manual.
 */
class MenuPerPeranTest extends TestCase
{
    use RefreshDatabase;

    // ---- AC 1 & 2: tiap tautan menu (1 klik) boleh dibuka oleh perannya ----

    #[DataProvider('semuaPeran')]
    public function test_setiap_tautan_menu_dapat_dibuka_perannya(string $peran): void
    {
        $this->actingAs($this->buatAkun($peran));
        $tautan = $this->tautanMenu();

        $this->assertNotEmpty($tautan);

        $gagal = [];
        foreach ($tautan as $label => $url) {
            $status = $this->get($url)->getStatusCode();
            if ($status >= 400) {
                $gagal[] = "{$label} ({$status})";
            }
        }

        $this->assertSame([], $gagal, "Menu {$peran} berisi tautan yang tidak bisa dibuka.");
    }

    #[DataProvider('semuaPeran')]
    public function test_menu_tidak_memuat_tautan_mati(string $peran): void
    {
        $this->actingAs($this->buatAkun($peran));
        $html = $this->get(route('dokumen.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('menu-disabled', $html);
        $this->assertDoesNotMatchRegularExpression('/<a href="#"\s+class="side-link/', $html);
    }

    public function test_penasihat_punya_menu_cari_keahlian(): void
    {
        $this->actingAs($this->buatAkun('Penasihat'));

        $this->assertArrayHasKey('Cari Keahlian', $this->tautanMenu());
    }

    // ---- AC 3: Dhawa Fest placeholder, hanya Bidang Ekonomi (keputusan PO) ----

    #[DataProvider('peranBidang')]
    public function test_bidang_ekonomi_melihat_dhawa_fest_sebagai_placeholder(string $peran): void
    {
        $this->actingAs($this->buatAkun($peran));

        $this->assertArrayHasKey('Dhawa Fest', $this->tautanMenu());
        $this->get(route('dhawa-fest.index'))->assertOk()->assertSee('Under Construction');
        $this->post(route('dhawa-fest.index'))->assertStatus(405);
    }

    #[DataProvider('selainEkonomi')]
    public function test_selain_bidang_ekonomi_tidak_mendapat_dhawa_fest(string $peran, ?string $bidang): void
    {
        $this->actingAs($this->buatAkun($peran, $bidang));

        $this->assertArrayNotHasKey('Dhawa Fest', $this->tautanMenu());
        $this->get(route('dhawa-fest.index'))->assertForbidden();
    }

    public function test_halaman_dhawa_fest_hanya_memakai_satu_tata_letak(): void
    {
        $html = $this->actingAs($this->buatAkun('Anggota Bidang'))
            ->get(route('dhawa-fest.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, '</html>'));
    }

    // ---- AC 4: rute di luar hak ditolak ----

    #[DataProvider('ruteDiLuarHak')]
    public function test_rute_di_luar_hak_ditolak_403(string $peran, string $rute): void
    {
        $this->actingAs($this->buatAkun($peran))
            ->get(route($rute))
            ->assertForbidden();
    }

    // ---- AC 5: menu aktif ditandai dan mengikuti peran terbaru ----

    public function test_menu_halaman_yang_dibuka_ditandai_aktif(): void
    {
        $html = $this->actingAs($this->buatAkun('Admin'))
            ->get(route('admin.akun.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(['Kelola Akun'], array_keys($this->baca($html, 'active')));
    }

    public function test_menu_mengikuti_peran_terbaru(): void
    {
        $akun = $this->buatAkun('Anggota Bidang');
        $this->actingAs($akun);
        $this->assertArrayNotHasKey('Pemasukan', $this->tautanMenu());

        $akun->forceFill(['id_peran' => Peran::firstOrCreate(['nama_peran' => 'Bendahara'])->id_peran])->save();
        $this->actingAs(Pengguna::find($akun->id_pengguna));

        $this->assertArrayHasKey('Pemasukan', $this->tautanMenu());
    }

    // ---- AC 6: daftar menu dibentuk di server ----

    public function test_daftar_menu_dibentuk_dari_konfigurasi_server(): void
    {
        config(['menu.bendahara' => [config('menu.bendahara.1')]]);
        $this->actingAs($this->buatAkun('Bendahara'));

        $this->assertSame(['Kalender Acara'], array_keys($this->tautanMenu()));
    }

    // ---- Tanpa sesi ----

    #[DataProvider('halamanBerMenu')]
    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(string $rute): void
    {
        $this->get(route($rute))->assertRedirect(route('login'));
    }

    // ---- Pembantu ----

    private function buatAkun(string $namaPeran, ?string $bidang = 'Ekonomi'): Pengguna
    {
        $idBidang = in_array($namaPeran, ['Pimpinan Bidang', 'Anggota Bidang'], true)
            ? Bidang::firstOrCreate(['nama_bidang' => $bidang])->id_bidang
            : null;

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap'           => 'Akun Uji',
            'nama_pengguna'          => 'uji_' . uniqid(),
            'kata_sandi_hash'        => Hash::make('Rahasia123!'),
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran'               => Peran::firstOrCreate(['nama_peran' => $namaPeran])->id_peran,
            'id_bidang'              => $idBidang,
            'created_at'             => now(),
            'updated_at'             => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    /** Tautan sidebar yang aktif dipakai (yang nonaktif diabaikan). */
    private function tautanMenu(): array
    {
        return $this->baca($this->get(route('dokumen.index'))->assertOk()->getContent());
    }

    private function baca(string $html, ?string $kelas = null): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8">' . $html);

        $hasil = [];
        foreach ((new \DOMXPath($dom))->query('//a[@class]') as $a) {
            $daftar = preg_split('/\s+/', trim($a->getAttribute('class')));
            $url = $a->getAttribute('href');

            if (! in_array('side-link', $daftar, true) || in_array('menu-disabled', $daftar, true)
                || $url === '#' || ($kelas && ! in_array($kelas, $daftar, true))) {
                continue;
            }

            $hasil[trim($a->textContent)] = $url;
        }

        return $hasil;
    }

    public static function semuaPeran(): array
    {
        return [
            'admin' => ['Admin'],
            'penanggung jawab' => ['Penanggung Jawab'],
            'pimpinan bidang' => ['Pimpinan Bidang'],
            'anggota bidang' => ['Anggota Bidang'],
            'bendahara' => ['Bendahara'],
            'penasihat' => ['Penasihat'],
            'ketua dwp' => ['Ketua DWP'],
        ];
    }

    public static function peranBidang(): array
    {
        return [
            'pimpinan ekonomi' => ['Pimpinan Bidang'],
            'anggota ekonomi' => ['Anggota Bidang'],
        ];
    }

    public static function selainEkonomi(): array
    {
        return [
            'admin' => ['Admin', null],
            'penanggung jawab' => ['Penanggung Jawab', null],
            'bendahara' => ['Bendahara', null],
            'penasihat' => ['Penasihat', null],
            'pimpinan pendidikan' => ['Pimpinan Bidang', 'Pendidikan'],
            'anggota pendidikan' => ['Anggota Bidang', 'Pendidikan'],
        ];
    }

    public static function ruteDiLuarHak(): array
    {
        return [
            'admin ke pemasukan' => ['Admin', 'keuangan.pemasukan.index'],
            'penanggung jawab ke dasbor admin' => ['Penanggung Jawab', 'admin.dashboard'],
            'pimpinan ke kelola akun' => ['Pimpinan Bidang', 'admin.akun.index'],
            'anggota ke data vendor' => ['Anggota Bidang', 'keuangan.vendor.index'],
            'bendahara ke rekap semester' => ['Bendahara', 'laporan-kegiatan.rekap-semester'],
            'penasihat ke pemasukan' => ['Penasihat', 'keuangan.pemasukan.index'],
        ];
    }

    public static function halamanBerMenu(): array
    {
        return [
            'dhawa fest' => ['dhawa-fest.index'],
            'struktur organisasi' => ['struktur-organisasi'],
            'dasbor admin' => ['admin.dashboard'],
            'pemasukan' => ['keuangan.pemasukan.index'],
            'dokumen' => ['dokumen.index'],
        ];
    }
}