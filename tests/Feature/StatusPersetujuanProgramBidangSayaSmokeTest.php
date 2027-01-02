<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test T-113 (B-124, US-201): status persetujuan program bidang saya.
 * Test lengkap B-124 ada di T-115.
 */
class StatusPersetujuanProgramBidangSayaSmokeTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $namaPeran, ?Bidang $bidang = null): Pengguna
    {
        $p = new Pengguna;
        $p->nama_lengkap = 'Uji '.$namaPeran;
        $p->nama_pengguna = 'uji_'.uniqid();
        $p->kata_sandi_hash = Hash::make('Rahasia#123');
        $p->status = 'aktif';
        $p->perlu_ganti_kata_sandi = false;
        $p->id_peran = Peran::firstOrCreate(['nama_peran' => $namaPeran])->id_peran;
        $p->id_bidang = $bidang?->id_bidang;
        $p->save();

        return $p;
    }

        public function test_halaman_menampilkan_tiga_status_dan_catatan_hanya_pada_perlu_revisi(): void
    {
        $bidang = $this->bidang('Bidang Uji T115');
        $akun = $this->akun('Anggota Bidang', $bidang);

        $this->buatProgram($bidang, $akun, 'Prog Diajukan HTML', 'Diajukan', 'CATATAN_LAMA_A');
        $this->buatProgram($bidang, $akun, 'Prog Disetujui HTML', 'Disetujui', 'CATATAN_LAMA_B');
        $this->buatProgram($bidang, $akun, 'Prog Revisi HTML', 'Perlu Revisi', 'Mohon lengkapi anggaran');

        $this->actingAs($akun)->get(route('program-kerja.bidang-saya'))
            ->assertOk()
            ->assertSee('Prog Diajukan HTML')
            ->assertSee('Prog Disetujui HTML')
            ->assertSee('Prog Revisi HTML')
            ->assertSee('status-proker-diajukan', false)
            ->assertSee('status-proker-disetujui', false)
            ->assertSee('status-proker-revisi', false)
            ->assertSee('Mohon lengkapi anggaran')
            ->assertDontSee('CATATAN_LAMA_A')
            ->assertDontSee('CATATAN_LAMA_B');
    }

    public function test_status_bidang_sama_dengan_antrean_admin_setelah_disetujui(): void
    {
        $bidang = $this->bidang('Bidang Uji T115');
        $pimpinan = $this->akun('Pimpinan Bidang', $bidang);
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($bidang, $pimpinan, 'Prog Konsisten Setuju', 'Diajukan');

        $this->actingAs($admin)->postJson(route('admin.program-kerja.setujui', $id))->assertOk();

        $bidangJson = $this->actingAs($pimpinan)->getJson(route('program-kerja.bidang-saya'))->assertOk()->json();
        $adminJson = $this->actingAs($admin)
            ->getJson(route('admin.program-kerja.index', ['bidang' => $bidang->id_bidang]))->assertOk()->json();

        $this->assertSame('Disetujui', $this->cari($bidangJson, 'Prog Konsisten Setuju')['status']);
        $this->assertSame('Disetujui', $this->cari($adminJson, 'Prog Konsisten Setuju')['status']);
    }

    public function test_status_bidang_sama_dengan_antrean_admin_setelah_dikembalikan_untuk_revisi(): void
    {
        $bidang = $this->bidang('Bidang Uji T115');
        $pimpinan = $this->akun('Pimpinan Bidang', $bidang);
        $admin = $this->akun('Admin');
        $id = $this->buatProgram($bidang, $pimpinan, 'Prog Konsisten Revisi', 'Diajukan');

        $this->actingAs($admin)
            ->postJson(route('admin.program-kerja.revisi', $id), ['catatan_revisi' => 'Mohon lengkapi anggaran'])
            ->assertOk();

        $bidangJson = $this->actingAs($pimpinan)->getJson(route('program-kerja.bidang-saya'))->assertOk()->json();
        $adminJson = $this->actingAs($admin)
            ->getJson(route('admin.program-kerja.index', ['bidang' => $bidang->id_bidang]))->assertOk()->json();

        $this->assertSame('Perlu Revisi', $this->cari($bidangJson, 'Prog Konsisten Revisi')['status']);
        $this->assertSame('Perlu Revisi', $this->cari($adminJson, 'Prog Konsisten Revisi')['status']);
        $this->assertSame('Mohon lengkapi anggaran', $this->cari($bidangJson, 'Prog Konsisten Revisi')['catatan_revisi']);
    }

    private function bidang(string $nama): Bidang
    {
        return Bidang::firstOrCreate(['nama_bidang' => $nama]);
    }

    private function buatProgram(Bidang $bidang, Pengguna $pembuat, string $nama, string $status, ?string $catatan = null): int
    {
        $id = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang->id_bidang,
            'nama_program' => $nama,
            'tujuan' => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2031-01-10',
            'tanggal_selesai' => '2031-01-12',
            'tempat' => 'Kantor',
            'anggaran' => 1000000,
            'status' => $status,
            'catatan_revisi' => $catatan,
            'dibuat_oleh' => $pembuat->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        // Tiga tahap pertama sudah tercatat, jadi satu persetujuan lagi menyelesaikan.
        if ($status === 'Diajukan') {
            foreach ([1, 2, 3] as $tahap) {
                DB::table('persetujuan_program_kerja')->insert([
                    'id_program_kerja' => $id,
                    'tahap' => $tahap,
                    'dicatat_oleh' => $pembuat->id_pengguna,
                    'disetujui_pada' => now(),
                ]);
            }
        }

        return $id;
    }

    private function cari(array $json, string $nama): ?array
    {
        return collect($json['data'])->firstWhere('nama_program', $nama);
    }

    public static function peranBidang(): array
    {
        return ['Anggota Bidang' => ['Anggota Bidang'], 'Pimpinan Bidang' => ['Pimpinan Bidang']];
    }

    #[DataProvider('peranBidang')]
    public function test_tiga_status_tampil_dan_catatan_hanya_pada_perlu_revisi(string $peran): void
    {
        $bidang = $this->bidang('Bidang Uji T113');
        $akun = $this->akun($peran, $bidang);

        $this->buatProgram($bidang, $akun, 'Prog Diajukan', 'Diajukan');
        $this->buatProgram($bidang, $akun, 'Prog Disetujui', 'Disetujui');
        $this->buatProgram($bidang, $akun, 'Prog Revisi', 'Perlu Revisi', 'Mohon lengkapi anggaran');

        $json = $this->actingAs($akun)->getJson(route('program-kerja.bidang-saya'))
            ->assertOk()->json();

        $this->assertSame('Diajukan', $this->cari($json, 'Prog Diajukan')['status']);
        $this->assertSame('Disetujui', $this->cari($json, 'Prog Disetujui')['status']);
        $this->assertSame('Perlu Revisi', $this->cari($json, 'Prog Revisi')['status']);

        $this->assertNull($this->cari($json, 'Prog Diajukan')['catatan_revisi']);
        $this->assertNull($this->cari($json, 'Prog Disetujui')['catatan_revisi']);
        $this->assertSame('Mohon lengkapi anggaran', $this->cari($json, 'Prog Revisi')['catatan_revisi']);
    }

    public function test_catatan_lama_tidak_tampil_setelah_program_diajukan_ulang_atau_disetujui(): void
    {
        $bidang = $this->bidang('Bidang Uji T113');
        $akun = $this->akun('Anggota Bidang', $bidang);

        // Catatan lama masih tersimpan di database, tetapi status sudah bukan Perlu Revisi.
        $this->buatProgram($bidang, $akun, 'Prog Diajukan Ulang', 'Diajukan', 'CATATAN_LAMA_A');
        $this->buatProgram($bidang, $akun, 'Prog Sudah Disetujui', 'Disetujui', 'CATATAN_LAMA_B');

        $r = $this->actingAs($akun)->getJson(route('program-kerja.bidang-saya'))->assertOk();
        $json = $r->json();

        $this->assertNull($this->cari($json, 'Prog Diajukan Ulang')['catatan_revisi']);
        $this->assertNull($this->cari($json, 'Prog Sudah Disetujui')['catatan_revisi']);
        $this->assertStringNotContainsString('CATATAN_LAMA', $r->getContent());
    }

    public function test_program_dan_catatan_bidang_lain_tidak_terlihat(): void
    {
        $saya = $this->bidang('Bidang Uji T113');
        $lain = $this->bidang('Bidang Lain T113');
        $akun = $this->akun('Anggota Bidang', $saya);
        $akunLain = $this->akun('Anggota Bidang', $lain);

        $this->buatProgram($saya, $akun, 'Prog Saya', 'Diajukan');
        $this->buatProgram($lain, $akunLain, 'Prog Lain', 'Perlu Revisi', 'RAHASIA_CATATAN_LAIN');

        $r = $this->actingAs($akun)->getJson(route('program-kerja.bidang-saya'))->assertOk();

        $this->assertNull($this->cari($r->json(), 'Prog Lain'));
        $this->assertStringNotContainsString('RAHASIA_CATATAN_LAIN', $r->getContent());

        // Permintaan manual ke bidang lain ditolak.
        $this->actingAs($akun)
            ->getJson(route('program-kerja.bidang-saya', ['bidang' => $lain->id_bidang]))
            ->assertForbidden();
    }

    public function test_admin_dan_tanpa_sesi_ditolak(): void
    {
        $this->actingAs($this->akun('Admin'))
            ->getJson(route('program-kerja.bidang-saya'))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson(route('program-kerja.bidang-saya'))->assertUnauthorized();
    }
}
