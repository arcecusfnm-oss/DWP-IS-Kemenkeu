<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\PesanHasilSimpan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class IsiLaporanKegiatanTest extends TestCase
{
    use RefreshDatabase;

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
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function buatPengguna(string $peran, int $idBidang, string $username): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap'            => 'Nama ' . $username,
            'nama_pengguna'           => $username,
            'kata_sandi_hash'         => 'Password123!',
            'status'                  => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'                => $this->buatPeran($peran),
            'id_bidang'               => $idBidang,
        ]);
    }

    private function buatProgram(int $idBidang, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('program_kerja')->insertGetId(array_merge([
            'id_bidang'        => $idBidang,
            'nama_program'     => 'Program Pengujian',
            'tujuan'            => 'Tujuan program test',
            'sasaran_peserta'  => 'Anggota DWP',
            'metode'            => 'Pelaksanaan langsung',
            'tanggal_mulai'    => '2026-01-01',
            'tanggal_selesai'  => '2026-12-31',
            'tempat'             => 'Tempat pengujian',
            'anggaran'           => 1000000,
            'keterangan'         => null,
            'status'             => 'Disetujui',
            'dibuat_oleh'       => $dibuatOleh,
            'created_at'         => now(),
            'updated_at'         => now(),
        ], $ubah), 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'     => 'Kegiatan Pengujian',
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'          => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'        => now(),
            'updated_at'        => now(),
        ], $ubah), 'id_kegiatan');
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'id_kegiatan'        => null,
            'judul_kegiatan'     => 'Laporan Kegiatan Pengujian',
            'tanggal_kegiatan'   => now()->toDateString(),
            'penjelasan_singkat' => 'Kegiatan berjalan lancar dan mencapai tujuan.',
        ], $ubah);
    }

    private function simpan(Pengguna $pengguna, array $data)
    {
        return $this->actingAs($pengguna)
            ->postJson(route('api.laporan-kegiatan.store'), $data);
    }

        public function test_formulir_mengikuti_templat_yang_sama_untuk_semua_bidang(): void
    {
        DB::table('template_laporan')->insert([
            'label_judul_kegiatan'     => 'Nama Kegiatan Uji',
            'label_tanggal_kegiatan'   => 'Waktu Pelaksanaan Uji',
            'label_penjelasan_singkat' => 'Ringkasan Uji',
            'label_dokumentasi'        => 'Foto Uji',
            'created_at'               => now(),
            'updated_at'               => now(),
        ]);

        foreach (['Bidang Templat A', 'Bidang Templat B'] as $i => $nama) {
            $bidang  = $this->buatBidang($nama);
            $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'templat_' . $i);

            $json = $this->actingAs($anggota)
                ->getJson(route('api.laporan-kegiatan.formulir'))
                ->assertOk()
                ->json();

            $kolom = collect($json['kolom'])->keyBy('kunci');
            $this->assertSame('Nama Kegiatan Uji', $kolom['judul_kegiatan']['label']);
            $this->assertSame('Waktu Pelaksanaan Uji', $kolom['tanggal_kegiatan']['label']);
            $this->assertSame('Ringkasan Uji', $kolom['penjelasan_singkat']['label']);
            $this->assertSame('Foto Uji', $kolom['dokumentasi']['label']);
            $this->assertFalse($kolom['dokumentasi']['tersedia']);
        }
    }

    public function test_daftar_laporan_menampilkan_draf_dan_hanya_milik_bidang_sendiri(): void
    {
        $bidangA = $this->buatBidang('Bidang Daftar A');
        $bidangB = $this->buatBidang('Bidang Daftar B');
        $anggotaA = $this->buatPengguna('Anggota Bidang', $bidangA, 'daftar_a');
        $anggotaB = $this->buatPengguna('Anggota Bidang', $bidangB, 'daftar_b');
        $kegA = $this->buatKegiatan($this->buatProgram($bidangA, $anggotaA->id_pengguna), $anggotaA->id_pengguna);
        $kegB = $this->buatKegiatan($this->buatProgram($bidangB, $anggotaB->id_pengguna), $anggotaB->id_pengguna);

        $this->simpan($anggotaA, $this->dataValid(['id_kegiatan' => $kegA, 'judul_kegiatan' => 'Laporan Milik Bidang A']))->assertCreated();
        $this->simpan($anggotaB, $this->dataValid(['id_kegiatan' => $kegB, 'judul_kegiatan' => 'Laporan Milik Bidang B']))->assertCreated();

        $json = $this->actingAs($anggotaA)->getJson(route('api.laporan-kegiatan.index'))->assertOk()->json();

        $this->assertCount(1, $json['data']);
        $this->assertSame('Laporan Milik Bidang A', $json['data'][0]['judul_kegiatan']);
        $this->assertSame('Draf', $json['data'][0]['status']);
    }

    public function test_detail_laporan_menampilkan_data_dan_riwayat_catatan_bidang_sendiri(): void
    {
        $bidang = $this->buatBidang('Bidang Detail Laporan');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'detail_laporan');
        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $idLaporan = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
            'judul_kegiatan' => 'Laporan untuk Detail',
        ]))->assertCreated()->json('id_laporan_kegiatan');

        DB::table('catatan_laporan')->insert([
            'id_laporan_kegiatan' => $idLaporan,
            'isi' => 'Catatan hasil pemeriksaan.',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($anggota)
            ->getJson(route('api.laporan-kegiatan.show', $idLaporan))
            ->assertOk()
            ->assertJsonPath('laporan.id_laporan_kegiatan', $idLaporan)
            ->assertJsonPath('laporan.judul_kegiatan', 'Laporan untuk Detail')
            ->assertJsonPath('laporan.nama_kegiatan', 'Kegiatan Pengujian')
            ->assertJsonPath('catatan.0.isi', 'Catatan hasil pemeriksaan.')
            ->assertJsonPath('catatan.0.nama_pembuat', 'Nama detail_laporan')
            ->assertJsonStructure(['catatan' => [['dibaca_pada']]]);

        $this->assertNotNull(
            DB::table('catatan_laporan')
                ->where('id_laporan_kegiatan', $idLaporan)
                ->value('dibaca_pada')
        );
    }

    public function test_daftar_laporan_menandai_catatan_yang_belum_dibaca(): void
    {
        $bidang = $this->buatBidang('Bidang Catatan Baru');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'catatan_baru');
        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $idLaporan = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        DB::table('catatan_laporan')->insert([
            'id_laporan_kegiatan' => $idLaporan,
            'isi' => 'Catatan yang belum dibaca.',
            'dibuat_oleh' => $anggota->id_pengguna,
            'dibaca_pada' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($anggota)
            ->getJson(route('api.laporan-kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.ada_catatan_baru', 1);
    }

    public function test_detail_laporan_bidang_lain_tidak_dapat_diakses(): void
    {
        $bidangA = $this->buatBidang('Bidang Detail A');
        $bidangB = $this->buatBidang('Bidang Detail B');
        $anggotaA = $this->buatPengguna('Anggota Bidang', $bidangA, 'detail_a');
        $anggotaB = $this->buatPengguna('Anggota Bidang', $bidangB, 'detail_b');
        $kegiatanB = $this->buatKegiatan(
            $this->buatProgram($bidangB, $anggotaB->id_pengguna),
            $anggotaB->id_pengguna
        );

        $idLaporan = $this->simpan($anggotaB, $this->dataValid([
            'id_kegiatan' => $kegiatanB,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        $this->actingAs($anggotaA)
            ->getJson(route('api.laporan-kegiatan.show', $idLaporan))
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');
    }

    public function test_detail_laporan_tidak_ditemukan_mengembalikan_404(): void
    {
        $bidang = $this->buatBidang('Bidang Detail Tidak Ada');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'detail_tidak_ada');

        $this->actingAs($anggota)
            ->getJson(route('api.laporan-kegiatan.show', 999999))
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');
    }


    public function test_detail_laporan_tanpa_autentikasi_ditolak(): void
    {
        $this->getJson(route('api.laporan-kegiatan.show', 999999))
            ->assertUnauthorized();
    }

    public function test_detail_laporan_akun_tanpa_bidang_ditolak(): void
    {
        $pengguna = Pengguna::create([
            'nama_lengkap'           => 'Pengguna Tanpa Bidang',
            'nama_pengguna'          => 'tanpa_bidang_detail',
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran('Anggota Bidang'),
            'id_bidang'              => null,
        ]);

        $this->actingAs($pengguna)
            ->getJson(route('api.laporan-kegiatan.show', 999999))
            ->assertForbidden()
            ->assertJsonPath(
                'pesan',
                'Akun Anda belum terhubung dengan bidang.'
            );
    }

    public function test_penjelasan_melebihi_batas_ditolak_dan_batas_tepat_diterima(): void
    {
        $bidang  = $this->buatBidang('Bidang Batas Penjelasan');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'batas_penjelasan');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);

        $this->simpan($anggota, $this->dataValid([
            'id_kegiatan'        => $kegiatan,
            'penjelasan_singkat' => str_repeat('A', 2001),
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.penjelasan_singkat.0', 'Penjelasan singkat maksimal 2000 karakter');

        $this->assertDatabaseCount('laporan_kegiatan', 0);

        $this->simpan($anggota, $this->dataValid([
            'id_kegiatan'        => $kegiatan,
            'penjelasan_singkat' => str_repeat('A', 2000),
        ]))->assertCreated();

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    public function test_tanggal_tidak_sah_dan_kegiatan_kosong_ditolak(): void
    {
        $bidang  = $this->buatBidang('Bidang Tanggal Tidak Sah');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'tanggal_tidak_sah');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);

        foreach (['2026-02-31', 'bukan-tanggal', '31-12-2026'] as $nilai) {
            $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan, 'tanggal_kegiatan' => $nilai]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['tanggal_kegiatan']);
        }

        $this->simpan($anggota, $this->dataValid(['id_kegiatan' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.id_kegiatan.0', 'Pilih kegiatan terlebih dahulu');

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    public static function peranDitolak(): array
    {
        return [
            'penasihat' => ['Penasihat'],
            'bendahara' => ['Bendahara'],
            'admin'     => ['Admin'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('peranDitolak')]
    public function test_peran_selain_pimpinan_dan_anggota_bidang_ditolak(string $peran): void
    {
        $bidang  = $this->buatBidang('Bidang Peran Ditolak');
        $pemilik = $this->buatPengguna('Anggota Bidang', $bidang, 'pemilik_peran');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $pemilik->id_pengguna), $pemilik->id_pengguna);
        $akun = $this->buatPengguna($peran, $bidang, 'akun_' . strtolower($peran));

        $this->simpan($akun, $this->dataValid(['id_kegiatan' => $kegiatan]))->assertForbidden();
        $this->actingAs($akun)->getJson(route('api.laporan-kegiatan.formulir'))->assertForbidden();
        $this->actingAs($akun)->getJson(route('api.laporan-kegiatan.index'))->assertForbidden();

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    public function test_pengisian_tercatat_di_log_tanpa_isi_laporan(): void
    {
        $bidang  = $this->buatBidang('Bidang Log Laporan');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'log_laporan');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);
        Log::spy();

        $id = $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertCreated()
            ->json('id_laporan_kegiatan');

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($anggota, $bidang, $id) {
                return $pesan === 'Laporan kegiatan diisi'
                    && $konteks['pengisi_id'] === $anggota->id_pengguna
                    && (int) $konteks['id_laporan_kegiatan'] === $id
                    && (int) $konteks['id_bidang'] === $bidang
                    && isset($konteks['dicatat_pada'])
                    && ! array_key_exists('penjelasan_singkat', $konteks)
                    && ! array_key_exists('judul_kegiatan', $konteks);
            })
            ->once();
    }

    // ===== CSRF (AC 9) =====

    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_simpan_tanpa_token_csrf_ditolak(): void
    {
        $bidang  = $this->buatBidang('Bidang CSRF Laporan');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'csrf_laporan');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-kegiatan.store'), $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertStatus(419);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    public function test_simpan_dengan_token_csrf_salah_ditolak(): void
    {
        $bidang  = $this->buatBidang('Bidang CSRF Salah');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'csrf_salah');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($anggota)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->postJson(route('api.laporan-kegiatan.store'), $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertStatus(419);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    public function test_simpan_dengan_token_csrf_benar_diterima(): void
    {
        $bidang  = $this->buatBidang('Bidang CSRF Benar');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'csrf_benar');
        $kegiatan = $this->buatKegiatan($this->buatProgram($bidang, $anggota->id_pengguna), $anggota->id_pengguna);
        $this->aktifkanCsrf();

        $this->actingAs($anggota)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->postJson(route('api.laporan-kegiatan.store'), $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertCreated();

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    // 1. Anggota Bidang berhasil menyimpan laporan
    public function test_anggota_bidang_berhasil_menyimpan_laporan_sebagai_draf(): void
    {
        $bidang  = $this->buatBidang('Bidang Test 158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'anggota_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $res = $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]));

        $res->assertCreated()
            ->assertJsonPath('status', 'Draf')
            ->assertJsonPath('pesan', PesanHasilSimpan::SUKSES);

        $idLaporan = $res->json('id_laporan_kegiatan');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'id_kegiatan'         => $kegiatan,
            'id_bidang'           => $bidang,
            'judul_kegiatan'      => 'Laporan Kegiatan Pengujian',
            'tanggal_kegiatan'    => now()->toDateString(),
            'penjelasan_singkat'  => 'Kegiatan berjalan lancar dan mencapai tujuan.',
            'status'               => 'Draf',
            'dibuat_oleh'         => $anggota->id_pengguna,
        ]);
    }

    // 2. Pimpinan Bidang juga boleh menyimpan laporan
    public function test_pimpinan_bidang_berhasil_menyimpan_laporan(): void
    {
        $bidang   = $this->buatBidang('Bidang Pimpinan T158');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $bidang, 'pimpinan_t158');
        $program  = $this->buatProgram($bidang, $pimpinan->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $pimpinan->id_pengguna);

        $this->simpan($pimpinan, $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertCreated()
            ->assertJsonPath('status', 'Draf');

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    // 3. Field laporan boleh kosong saat disimpan sebagai Draf
    public function test_field_laporan_boleh_kosong_saat_disimpan_sebagai_draf(): void
    {
        $bidang  = $this->buatBidang('Bidang Draf Kosong T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'draf_kosong_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $res = $this->simpan($anggota, [
            'id_kegiatan' => $kegiatan,
        ])->assertCreated()
            ->assertJsonPath('status', 'Draf');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $res->json('id_laporan_kegiatan'),
            'id_kegiatan'         => $kegiatan,
            'judul_kegiatan'      => null,
            'tanggal_kegiatan'    => null,
            'penjelasan_singkat'  => null,
            'status'              => 'Draf',
        ]);

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    // 3a. Draf yang belum lengkap tidak dapat dikirim
    public function test_draf_belum_lengkap_ditolak_saat_dikirim(): void
    {
        $bidang  = $this->buatBidang('Bidang Kirim Kosong T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'kirim_kosong_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $res = $this->simpan($anggota, [
            'id_kegiatan' => $kegiatan,
        ])->assertCreated();

        $idLaporan = $res->json('id_laporan_kegiatan');

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-kegiatan.kirim', $idLaporan))
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Lengkapi dulu: Judul kegiatan, Tanggal kegiatan, Penjelasan singkat.');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'status'              => 'Draf',
        ]);
    }

    // 3b. Draf lengkap dapat dikirim
    public function test_draf_lengkap_berhasil_dikirim(): void
    {
        $bidang  = $this->buatBidang('Bidang Kirim Lengkap T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'kirim_lengkap_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $res = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated();

        $idLaporan = $res->json('id_laporan_kegiatan');

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-kegiatan.kirim', $idLaporan))
            ->assertOk()
            ->assertJsonPath('status', 'Terkirim');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'status'              => 'Terkirim',
        ]);
    }

    // 3c. Laporan yang sudah diperiksa tidak dapat dikirim ulang
    public function test_laporan_status_diperiksa_ditolak_saat_dikirim(): void
    {
        $bidang = $this->buatBidang('Bidang Kirim Terkunci T033');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'kirim_terkunci_t033');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $res = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated();

        $idLaporan = $res->json('id_laporan_kegiatan');

        DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $idLaporan)
            ->update(['status' => 'Diperiksa']);

        $this->actingAs($anggota)
            ->postJson(route('api.laporan-kegiatan.kirim', $idLaporan))
            ->assertUnprocessable()
            ->assertJsonPath('pesan', 'Hanya laporan berstatus Draf yang dapat dikirim.');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'status' => 'Diperiksa',
        ]);
    }

    // 3d. Pengguna dari bidang lain tidak dapat mengirim laporan
    public function test_pengguna_bidang_lain_ditolak_saat_mengirim_laporan(): void
    {
        $bidangPemilik = $this->buatBidang('Bidang Pemilik Kirim T033');
        $bidangLain = $this->buatBidang('Bidang Lain Kirim T033');

        $pemilik = $this->buatPengguna('Anggota Bidang', $bidangPemilik, 'pemilik_kirim_t033');
        $penggunaLain = $this->buatPengguna('Anggota Bidang', $bidangLain, 'lain_kirim_t033');

        $program = $this->buatProgram($bidangPemilik, $pemilik->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $pemilik->id_pengguna);

        $res = $this->simpan($pemilik, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated();

        $idLaporan = $res->json('id_laporan_kegiatan');

        $this->actingAs($penggunaLain)
            ->postJson(route('api.laporan-kegiatan.kirim', $idLaporan))
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Laporan tidak ditemukan.');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'status' => 'Draf',
        ]);
    }

    // 4. Tanggal masa depan ditolak
    public function test_tanggal_laporan_di_masa_depan_ditolak(): void
    {
        $bidang  = $this->buatBidang('Bidang Tanggal T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'tanggal_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $this->simpan($anggota, $this->dataValid([
            'id_kegiatan'      => $kegiatan,
            'tanggal_kegiatan' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_kegiatan']);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 5. Kegiatan dari bidang lain ditolak
    public function test_kegiatan_bidang_lain_ditolak(): void
    {
        $bidangA = $this->buatBidang('Bidang A T158');
        $bidangB = $this->buatBidang('Bidang B T158');

        $anggota = $this->buatPengguna('Anggota Bidang', $bidangA, 'anggota_bidang_a_t158');
        $pemilikB = $this->buatPengguna('Anggota Bidang', $bidangB, 'anggota_bidang_b_t158');

        $programB = $this->buatProgram($bidangB, $pemilikB->id_pengguna);
        $kegiatanB = $this->buatKegiatan($programB, $pemilikB->id_pengguna);

        $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatanB]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan']);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 6. Kegiatan yang telah dihapus ditolak
    public function test_kegiatan_yang_sudah_dihapus_ditolak(): void
    {
        $bidang  = $this->buatBidang('Bidang Hapus T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'hapus_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna, [
            'dihapus_pada' => now(),
        ]);

        $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan']);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 7. Payload tidak dapat memanipulasi bidang atau pembuat laporan
    public function test_payload_tidak_dapat_memanipulasi_bidang_dan_pembuat_laporan(): void
    {
        $bidang  = $this->buatBidang('Bidang Aman T158');
        $bidangLain = $this->buatBidang('Bidang Manipulasi T158');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'aman_t158');
        $program = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
            'id_bidang'   => $bidangLain,
            'dibuat_oleh'  => 999999,
        ]))->assertCreated();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_kegiatan' => $kegiatan,
            'id_bidang'   => $bidang,
            'dibuat_oleh'  => $anggota->id_pengguna,
            'status'       => 'Draf',
        ]);

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    // 8. Pengguna tanpa autentikasi ditolak
    public function test_pengguna_tanpa_autentikasi_ditolak(): void
    {
        $this->postJson(route('api.laporan-kegiatan.store'), $this->dataValid())
            ->assertUnauthorized();

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 9. AC 10: kegiatan dari program yang belum Disetujui ditolak
    public function test_kegiatan_dari_program_belum_disetujui_ditolak(): void
    {
        foreach (['Diajukan', 'Perlu Revisi'] as $i => $status) {
            $bidang   = $this->buatBidang('Bidang AC10 ' . $i);
            $anggota  = $this->buatPengguna('Anggota Bidang', $bidang, 'ac10_' . $i);
            $program  = $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => $status]);
            $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

            $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['id_kegiatan']);
        }

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 10. AC 10: pesan galat menyebut syarat Disetujui, tanpa data tersimpan
    public function test_pesan_galat_program_belum_disetujui_jelas(): void
    {
        $bidang   = $this->buatBidang('Bidang AC10 Pesan');
        $anggota  = $this->buatPengguna('Anggota Bidang', $bidang, 'ac10_pesan');
        $program  = $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Diajukan']);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.id_kegiatan.0', 'Laporan hanya dapat diisi untuk kegiatan pada program kerja yang sudah Disetujui');

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // 11. Kontrol: program Disetujui tetap bisa dilaporkan
    public function test_kegiatan_dari_program_disetujui_tetap_tersimpan(): void
    {
        $bidang   = $this->buatBidang('Bidang AC10 Setuju');
        $anggota  = $this->buatPengguna('Anggota Bidang', $bidang, 'ac10_setuju');
        $program  = $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Disetujui']);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        $this->simpan($anggota, $this->dataValid(['id_kegiatan' => $kegiatan]))
            ->assertCreated();

        $this->assertDatabaseCount('laporan_kegiatan', 1);
    }

    private function siapkanTemplat(): void
    {
        if (DB::table('template_laporan')->exists()) {
            return;
        }

        $data = [
            'label_judul_kegiatan'     => 'Judul Kegiatan',
            'label_tanggal_kegiatan'   => 'Tanggal Kegiatan',
            'label_penjelasan_singkat' => 'Penjelasan Singkat',
            'label_dokumentasi'        => 'Dokumentasi',
        ];

        foreach (['created_at', 'updated_at'] as $kolom) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('template_laporan', $kolom)) {
                $data[$kolom] = now();
            }
        }

        DB::table('template_laporan')->insert($data);
    }

    private function idKegiatanPadaFormulir(Pengguna $pengguna): array
    {
        $res = $this->actingAs($pengguna)
            ->getJson(route('api.laporan-kegiatan.formulir'));

        $res->assertOk();

        return collect($res->json('kegiatan'))
            ->pluck('id_kegiatan')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    // 12. AC 10: pilihan kegiatan hanya dari program Disetujui
    public function test_formulir_hanya_memuat_kegiatan_program_disetujui(): void
    {
        $this->siapkanTemplat();

        $bidang  = $this->buatBidang('Bidang Formulir AC10');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'formulir_ac10');

        $setuju   = (int) $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Disetujui']),
            $anggota->id_pengguna
        );
        $diajukan = (int) $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Diajukan']),
            $anggota->id_pengguna
        );
        $revisi   = (int) $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Perlu Revisi']),
            $anggota->id_pengguna
        );

        $ids = $this->idKegiatanPadaFormulir($anggota);

        $this->assertContains($setuju, $ids);
        $this->assertNotContains($diajukan, $ids);
        $this->assertNotContains($revisi, $ids);
    }

    // 13. AC 10: bidang tanpa program Disetujui mendapat pilihan kosong
    public function test_formulir_kosong_bila_tidak_ada_program_disetujui(): void
    {
        $this->siapkanTemplat();

        $bidang  = $this->buatBidang('Bidang Formulir Kosong AC10');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'formulir_kosong_ac10');

        $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna, ['status' => 'Diajukan']),
            $anggota->id_pengguna
        );

        $this->assertSame([], $this->idKegiatanPadaFormulir($anggota));
    }

    public function test_anggota_bidang_dapat_mengubah_laporan_draf(): void
    {
        $bidang = $this->buatBidang('Bidang Update');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'update_draf');
        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $id = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        $this->actingAs($anggota)
            ->putJson(route('api.laporan-kegiatan.update', $id), $this->dataValid([
                'id_kegiatan' => $kegiatan,
                'judul_kegiatan' => 'Judul Setelah Diubah',
            ]))
            ->assertOk();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $id,
            'judul_kegiatan' => 'Judul Setelah Diubah',
            'status' => 'Draf',
        ]);
    }

    public function test_pimpinan_bidang_tidak_dapat_mengubah_laporan_draf(): void
    {
        $bidang = $this->buatBidang('Bidang Update Pimpinan');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'update_pimpinan_anggota');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $bidang, 'update_pimpinan');

        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $id = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        $this->actingAs($pimpinan)
            ->putJson(route('api.laporan-kegiatan.update', $id), $this->dataValid([
                'id_kegiatan' => $kegiatan,
                'judul_kegiatan' => 'Judul Diubah Pimpinan',
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $id,
            'status' => 'Draf',
        ]);
    }

    public function test_laporan_terkirim_tidak_dapat_diubah(): void
    {
        $bidang = $this->buatBidang('Bidang Update Terkirim');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'update_terkirim');
        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $id = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $id)
            ->update(['status' => 'Terkirim']);

        $this->actingAs($anggota)
            ->putJson(route('api.laporan-kegiatan.update', $id), $this->dataValid([
                'id_kegiatan' => $kegiatan,
            ]))
            ->assertStatus(422);
    }

    public function test_anggota_bidang_tidak_dapat_mengubah_laporan_bidang_lain(): void
    {
        $bidangA = $this->buatBidang('Bidang Update A');
        $bidangB = $this->buatBidang('Bidang Update B');
        $anggotaA = $this->buatPengguna('Anggota Bidang', $bidangA, 'update_a');
        $anggotaB = $this->buatPengguna('Anggota Bidang', $bidangB, 'update_b');

        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidangB, $anggotaB->id_pengguna),
            $anggotaB->id_pengguna
        );

        $id = $this->simpan($anggotaB, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        $this->actingAs($anggotaA)
            ->putJson(route('api.laporan-kegiatan.update', $id), $this->dataValid([
                'id_kegiatan' => $kegiatan,
            ]))
            ->assertNotFound();
    }

    public function test_perubahan_laporan_menolak_tanggal_mendatang(): void
    {
        $bidang = $this->buatBidang('Bidang Update Tanggal');
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, 'update_tanggal');
        $kegiatan = $this->buatKegiatan(
            $this->buatProgram($bidang, $anggota->id_pengguna),
            $anggota->id_pengguna
        );

        $id = $this->simpan($anggota, $this->dataValid([
            'id_kegiatan' => $kegiatan,
        ]))->assertCreated()->json('id_laporan_kegiatan');

        $this->actingAs($anggota)
            ->putJson(route('api.laporan-kegiatan.update', $id), $this->dataValid([
                'id_kegiatan' => $kegiatan,
                'tanggal_kegiatan' => now('Asia/Jakarta')->addDay()->toDateString(),
            ]))
            ->assertUnprocessable();
    }

}