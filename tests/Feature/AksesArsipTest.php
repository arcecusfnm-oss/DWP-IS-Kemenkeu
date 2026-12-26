<?php

namespace Tests\Feature;

use App\Models\LaporanKegiatan;
use App\Models\Pengguna;
use App\Models\ProgramKerja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AksesArsipTest extends TestCase
{
    use RefreshDatabase;

    private int $idBidang;
    private int $idPembuat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Kearsipan T085',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $pembuat = $this->buatPenggunaDenganPeran('Anggota Bidang', 'pembuat_t085');
        $this->idPembuat = (int) $pembuat->getKey();
    }

    private function buatPenggunaDenganPeran(string $namaPeran, string $username): Pengguna
    {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $namaPeran)
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => $namaPeran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');
        }

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => "Pengguna {$username}",
            'nama_pengguna' => $username,
            'kata_sandi_hash' => bcrypt('Password123!'),
            'status' => 'aktif',
            'id_peran' => $idPeran,
            'id_bidang' => $this->idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($idPengguna);
    }

    private function insertProgramKerja(array $overrides = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang' => $this->idBidang,
            'dibuat_oleh' => $this->idPembuat,
            'nama_program' => 'Program Kerja Uji T085',
            'tujuan' => 'Tujuan program uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Rapat',
            'tempat' => 'Ruang Rapat Kemenkeu',
            'anggaran' => 500000,
            'tanggal_mulai' => '2024-01-10',
            'tanggal_selesai' => '2024-02-01',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides), 'id_program_kerja');
    }

    private function insertKegiatan(int $idProgram, array $overrides = []): int
    {
        return DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Uji T085',
            'tanggal_mulai' => '2024-01-20',
            'tanggal_selesai' => '2024-01-20',
            'deskripsi' => 'Deskripsi kegiatan uji T085',
            'dibuat_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides), 'id_kegiatan');
    }

    private function insertLaporan(int $idKegiatan, array $overrides = []): int
    {
        return DB::table('laporan_kegiatan')->insertGetId(array_merge([
            'id_bidang' => $this->idBidang,
            'id_kegiatan' => $idKegiatan,
            'judul_kegiatan' => 'Laporan Uji T085',
            'tanggal_kegiatan' => '2024-01-20',
            'penjelasan_singkat' => 'Ringkasan laporan uji',
            'status' => 'Diperiksa',
            'dibuat_oleh' => $this->idPembuat,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides), 'id_laporan_kegiatan');
    }

    public function test_tamu_tidak_dapat_mengakses_arsip_data_lama(): void
    {
        $response = $this->post('/admin/arsip-data-lama');

        $response->assertRedirect('/login');
    }

    public function test_non_admin_tidak_dapat_menjalankan_arsip_data_lama(): void
    {
        $nonAdmin = $this->buatPenggunaDenganPeran('Anggota Bidang', 'nonadmin_t085');

        $response = $this->actingAs($nonAdmin)->post('/admin/arsip-data-lama');

        $response->assertForbidden();
    }

    public function test_validasi_jenis_arsip_harus_sesuai_opsi(): void
    {
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_t085_val');

        $response = $this->actingAs($admin)->postJson('/admin/arsip-data-lama', [
            'jenis' => 'dokumen_liar',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['jenis']);
    }

    public function test_admin_dapat_mengarsipkan_data_lebih_dari_satu_tahun_dan_mengecualikan_dari_scope_aktif(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 10, 0, 0));
        Log::spy();

        try {
            $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_t085_arsip');

            $idProkerLama = $this->insertProgramKerja([
                'nama_program' => 'Proker Lama > 1 Tahun',
                'tanggal_mulai' => '2024-06-01',
                'tanggal_selesai' => '2024-07-01',
            ]);

            $idProkerBaru = $this->insertProgramKerja([
                'nama_program' => 'Proker Baru < 1 Tahun',
                'tanggal_mulai' => '2026-01-10',
                'tanggal_selesai' => '2026-05-01',
            ]);

            $idKegiatanLama = $this->insertKegiatan($idProkerLama, [
                'nama_kegiatan' => 'Kegiatan Lama',
                'tanggal_mulai' => '2024-06-15',
                'tanggal_selesai' => '2024-06-15',
            ]);

            $idKegiatanBaru = $this->insertKegiatan($idProkerBaru, [
                'nama_kegiatan' => 'Kegiatan Baru',
                'tanggal_mulai' => '2026-03-10',
                'tanggal_selesai' => '2026-03-10',
            ]);

            $idLaporanLama = $this->insertLaporan($idKegiatanLama, [
                'judul_kegiatan' => 'Laporan Lama > 1 Tahun',
                'tanggal_kegiatan' => '2024-06-15',
            ]);

            $idLaporanBaru = $this->insertLaporan($idKegiatanBaru, [
                'judul_kegiatan' => 'Laporan Baru < 1 Tahun',
                'tanggal_kegiatan' => '2026-03-10',
            ]);

            $response = $this->actingAs($admin)->postJson('/admin/arsip-data-lama', [
                'jenis' => 'semua',
            ]);

            $response->assertOk()
                ->assertJson([
                    'batas_tanggal' => '2025-12-23',
                    'jumlah_program_kerja_diarsipkan' => 1,
                    'jumlah_laporan_diarsipkan' => 1,
                ]);

            $this->assertNotNull(DB::table('program_kerja')->where('id_program_kerja', $idProkerLama)->value('diarsipkan_pada'));
            $this->assertNull(DB::table('program_kerja')->where('id_program_kerja', $idProkerBaru)->value('diarsipkan_pada'));

            $this->assertNotNull(DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $idLaporanLama)->value('diarsipkan_pada'));
            $this->assertNull(DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $idLaporanBaru)->value('diarsipkan_pada'));

            $idsProkerAktif = ProgramKerja::aktif()->pluck('id_program_kerja')->all();
            $this->assertContains($idProkerBaru, $idsProkerAktif);
            $this->assertNotContains($idProkerLama, $idsProkerAktif);

            $idsLaporanAktif = LaporanKegiatan::aktif()->pluck('id_laporan_kegiatan')->all();
            $this->assertContains($idLaporanBaru, $idsLaporanAktif);
            $this->assertNotContains($idLaporanLama, $idsLaporanAktif);

            Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
                return $message === 'arsip.data_lama_dijalankan'
                    && ($context['jenis'] ?? null) === 'semua'
                    && ($context['batas_tanggal'] ?? null) === '2025-12-23'
                    && ($context['jumlah_program_kerja_diarsipkan'] ?? null) === 1
                    && ($context['jumlah_laporan_diarsipkan'] ?? null) === 1;
            });
        } finally {
            Carbon::setTestNow();
        }
    }

        public function test_arsip_tanpa_data_menampilkan_pesan_dan_tetap_tercatat(): void
    {
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_arsip_kosong');
        \Illuminate\Support\Carbon::setTestNow('2000-01-01 10:00:00');

        try {
            $this->actingAs($admin)->postJson('/admin/arsip-data-lama')
                ->assertOk()
                ->assertJson(['pesan' => 'Tidak ada data untuk diarsipkan']);

            $this->assertDatabaseHas('log_arsip', [
                'dijalankan_oleh' => $admin->id_pengguna,
                'jumlah_program_kerja' => 0,
                'jumlah_laporan_kegiatan' => 0,
            ]);
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_admin_dapat_membuka_arsip_dalam_mode_baca(): void
    {
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_buka_arsip');
        $idProgram = $this->insertProgramKerja([
            'nama_program' => 'Proker Terarsip T085',
            'diarsipkan_pada' => now(),
        ]);
        $this->insertLaporan($this->insertKegiatan($idProgram), [
            'judul_kegiatan' => 'Laporan Terarsip T085',
            'diarsipkan_pada' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.arsip-data.index'))
            ->assertOk()
            ->assertSee('Mode baca')
            ->assertSee('Proker Terarsip T085')
            ->assertSee('Laporan Terarsip T085');
    }

    public function test_arsip_kosong_menampilkan_pesan(): void
    {
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_lihat_kosong');

        $this->actingAs($admin)->get(route('admin.arsip-data.index'))
            ->assertOk()
            ->assertSee('Belum ada data yang diarsipkan.');
    }

    public function test_peran_selain_admin_tidak_dapat_membuka_daftar_maupun_detail(): void
    {
        $idProgram = $this->insertProgramKerja(['diarsipkan_pada' => now()]);
        $idLaporan = $this->insertLaporan($this->insertKegiatan($idProgram), ['diarsipkan_pada' => now()]);
        $alamat = [
            route('admin.arsip-data.index'),
            route('admin.arsip-data.detail', ['jenis' => 'program-kerja', 'id' => $idProgram]),
            route('admin.arsip-data.detail', ['jenis' => 'laporan-kegiatan', 'id' => $idLaporan]),
        ];
        $peran = ['Sekretariat', 'Bendahara', 'Penasihat', 'Pimpinan Bidang', 'Anggota Bidang'];

        foreach ($peran as $i => $namaPeran) {
            $this->actingAs($this->buatPenggunaDenganPeran($namaPeran, "tolak_arsip_{$i}"));

            foreach ($alamat as $url) {
                $this->get($url)->assertForbidden()->assertSee('Akses ditolak');
            }
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk_saat_membuka_arsip(): void
    {
        $idProgram = $this->insertProgramKerja(['diarsipkan_pada' => now()]);

        $this->get(route('admin.arsip-data.index'))->assertRedirect(route('login'));
        $this->get(route('admin.arsip-data.detail', ['jenis' => 'program-kerja', 'id' => $idProgram]))
            ->assertRedirect(route('login'));
    }

    public function test_id_yang_tidak_ada_atau_belum_diarsipkan_tidak_ditemukan(): void
    {
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_id_arsip');
        $idAktif = $this->insertProgramKerja();
        $this->actingAs($admin);

        foreach ([$idAktif, 999999] as $id) {
            $this->get(route('admin.arsip-data.detail', ['jenis' => 'program-kerja', 'id' => $id]))
                ->assertNotFound();
        }
    }
}
