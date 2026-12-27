<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-058 (B-076, US-060): feature test rekap laporan kegiatan per semester.
 * Memakai tahun 2037 agar tidak bercampur dengan data lain di basis data uji.
 */
class RekapLaporanSemesterTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujirekap_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    /** Satu kegiatan beserta laporannya; mengembalikan id laporan. */
    private function buatLaporan(string $tanggal, string $status = 'Terkirim'): int
    {
        $bidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Rekap ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $pembuat = $this->buatPengguna('Anggota Bidang', $bidang)->id_pengguna;

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Rekap',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => '2036-01-01',
            'tanggal_selesai' => '2038-12-31',
            'tempat' => 'Aula Pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan ' . Str::random(8),
            'tanggal_mulai' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'deskripsi' => 'Deskripsi pengujian',
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        return DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $kegiatan,
            'id_bidang' => $bidang,
            'judul_kegiatan' => 'Laporan Pengujian',
            'tanggal_kegiatan' => $tanggal,
            'penjelasan_singkat' => 'Penjelasan pengujian',
            'status' => $status,
            'dibuat_oleh' => $pembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');
    }

    /** ID laporan yang masuk rekap menurut endpoint. */
    private function rekap(int $tahun, int $semester): array
    {
        $data = $this->getJson(route('api.laporan-kegiatan.rekap-semester', compact('tahun', 'semester')))
            ->assertOk()
            ->json('data');

        return array_column($data, 'id_laporan_kegiatan');
    }

    private function halaman(array $query)
    {
        return $this->get(route('laporan-kegiatan.rekap-semester', $query));
    }

    public function test_tanggal_batas_masuk_semester_yang_benar(): void
    {
        $januari = $this->buatLaporan('2037-01-01');
        $juni = $this->buatLaporan('2037-06-30');
        $juli = $this->buatLaporan('2037-07-01');
        $desember = $this->buatLaporan('2037-12-31');
        $this->buatLaporan('2036-12-31');
        $this->buatLaporan('2038-01-01');
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertSame([$januari, $juni], $this->rekap(2037, 1));
        $this->assertSame([$juli, $desember], $this->rekap(2037, 2));
    }

    public function test_draf_dan_dikembalikan_tidak_ikut_direkap(): void
    {
        $terkirim = $this->buatLaporan('2037-02-01', 'Terkirim');
        $diperiksa = $this->buatLaporan('2037-02-02', 'Diperiksa');
        $this->buatLaporan('2037-02-03', 'Draf');
        $this->buatLaporan('2037-02-04', 'Dikembalikan');
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertSame([$terkirim, $diperiksa], $this->rekap(2037, 1));

        $laporan = $this->halaman(['tahun' => 2037, 'semester' => 1])
            ->assertOk()
            ->viewData('laporan');

        $this->assertCount(2, $laporan);
    }

    public function test_semester_tanpa_laporan_menampilkan_data_tidak_ditemukan(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertSame([], $this->rekap(2099, 1));

        $this->halaman(['tahun' => 2099, 'semester' => 1])
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertSee('Tidak ada laporan pada semester ini.');
    }

    public function test_parameter_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $tidakSah = [
            [['tahun' => 2037, 'semester' => 0], 'semester'],
            [['tahun' => 2037, 'semester' => 3], 'semester'],
            [['tahun' => 2037, 'semester' => 'satu'], 'semester'],
            [['tahun' => 1999, 'semester' => 1], 'tahun'],
            [['tahun' => 2101, 'semester' => 1], 'tahun'],
            [['tahun' => 'abc', 'semester' => 1], 'tahun'],
        ];

        foreach ($tidakSah as [$query, $kolom]) {
            $this->getJson(route('api.laporan-kegiatan.rekap-semester', $query))
                ->assertStatus(422)
                ->assertJsonValidationErrors($kolom);

            $this->halaman($query)->assertSessionHasErrors($kolom);
        }
    }

    public function test_admin_dan_penasihat_dapat_membuka_halaman(): void
    {
        foreach (['Admin', 'Penasihat'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->halaman(['tahun' => 2037, 'semester' => 1])
                ->assertOk();
        }
    }

    public function test_peran_lain_mendapat_403(): void
    {
        $query = ['tahun' => 2037, 'semester' => 1];

        foreach (['Sekretariat', 'Bendahara', 'Pimpinan Bidang', 'Anggota Bidang'] as $peran) {
            $this->actingAs($this->buatPengguna($peran));

            $this->halaman($query)->assertForbidden();
            $this->getJson(route('api.laporan-kegiatan.rekap-semester', $query))->assertForbidden();
        }
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_masuk(): void
    {
        $this->halaman(['tahun' => 2037, 'semester' => 1])->assertRedirect(route('login'));
    }

    /** Buka unduhan PDF dan kembalikan HTML yang dikirim ke dompdf. */
    private function htmlPdf(array $query): string
    {
        $html = '';
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->andReturnSelf();
        $pdf->shouldReceive('download')->andReturn(response('pdf'));
        \Barryvdh\DomPDF\Facade\Pdf::shouldReceive('loadHTML')->once()
            ->andReturnUsing(function (string $isi) use (&$html, $pdf) {
                $html = $isi;

                return $pdf;
            });

        $this->get(route('laporan-kegiatan.rekap-semester.pdf', $query))->assertOk();

        return $html;
    }

    public function test_pdf_memakai_kolom_dan_kelompok_yang_sama_dengan_layar(): void
    {
        $id = $this->buatLaporan('2037-02-01');
        $nama = DB::table('laporan_kegiatan as lk')
            ->join('kegiatan as k', 'k.id_kegiatan', '=', 'lk.id_kegiatan')
            ->where('lk.id_laporan_kegiatan', $id)->value('k.nama_kegiatan');
        $this->actingAs($this->buatPengguna('Admin'));

        $html = $this->htmlPdf(['tahun' => 2037, 'semester' => 1]);

        preg_match_all('/<th[^>]*>([^<]+)<\/th>/', $html, $kolom);
        $this->assertSame(['No', 'Nama Kegiatan', 'Program Kerja', 'Tanggal', 'Status'], $kolom[1]);
        $this->assertStringContainsString($nama, $html);
        $this->assertStringContainsString('Program Rekap', $html);
        $this->assertStringContainsString('Subtotal Bidang Rekap', $html);
    }

    public function test_pdf_kosong_menampilkan_data_tidak_ditemukan(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->assertStringContainsString('Data tidak ditemukan', $this->htmlPdf(['tahun' => 2099, 'semester' => 1]));
    }
}