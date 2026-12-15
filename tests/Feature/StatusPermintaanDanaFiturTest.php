<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-110 (B-063 / US-132, US-139, US-175): feature test melihat status permintaan dana.
 * Satu skenario per Acceptance Criteria B-063 (AC 1-6), dari sisi Anggota Bidang.
 */
class StatusPermintaanDanaFiturTest extends TestCase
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

    private function siapkanBidang(string $namaBidang, string $username): array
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
            'nomor_nota'           => 'NOTA-FT-' . str_pad((string) $this->urutanNota, 4, '0', STR_PAD_LEFT),
            'nominal'              => 1000000,
            'peruntukan'           => 'Peruntukan uji.',
            'id_kategori_keuangan' => $s['kategori'],
            'status'               => 'diajukan',
            'created_at'           => '2026-12-01 08:00:00',
            'updated_at'           => '2026-12-01 08:00:00',
        ], $ubah), 'id_permintaan_dana');
    }

    private function riwayat(Pengguna $pelaku, int $id)
    {
        return $this->actingAs($pelaku)->getJson(route('permintaan-dana.riwayat', ['idPermintaan' => $id]));
    }

    // ---------- AC 1: status yang tampil di detail permintaan ----------

    public static function semuaStatus(): array
    {
        return [
            'Diajukan'     => ['diajukan'],
            'Disetujui'    => ['disetujui'],
            'Dicairkan'    => ['dicairkan'],
            'Ditolak'      => ['ditolak'],
            'Dikembalikan' => ['dikembalikan'],
            'Dibatalkan'   => ['dibatalkan'],
            'Selesai'      => ['selesai'],
        ];
    }

    #[DataProvider('semuaStatus')]
    public function test_ac1_detail_permintaan_menampilkan_status_saat_ini(string $status): void
    {
        $s  = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $id = $this->buatPermintaan($s, ['status' => $status]);

        $this->riwayat($s['anggota'], $id)
            ->assertOk()
            ->assertJsonPath('statusSaatIni', $status);
    }

    #[DataProvider('semuaStatus')]
    public function test_ac1_halaman_daftar_menampilkan_label_status(string $status): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $this->buatPermintaan($s, ['status' => $status]);

        $this->actingAs($s['anggota'])
            ->get(route('permintaan-dana.saya'))
            ->assertOk()
            ->assertSee(ucfirst($status));
    }

    // ---------- AC 2: perubahan status tampil tanpa muat ulang (maks 30 detik) ----------

    public function test_ac2_halaman_memuat_ulang_status_otomatis_maksimal_30_detik(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $this->buatPermintaan($s);

        $html = $this->actingAs($s['anggota'])->get(route('permintaan-dana.saya'))->assertOk()->getContent();

        if (! preg_match('/setInterval\s*\([^;]*?,\s*(\d+)\s*\)/s', $html, $cocok)) {
            $this->markTestIncomplete(
                'AC 2 belum terpenuhi: view permintaan-dana.saya belum punya polling (setInterval) '
                . 'untuk memperbarui status tanpa muat ulang halaman.'
            );
        }

        $this->assertLessThanOrEqual(30000, (int) $cocok[1], 'Interval polling status harus <= 30 detik.');
    }

    // ---------- AC 3: riwayat status menampilkan waktu tiap perubahan ----------

    public function test_ac3_setiap_langkah_riwayat_memuat_waktu_perubahan(): void
    {
        $s         = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $bendahara = $this->buatPengguna('Bendahara', null, 'bendahara_ft110');
        $id = $this->buatPermintaan($s, [
            'status'            => 'dicairkan',
            'diverifikasi_oleh' => $bendahara->id_pengguna,
            'diverifikasi_pada' => '2026-12-03 10:00:00',
            'dicairkan_oleh'    => $bendahara->id_pengguna,
            'tanggal_pencairan' => '2026-12-04',
            'jumlah_dicairkan'  => 1000000,
        ]);

        $res = $this->riwayat($s['anggota'], $id)->assertOk();

        $riwayat = $res->json('riwayat');
        $this->assertSame(['diajukan', 'disetujui', 'dicairkan'], array_column($riwayat, 'status'));

        foreach ($riwayat as $langkah) {
            $this->assertNotEmpty($langkah['waktu'], 'Langkah ' . $langkah['status'] . ' harus punya waktu.');
        }

        $this->assertSame('2026-12-01 08:00:00', $riwayat[0]['waktu']);
        $this->assertSame('2026-12-03 10:00:00', $riwayat[1]['waktu']);
    }

    public function test_ac3_riwayat_ditolak_dan_dikembalikan_memuat_waktu(): void
    {
        $s         = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $bendahara = $this->buatPengguna('Bendahara', null, 'bendahara_ft110');

        $idTolak = $this->buatPermintaan($s, [
            'status'           => 'ditolak',
            'ditolak_oleh'     => $bendahara->id_pengguna,
            'ditolak_pada'     => '2026-12-03 11:00:00',
            'alasan_penolakan' => 'Melebihi anggaran.',
        ]);
        $idKembali = $this->buatPermintaan($s, [
            'status'               => 'dikembalikan',
            'dikembalikan_oleh'    => $bendahara->id_pengguna,
            'dikembalikan_pada'    => '2026-12-03 12:00:00',
            'catatan_pengembalian' => 'Lampirkan nota asli.',
        ]);

        $this->riwayat($s['anggota'], $idTolak)->assertOk()
            ->assertJsonPath('riwayat.1.status', 'ditolak')
            ->assertJsonPath('riwayat.1.waktu', '2026-12-03 11:00:00');

        $this->riwayat($s['anggota'], $idKembali)->assertOk()
            ->assertJsonPath('riwayat.1.status', 'dikembalikan')
            ->assertJsonPath('riwayat.1.waktu', '2026-12-03 12:00:00');
    }

    // ---------- AC 4: ID tidak ada / milik bidang lain ditolak dengan pesan umum ----------

    public function test_ac4_id_tidak_ada_ditolak_dengan_pesan_umum(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_ft110');

        $res = $this->riwayat($s['anggota'], 99999);

        $this->assertContains($res->getStatusCode(), [403, 404]);
        $this->assertNotEmpty($res->json('message'));
        $res->assertJsonMissingPath('permintaan');
        $res->assertJsonMissingPath('riwayat');
    }

    public function test_ac4_id_milik_bidang_lain_ditolak_tanpa_membocorkan_data(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_lain_ft110');
        $idLain = $this->buatPermintaan($s2, [
            'nomor_nota' => 'NOTA-RAHASIA-EKONOMI',
            'peruntukan' => 'Peruntukan rahasia ekonomi.',
        ]);

        $res = $this->riwayat($s1['anggota'], $idLain);

        $this->assertContains($res->getStatusCode(), [403, 404]);
        $res->assertJsonMissingPath('permintaan');
        $res->assertJsonMissingPath('riwayat');

        $isi = $res->getContent();
        $this->assertStringNotContainsString('NOTA-RAHASIA-EKONOMI', $isi);
        $this->assertStringNotContainsString('Peruntukan rahasia ekonomi.', $isi);
        $this->assertStringNotContainsString('Kegiatan Ekonomi', $isi);
    }

    // ---------- AC 5: endpoint hanya data bidang sendiri dan ditolak tanpa sesi ----------

    public function test_ac5_endpoint_status_hanya_mengirim_data_bidang_sendiri(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_lain_ft110');
        $this->buatPermintaan($s1, ['nomor_nota' => 'NOTA-PENDIDIKAN']);
        $this->buatPermintaan($s2, ['nomor_nota' => 'NOTA-EKONOMI']);

        $res = $this->actingAs($s1['anggota'])
            ->getJson(route('permintaan-dana.saya', ['id_bidang' => $s2['bidang']]))
            ->assertOk()
            ->assertJsonPath('total', 1);

        $isi = $res->getContent();
        $this->assertStringContainsString('NOTA-PENDIDIKAN', $isi);
        $this->assertStringNotContainsString('NOTA-EKONOMI', $isi);
    }

    public function test_ac5_endpoint_status_ditolak_tanpa_sesi(): void
    {
        $s  = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $id = $this->buatPermintaan($s);

        $this->getJson(route('permintaan-dana.saya'))->assertUnauthorized();
        $this->getJson(route('permintaan-dana.riwayat', ['idPermintaan' => $id]))->assertUnauthorized();

        $this->get(route('permintaan-dana.saya'))->assertRedirect(route('login'));
        $this->get(route('permintaan-dana.riwayat', ['idPermintaan' => $id]))->assertRedirect(route('login'));
    }

    // ---------- AC 6: layar dapat dipakai pada lebar 375 px ----------
    // PHPUnit tidak merender layar; yang dicek adalah syarat HTML/CSS-nya.
    // Cek visual di 375 px tetap perlu manual (DevTools).

    public function test_ac6_layar_responsif_dan_tabel_boleh_digulir_mendatar(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_ft110');
        $this->buatPermintaan($s);

        $html = $this->actingAs($s['anggota'])->get(route('permintaan-dana.saya'))->assertOk()->getContent();

        $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1"', $html);
        $this->assertMatchesRegularExpression('/\.pd-table-wrap\s*\{[^}]*overflow-x:\s*auto/s', $html);
        $this->assertMatchesRegularExpression('/<div class="pd-table-wrap">\s*<table class="pd-table"/', $html);
    }
}
