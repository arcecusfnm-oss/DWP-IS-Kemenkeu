<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\LogKeamanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-108 (B-063 / US-132): pengujian endpoint status dan riwayat status permintaan dana.
 * Skenario: daftar hanya bidang sendiri, filter status, riwayat tiap status,
 *           akses bidang lain/peran lain/tanpa sesi, data akun tidak bocor, log.
 */
class StatusPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

    private int $urutanNota = 0;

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

    private function bendahara(string $username = 'bendahara_uji108'): Pengguna
    {
        return $this->buatPengguna('Bendahara', null, $username);
    }

    /** Satu bidang lengkap: anggota pengaju, program, kegiatan, kategori. */
    private function siapkanBidang(string $namaBidang = 'Pendidikan', string $username = 'anggota_uji108'): array
    {
        $bidang  = $this->buatBidang($namaBidang);
        $anggota = $this->buatPengguna('Anggota Bidang', $bidang, $username);

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $bidang,
            'nama_program'    => 'Program ' . $namaBidang,
            'tujuan'          => 'Tujuan uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 5000000,
            'dibuat_oleh'     => $anggota->id_pengguna,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan'    => 'Kegiatan ' . $namaBidang,
            'tanggal_mulai'    => '2026-11-12',
            'tanggal_selesai'  => '2026-11-15',
            'deskripsi'        => 'Deskripsi uji.',
            'dibuat_oleh'      => $anggota->id_pengguna,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        $kategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori ' . $namaBidang,
            'jenis'         => 'keluar',
            'aktif'         => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], 'id_kategori_keuangan');

        return compact('bidang', 'anggota', 'kegiatan', 'kategori');
    }

    private function buatPermintaan(array $s, array $ubah = []): int
    {
        $this->urutanNota++;

        return DB::table('permintaan_dana')->insertGetId(array_merge([
            'id_bidang'            => $s['bidang'],
            'id_kegiatan'          => $s['kegiatan'],
            'diajukan_oleh'        => $s['anggota']->id_pengguna,
            'tanggal'              => '2026-12-01',
            'nomor_nota'           => 'NOTA-' . str_pad((string) $this->urutanNota, 4, '0', STR_PAD_LEFT),
            'nominal'              => 1000000,
            'peruntukan'           => 'Peruntukan uji.',
            'id_kategori_keuangan' => $s['kategori'],
            'status'               => 'diajukan',
            'created_at'           => now(),
            'updated_at'           => now(),
        ], $ubah), 'id_permintaan_dana');
    }

    private function lihat(Pengguna $pelaku, array $query = [])
    {
        return $this->actingAs($pelaku)->getJson(route('permintaan-dana.saya', $query));
    }

    private function riwayat(Pengguna $pelaku, int $id)
    {
        return $this->actingAs($pelaku)->getJson(route('permintaan-dana.riwayat', ['idPermintaan' => $id]));
    }

    private function nomorNota($res): array
    {
        return collect($res->json('data'))->pluck('nomor_nota')->all();
    }

    private function urutanStatus($res): array
    {
        return collect($res->json('riwayat'))->pluck('status')->all();
    }

    // ---------- 1. Daftar status bidang sendiri ----------

    public function test_anggota_hanya_melihat_permintaan_dana_bidang_sendiri(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua108');
        $this->buatPermintaan($s1, ['nomor_nota' => 'NOTA-PEND']);
        $this->buatPermintaan($s2, ['nomor_nota' => 'NOTA-EKON']);

        $res = $this->lihat($s1['anggota'])
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('namaBidang', 'Pendidikan');

        $this->assertSame(['NOTA-PEND'], $this->nomorNota($res));
    }

    public function test_anggota_melihat_permintaan_rekan_satu_bidang(): void
    {
        $s    = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $rekan = $this->buatPengguna('Anggota Bidang', $s['bidang'], 'rekan_uji108');
        $this->buatPermintaan($s, ['nomor_nota' => 'NOTA-SAYA']);
        $this->buatPermintaan(array_merge($s, ['anggota' => $rekan]), ['nomor_nota' => 'NOTA-REKAN']);

        $res = $this->lihat($s['anggota'])->assertOk()->assertJsonPath('total', 2);

        $this->assertEqualsCanonicalizing(['NOTA-SAYA', 'NOTA-REKAN'], $this->nomorNota($res));
    }

    public function test_id_bidang_dari_request_diabaikan(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua108');
        $this->buatPermintaan($s2, ['nomor_nota' => 'NOTA-EKON']);

        $this->lihat($s1['anggota'], ['id_bidang' => $s2['bidang']])
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_baris_memuat_status_dan_catatan_untuk_pengaju(): void
    {
        $s = $this->siapkanBidang();
        $this->buatPermintaan($s, [
            'status'               => 'dikembalikan',
            'catatan_pengembalian' => 'Lampirkan nota asli.',
        ]);
        $this->buatPermintaan($s, [
            'status'           => 'ditolak',
            'alasan_penolakan' => 'Melebihi anggaran.',
        ]);

        $res = $this->lihat($s['anggota'])
            ->assertOk()
            ->assertJsonStructure(['data' => [[
                'id_permintaan_dana', 'tanggal', 'nomor_nota', 'nominal', 'peruntukan', 'status',
                'alasan_penolakan', 'catatan_pengembalian',
                'id_kegiatan', 'nama_kegiatan', 'id_kategori_keuangan', 'nama_kategori', 'nama_pengaju',
            ]], 'total', 'halaman', 'status', 'daftarStatus', 'ringkasanStatus', 'namaBidang', 'pesan']);

        $per = collect($res->json('data'))->keyBy('status');
        $this->assertSame('Lampirkan nota asli.', $per['dikembalikan']['catatan_pengembalian']);
        $this->assertSame('Melebihi anggaran.', $per['ditolak']['alasan_penolakan']);
    }

    public function test_filter_status_dan_ringkasan_status_hanya_untuk_bidang_sendiri(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua108');
        $this->buatPermintaan($s1, ['nomor_nota' => 'N-DIAJUKAN', 'status' => 'diajukan']);
        $this->buatPermintaan($s1, ['nomor_nota' => 'N-DISETUJUI', 'status' => 'disetujui']);
        $this->buatPermintaan($s2, ['nomor_nota' => 'N-LAIN', 'status' => 'disetujui']);

        $res = $this->lihat($s1['anggota'], ['status' => 'disetujui'])
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('status', 'disetujui')
            ->assertJsonPath('ringkasanStatus.diajukan', 1)
            ->assertJsonPath('ringkasanStatus.disetujui', 1);

        $this->assertSame(['N-DISETUJUI'], $this->nomorNota($res));
    }

    public function test_status_tidak_dikenal_ditolak_422(): void
    {
        $s = $this->siapkanBidang();
        $this->buatPermintaan($s);

        $this->lihat($s['anggota'], ['status' => 'sembarang'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'Status tidak dikenal.']);
    }

    public function test_belum_ada_permintaan_menampilkan_pesan_kosong(): void
    {
        $s = $this->siapkanBidang();

        $this->lihat($s['anggota'])
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Belum ada permintaan dana');
    }

    public function test_daftar_diurutkan_terbaru_dan_dipaginasi_15_per_halaman(): void
    {
        $s = $this->siapkanBidang();
        $this->buatPermintaan($s, ['nomor_nota' => 'N-LAMA', 'tanggal' => '2026-10-01']);
        $this->buatPermintaan($s, ['nomor_nota' => 'N-BARU', 'tanggal' => '2026-12-05']);

        $res = $this->lihat($s['anggota'])->assertOk();
        $this->assertSame(['N-BARU', 'N-LAMA'], $this->nomorNota($res));

        for ($i = 0; $i < 14; $i++) {
            $this->buatPermintaan($s);
        }

        $this->assertCount(15, $this->lihat($s['anggota'])->assertJsonPath('total', 16)->json('data'));
        $this->assertCount(1, $this->lihat($s['anggota'], ['page' => 2])->assertJsonPath('halaman', 2)->json('data'));
    }

    public function test_akun_tanpa_bidang_ditolak_403(): void
    {
        $akun = $this->buatPengguna('Anggota Bidang', null, 'tanpa_bidang108');

        $this->lihat($akun)->assertForbidden();
    }

    // ---------- 2. Riwayat status ----------

    public function test_riwayat_permintaan_yang_baru_diajukan(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'diajukan')
            ->assertJsonPath('permintaan.id_permintaan_dana', $id)
            ->assertJsonPath('permintaan.nama_kegiatan', 'Kegiatan Pendidikan')
            ->assertJsonPath('riwayat.0.status', 'diajukan')
            ->assertJsonPath('riwayat.0.oleh', 'Nama anggota_uji108')
            ->assertJsonStructure(['permintaan', 'statusSaatIni', 'riwayat' => [['status', 'waktu', 'oleh', 'keterangan']]]);

        $this->assertSame(['diajukan'], $this->urutanStatus($res));
    }

    public function test_riwayat_disetujui_memuat_pemverifikasi_dan_waktunya(): void
    {
        $s         = $this->siapkanBidang();
        $bendahara = $this->bendahara();
        DB::table('pengguna')->where('id_pengguna', $bendahara->id_pengguna)->update(['nama_lengkap' => 'Budi Bendahara']);
        $id = $this->buatPermintaan($s, [
            'status'            => 'disetujui',
            'diverifikasi_oleh' => $bendahara->id_pengguna,
            'diverifikasi_pada' => '2026-12-03 10:00:00',
        ]);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'disetujui')
            ->assertJsonPath('riwayat.1.status', 'disetujui')
            ->assertJsonPath('riwayat.1.oleh', 'Budi Bendahara')
            ->assertJsonPath('riwayat.1.waktu', '2026-12-03 10:00:00');

        $this->assertSame(['diajukan', 'disetujui'], $this->urutanStatus($res));
    }

    public function test_riwayat_ditolak_memuat_alasan_penolakan(): void
    {
        $s         = $this->siapkanBidang();
        $bendahara = $this->bendahara();
        $id = $this->buatPermintaan($s, [
            'status'           => 'ditolak',
            'ditolak_oleh'     => $bendahara->id_pengguna,
            'ditolak_pada'     => '2026-12-03 11:00:00',
            'alasan_penolakan' => 'Melebihi anggaran.',
        ]);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'ditolak')
            ->assertJsonPath('riwayat.1.keterangan', 'Melebihi anggaran.');

        $this->assertSame(['diajukan', 'ditolak'], $this->urutanStatus($res));
    }

    public function test_riwayat_dikembalikan_memuat_catatan_pengembalian(): void
    {
        $s         = $this->siapkanBidang();
        $bendahara = $this->bendahara();
        $id = $this->buatPermintaan($s, [
            'status'               => 'dikembalikan',
            'dikembalikan_oleh'    => $bendahara->id_pengguna,
            'dikembalikan_pada'    => '2026-12-03 12:00:00',
            'catatan_pengembalian' => 'Lampirkan nota asli.',
        ]);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'dikembalikan')
            ->assertJsonPath('riwayat.1.keterangan', 'Lampirkan nota asli.');

        $this->assertSame(['diajukan', 'dikembalikan'], $this->urutanStatus($res));
    }

    public function test_riwayat_dicairkan_memuat_jumlah_dan_tanggal_pencairan(): void
    {
        $s         = $this->siapkanBidang();
        $bendahara = $this->bendahara();
        $id = $this->buatPermintaan($s, [
            'status'            => 'dicairkan',
            'diverifikasi_oleh' => $bendahara->id_pengguna,
            'diverifikasi_pada' => '2026-12-03 10:00:00',
            'dicairkan_oleh'    => $bendahara->id_pengguna,
            'tanggal_pencairan' => '2026-12-04',
            'jumlah_dicairkan'  => 900000,
        ]);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'dicairkan')
            ->assertJsonPath('riwayat.2.status', 'dicairkan')
            ->assertJsonPath('riwayat.2.waktu', '2026-12-04');

        $this->assertEquals(900000, $res->json('riwayat.2.jumlah_dicairkan'));
        $this->assertSame(['diajukan', 'disetujui', 'dicairkan'], $this->urutanStatus($res));
    }

    public static function statusPenutup(): array
    {
        return [
            'selesai'    => ['selesai'],
            'dibatalkan' => ['dibatalkan'],
        ];
    }

    #[DataProvider('statusPenutup')]
    public function test_riwayat_status_penutup_ikut_tampil_sebagai_langkah_terakhir(string $status): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => $status]);

        $res = $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', $status);

        $this->assertSame(['diajukan', $status], $this->urutanStatus($res));
    }

    public function test_riwayat_tidak_membocorkan_username_dan_data_akun(): void
    {
        $s         = $this->siapkanBidang();
        $bendahara = $this->bendahara('bendahara_rahasia108');
        DB::table('pengguna')->where('id_pengguna', $s['anggota']->id_pengguna)->update(['nama_lengkap' => 'Siti Aminah']);
        DB::table('pengguna')->where('id_pengguna', $bendahara->id_pengguna)->update(['nama_lengkap' => 'Budi Bendahara']);
        $id = $this->buatPermintaan($s, [
            'status'            => 'disetujui',
            'diverifikasi_oleh' => $bendahara->id_pengguna,
            'diverifikasi_pada' => '2026-12-03 10:00:00',
        ]);

        $res = $this->riwayat($s['anggota'], $id)->assertOk();

        $this->assertSame('Siti Aminah', $res->json('riwayat.0.oleh'));
        $isi = $res->getContent();
        $this->assertStringNotContainsString('anggota_uji108', $isi);
        $this->assertStringNotContainsString('bendahara_rahasia108', $isi);
        $this->assertStringNotContainsString('Password123!', $isi);
    }

    public function test_riwayat_permintaan_tidak_ditemukan_mengembalikan_404(): void
    {
        $s = $this->siapkanBidang();

        $this->riwayat($s['anggota'], 99999)->assertNotFound();
    }

    public function test_riwayat_permintaan_bidang_lain_dijawab_404(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua108');
        $idLain = $this->buatPermintaan($s2);

        $this->riwayat($s1['anggota'], $idLain)->assertNotFound();
    }

    public function test_riwayat_akun_tanpa_bidang_ditolak_403(): void
    {
        $s    = $this->siapkanBidang();
        $id   = $this->buatPermintaan($s);
        $akun = $this->buatPengguna('Anggota Bidang', null, 'tanpa_bidang108');

        $this->riwayat($akun, $id)->assertForbidden();
    }

    // ---------- 3. Peran dan sesi ----------

    public static function peranYangDitolak(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penasihat'        => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Bendahara'        => ['Bendahara'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_anggota_dan_pimpinan_bidang_ditolak(string $peran): void
    {
        $s    = $this->siapkanBidang();
        $id   = $this->buatPermintaan($s);
        $akun = $this->buatPengguna($peran, $s['bidang'], 'peran_lain108');

        $this->lihat($akun)->assertForbidden();
        $this->riwayat($akun, $id)->assertForbidden();
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->get(route('permintaan-dana.saya'))->assertRedirect(route('login'));
        $this->get(route('permintaan-dana.riwayat', ['idPermintaan' => $id]))->assertRedirect(route('login'));
    }

    // ---------- 4. Log ----------

    public function test_percobaan_lihat_riwayat_bidang_lain_tercatat_di_log_warning(): void
    {
        Log::spy();

        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua108');
        $idLain = $this->buatPermintaan($s2);

        $this->riwayat($s1['anggota'], $idLain)->assertNotFound();

        Log::shouldHaveReceived('warning')
            ->withArgs(function ($pesan, $konteks = []) use ($s1, $idLain) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'lihat_riwayat_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'ditolak'
                    && ($konteks['alasan'] ?? null) === 'permintaan_bidang_lain'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($s1['anggota']->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $idLain;
            })
            ->once();
    }

        public function test_pimpinan_bidang_boleh_membuka_riwayat_bidang_sendiri(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_pimp108');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $s['bidang'], 'pimpinan_uji108');
        $id = $this->buatPermintaan($s);

        $this->actingAs($pimpinan)
            ->getJson("/permintaan-dana/{$id}/riwayat")
            ->assertOk()
            ->assertJsonPath('permintaan.id_permintaan_dana', $id);
    }

    public function test_pimpinan_bidang_tidak_bisa_membuka_riwayat_bidang_lain(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_pimp_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_pimp_dua108');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $s1['bidang'], 'pimpinan_dua108');
        $idLain = $this->buatPermintaan($s2);

        $this->actingAs($pimpinan)
            ->getJson("/permintaan-dana/{$idLain}/riwayat")
            ->assertNotFound();
    }

    public function test_id_tidak_ada_dan_bidang_lain_dijawab_sama_persis(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_sama_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_sama_dua108');
        $idLain = $this->buatPermintaan($s2);

        $tidakAda = $this->actingAs($s1['anggota'])
            ->getJson('/permintaan-dana/999999/riwayat');
        $bidangLain = $this->actingAs($s1['anggota'])
            ->getJson("/permintaan-dana/{$idLain}/riwayat");

        $tidakAda->assertNotFound();
        $bidangLain->assertNotFound();
        $this->assertSame($tidakAda->json('message'), $bidangLain->json('message'));
        $this->assertSame('Permintaan dana tidak ditemukan.', $bidangLain->json('message'));
    }

    public function test_detail_bidang_lain_dan_id_tidak_ada_dijawab_sama(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_det_satu108');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_det_dua108');
        $idLain = $this->buatPermintaan($s2);

        $this->actingAs($s1['anggota'])->get("/permintaan-dana/{$idLain}")->assertNotFound();
        $this->actingAs($s1['anggota'])->get('/permintaan-dana/999999')->assertNotFound();
    }
}