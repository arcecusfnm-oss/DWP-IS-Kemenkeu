<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Services\AkunAnggotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * B-028: akun login dibuat otomatis saat impor anggota.
 */
class AkunOtomatisImporTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private int $idBidang;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (config('dwp.peran') as $peran) {
            Peran::firstOrCreate(['nama_peran' => $peran]);
        }

        $this->idBidang = Bidang::firstOrCreate(['nama_bidang' => 'Ekonomi'])->id_bidang;
        $this->admin = $this->buatAkun('Admin', 'admin_akun', 'Admin Uji');
    }

    private function buatAkun(string $peran, string $username, string $nama, ?int $idBidang = null): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => $nama,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Rahasia#12345',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => Peran::where('nama_peran', $peran)->value('id_peran'),
            'id_bidang' => $idBidang,
        ]);
    }

    /** @param array<int, array{0:string, 1?:string, 2?:string}> $orang [nama, tempat-tanggal, posisi] */
    private function impor(array $orang): array
    {
        $baris = ['"Nama Asli","Tempat Tanggal Lahir","Posisi di Kepengurusan","Bidang di Kepengurusan"'];

        foreach ($orang as $o) {
            $baris[] = '"'.$o[0].'","'.($o[1] ?? 'Jakarta, 17 Agustus 1985').'","'.($o[2] ?? '').'","Ekonomi"';
        }

        $this->actingAs($this->admin)->post(route('admin.anggota.impor'), [
            'file' => UploadedFile::fake()->createWithContent('anggota.csv', implode("\n", $baris)),
        ])->assertSessionHasNoErrors();

        return session('hasil_impor');
    }

    private function idPenggunaAnggota(string $nama): ?int
    {
        return DB::table('anggota')->where('nama_lengkap', $nama)->value('id_pengguna');
    }

    public function test_anggota_baru_dibuatkan_akun_dengan_sandi_dari_tanggal_lahir(): void
    {
        $hasil = $this->impor([['Suryani Dewi']]);

        $akun = Pengguna::where('nama_pengguna', 'suryani.dewi')->firstOrFail();

        $this->assertSame('Suryani Dewi', $akun->nama_lengkap);
        $this->assertSame('aktif', $akun->status);
        $this->assertTrue($akun->perlu_ganti_kata_sandi);
        $this->assertSame($this->idBidang, (int) $akun->id_bidang);
        $this->assertSame('Anggota Bidang', $akun->peran->nama_peran);
        $this->assertTrue(Hash::check('Dwp@170885', $akun->kata_sandi_hash));
        $this->assertSame($akun->id_pengguna, $this->idPenggunaAnggota('Suryani Dewi'));
        $this->assertSame('suryani.dewi', $hasil['akun_dibuat'][0]['username']);
    }

    public static function contohNama(): array
    {
        return [
            'gelar setelah koma' => ['Suryani Dewi, S.E., M.M.', 'suryani.dewi'],
            'gelar tanpa koma' => ['Dr. Sri Chusri Haryanti M.Si', 'sri.chusri'],
            'sapaan Ny.' => ['Ny. Wiwik Suryo', 'wiwik.suryo'],
            'sapaan menempel' => ['Ny.Wiwik Suryo', 'wiwik.suryo'],
            'satu kata' => ['Suryani', 'suryani'],
            'tanda petik' => ["Nur'aini Putri", 'nuraini.putri'],
        ];
    }

    #[DataProvider('contohNama')]
    public function test_nama_pengguna_tanpa_sapaan_dan_gelar(string $nama, string $harapan): void
    {
        $this->assertSame($harapan, app(AkunAnggotaService::class)->namaPengguna($nama));
    }

    public function test_urutan_nama_pengguna_saat_sudah_dipakai(): void
    {
        $layanan = app(AkunAnggotaService::class);
        $nama = 'Suryani Dewi Lestari';

        foreach (['suryani.dewi', 'suryani.lestari', 'dewi.suryani', 'suryani.dewi2'] as $i => $harapan) {
            $this->assertSame($harapan, $layanan->namaPengguna($nama), "percobaan ke-{$i}");
            $this->buatAkun('Anggota Bidang', $harapan, 'Orang '.$i);
        }
    }

    public function test_impor_ulang_tidak_membuat_akun_ganda(): void
    {
        $this->impor([['Suryani Dewi']]);
        $hasil = $this->impor([['Suryani Dewi']]);

        $this->assertDatabaseCount('pengguna', 2); // admin + 1
        $this->assertSame([], $hasil['akun_dibuat']);
    }

    public function test_tanpa_tanggal_lahir_tidak_dibuatkan_akun_sampai_diisi(): void
    {
        $hasil = $this->impor([['Rina Putri', '']]);

        $this->assertNull($this->idPenggunaAnggota('Rina Putri'));
        $this->assertSame('Rina Putri', $hasil['tanpa_akun'][0]['nama']);
        $this->assertDatabaseCount('pengguna', 1);

        $hasil = $this->impor([['Rina Putri', 'Bogor, 2 Januari 1990']]);

        $this->assertSame('rina.putri', $hasil['akun_dibuat'][0]['username']);
        $this->assertTrue(Hash::check(
            'Dwp@020190',
            Pengguna::where('nama_pengguna', 'rina.putri')->value('kata_sandi_hash')
        ));
    }

    public function test_akun_yang_sudah_ada_dengan_nama_dan_bidang_sama_disambungkan(): void
    {
        $lama = $this->buatAkun('Pimpinan Bidang', 'bu.suryani', 'Suryani Dewi', $this->idBidang);

        $hasil = $this->impor([['Suryani Dewi']]);

        $this->assertDatabaseCount('pengguna', 2);
        $this->assertSame($lama->id_pengguna, $this->idPenggunaAnggota('Suryani Dewi'));
        $this->assertSame('bu.suryani', $hasil['akun_disambungkan'][0]['username']);
        $this->assertTrue(Hash::check('Rahasia#12345', $lama->fresh()->kata_sandi_hash));
    }

    public function test_akun_bernama_sama_di_bidang_lain_hanya_dilaporkan(): void
    {
        $bidangLain = Bidang::firstOrCreate(['nama_bidang' => 'Pendidikan'])->id_bidang;
        $this->buatAkun('Anggota Bidang', 'suryani.lain', 'Suryani Dewi', $bidangLain);

        $hasil = $this->impor([['Suryani Dewi']]);

        $this->assertNull($this->idPenggunaAnggota('Suryani Dewi'));
        $this->assertDatabaseCount('pengguna', 2);
        $this->assertStringContainsString('suryani.lain', $hasil['tanpa_akun'][0]['alasan']);
    }

    public function test_baris_penasihat_tidak_masuk_data_anggota(): void
    {
        $hasil = $this->impor([['Ratna Sari', 'Jakarta, 1 Maret 1970', 'Penasihat/Wakil Penasihat']]);

        $this->assertDatabaseCount('pengguna', 1);
        $this->assertDatabaseCount('anggota', 0);
        $this->assertSame(['Ratna Sari'], $hasil['penasihat']);
        $this->assertSame(0, $hasil['gagal']);

        $this->actingAs($this->admin)
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertSee('Penasihat tidak dimasukkan ke data anggota')
            ->assertSee('Semua baris berhasil diproses.');
    }

    public function test_halaman_anggota_menampilkan_pengumuman_tanpa_sandi_per_orang(): void
    {
        $this->impor([['Suryani Dewi', 'Bogor, 2 Januari 1990']]);

        $this->actingAs($this->admin)
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertSee('Salin pengumuman')
            ->assertSee('Suryani Dewi: suryani.dewi')
            ->assertDontSee('Dwp@020190');
    }
}
