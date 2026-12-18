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
 * T-145 (B-090 / US-175): pengujian endpoint kembalikan permintaan dana ke pengaju.
 * Skenario: berhasil, catatan wajib dan batasnya, status selain 'diajukan' ditolak 409,
 *           data dari request diabaikan, 404, peran lain/tanpa sesi, log tanpa isi catatan.
 */
class KembalikanPermintaanDanaTest extends TestCase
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

    private function bendahara(string $username = 'bendahara_uji145'): Pengguna
    {
        return $this->buatPengguna('Bendahara', null, $username);
    }

    /** Satu bidang lengkap: anggota pengaju, program, kegiatan, kategori. */
    private function siapkanBidang(string $namaBidang = 'Pendidikan', string $username = 'anggota_uji145'): array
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
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $anggota->id_pengguna,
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

    private function kembalikan(Pengguna $pelaku, int $idPermintaan, array $data = ['catatan' => 'Lampirkan nota asli.'])
    {
        return $this->actingAs($pelaku)->postJson(
            route('permintaan-dana.kembalikan', ['idPermintaan' => $idPermintaan]),
            $data
        );
    }

    private function baris(int $id): object
    {
        return DB::table('permintaan_dana')->where('id_permintaan_dana', $id)->first();
    }

    // ---------- 1. Berhasil ----------

    public function test_bendahara_berhasil_mengembalikan_permintaan_dana_dengan_catatan(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();

        $this->kembalikan($bendahara, $id, ['catatan' => '  Lampirkan nota asli.  '])
            ->assertOk()
            ->assertJson([
                'pesan'              => 'Permintaan dana berhasil dikembalikan ke pengaju.',
                'id_permintaan_dana' => $id,
                'status'             => 'dikembalikan',
            ])
            ->assertJsonStructure(['pesan', 'id_permintaan_dana', 'status', 'dikembalikan_pada']);

        $baris = $this->baris($id);
        $this->assertSame('dikembalikan', $baris->status);
        $this->assertSame('Lampirkan nota asli.', $baris->catatan_pengembalian);
        $this->assertSame($bendahara->id_pengguna, (int) $baris->dikembalikan_oleh);
        $this->assertNotNull($baris->dikembalikan_pada);
    }

    public function test_pengembalian_tidak_mengisi_kolom_verifikasi_penolakan_dan_pencairan(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->kembalikan($this->bendahara(), $id)->assertOk();

        $baris = $this->baris($id);
        $this->assertNull($baris->diverifikasi_oleh);
        $this->assertNull($baris->diverifikasi_pada);
        $this->assertNull($baris->ditolak_oleh);
        $this->assertNull($baris->alasan_penolakan);
        $this->assertNull($baris->dicairkan_oleh);
    }

    public function test_pengembalian_dari_formulir_biasa_mengembalikan_pesan_sukses(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->actingAs($this->bendahara())
            ->post(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), ['catatan' => 'Perbaiki nominal.'])
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Permintaan dana berhasil dikembalikan ke pengaju.');

        $this->assertSame('dikembalikan', $this->baris($id)->status);
    }

    public function test_hanya_permintaan_yang_dipilih_yang_berubah(): void
    {
        $s   = $this->siapkanBidang();
        $id1 = $this->buatPermintaan($s);
        $id2 = $this->buatPermintaan($s);

        $this->kembalikan($this->bendahara(), $id1)->assertOk();

        $this->assertSame('dikembalikan', $this->baris($id1)->status);
        $this->assertSame('diajukan', $this->baris($id2)->status);
        $this->assertNull($this->baris($id2)->catatan_pengembalian);
    }

    public function test_status_pelaku_dan_waktu_dari_request_diabaikan(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $lain      = $this->bendahara('bendahara_lain145');

        $this->kembalikan($bendahara, $id, [
            'catatan'           => 'Perbaiki lampiran.',
            'status'            => 'dicairkan',
            'dikembalikan_oleh' => $lain->id_pengguna,
            'dikembalikan_pada' => '2020-01-01 00:00:00',
        ])->assertOk();

        $baris = $this->baris($id);
        $this->assertSame('dikembalikan', $baris->status);
        $this->assertSame($bendahara->id_pengguna, (int) $baris->dikembalikan_oleh);
        $this->assertStringNotContainsString('2020-01-01', (string) $baris->dikembalikan_pada);
    }

    // ---------- 2. Validasi catatan ----------

    public static function catatanTidakSah(): array
    {
        return [
            'kosong'       => [['catatan' => ''], 'Catatan pengembalian wajib diisi.'],
            'hanya spasi'  => [['catatan' => '     '], 'Catatan pengembalian wajib diisi.'],
            'tidak dikirim' => [[], 'Catatan pengembalian wajib diisi.'],
            'bukan teks'   => [['catatan' => ['a', 'b']], 'Catatan pengembalian tidak sah.'],
            'terlalu panjang' => [['catatan' => str_repeat('a', 2001)], 'Catatan pengembalian maksimal 2000 karakter.'],
        ];
    }

    #[DataProvider('catatanTidakSah')]
    public function test_catatan_tidak_sah_ditolak_422(array $data, string $pesan): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->kembalikan($this->bendahara(), $id, $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan' => $pesan]);

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->catatan_pengembalian);
        $this->assertNull($baris->dikembalikan_oleh);
    }

    public function test_catatan_tepat_2000_karakter_diterima(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->kembalikan($this->bendahara(), $id, ['catatan' => str_repeat('a', 2000)])->assertOk();

        $this->assertSame(2000, strlen($this->baris($id)->catatan_pengembalian));
    }

    // ---------- 3. Status selain 'diajukan' ----------

    public static function statusSelainDiajukan(): array
    {
        return [
            'disetujui'    => ['disetujui'],
            'ditolak'      => ['ditolak'],
            'dicairkan'    => ['dicairkan'],
            'selesai'      => ['selesai'],
            'dibatalkan'   => ['dibatalkan'],
            'dikembalikan' => ['dikembalikan'],
        ];
    }

    #[DataProvider('statusSelainDiajukan')]
    public function test_status_selain_diajukan_ditolak_409(string $status): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => $status]);

        $this->kembalikan($this->bendahara(), $id)
            ->assertStatus(409)
            ->assertJson(['pesan' => 'Permintaan dana ini tidak dapat dikembalikan karena statusnya bukan diajukan.']);

        $baris = $this->baris($id);
        $this->assertSame($status, $baris->status);
        $this->assertNull($baris->catatan_pengembalian);
        $this->assertNull($baris->dikembalikan_oleh);
        $this->assertNull($baris->dikembalikan_pada);
    }

    public function test_pengembalian_ganda_ditolak_dan_catatan_pertama_tidak_tertimpa(): void
    {
        $s       = $this->siapkanBidang();
        $id      = $this->buatPermintaan($s);
        $pertama = $this->bendahara();
        $kedua   = $this->bendahara('bendahara_dua145');

        $this->kembalikan($pertama, $id, ['catatan' => 'Catatan pertama.'])->assertOk();
        $this->kembalikan($kedua, $id, ['catatan' => 'Catatan kedua.'])->assertStatus(409);

        $baris = $this->baris($id);
        $this->assertSame('Catatan pertama.', $baris->catatan_pengembalian);
        $this->assertSame($pertama->id_pengguna, (int) $baris->dikembalikan_oleh);
    }

    public function test_pengembalian_dari_formulir_biasa_yang_ditolak_status_mengembalikan_pesan_galat(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => 'disetujui']);

        $this->actingAs($this->bendahara())
            ->post(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), ['catatan' => 'Catatan.'])
            ->assertRedirect()
            ->assertSessionHas('galat', 'Permintaan dana ini tidak dapat dikembalikan karena statusnya bukan diajukan.');
    }

    // ---------- 4. Tidak ditemukan ----------

    public function test_permintaan_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->kembalikan($this->bendahara(), 99999)
            ->assertNotFound()
            ->assertJson(['pesan' => 'Permintaan dana tidak ditemukan.']);
    }

    // ---------- 5. Peran dan sesi ----------

    public static function peranYangDitolak(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penasihat'        => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang'  => ['Pimpinan Bidang'],
            'Anggota Bidang'   => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_bendahara_ditolak(string $peran): void
    {
        $s    = $this->siapkanBidang();
        $id   = $this->buatPermintaan($s);
        $akun = $this->buatPengguna($peran, $s['bidang'], 'peran_lain145');

        $this->kembalikan($akun, $id)->assertForbidden();

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->catatan_pengembalian);
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->post(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), ['catatan' => 'Catatan.'])
            ->assertRedirect(route('login'));

        $this->assertSame('diajukan', $this->baris($id)->status);
    }

    // ---------- 6. Log ----------

    public function test_pengembalian_tercatat_di_log_tanpa_isi_catatan(): void
    {
        Log::spy();

        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s, ['peruntukan' => 'Peruntukan rahasia internal.']);
        $bendahara = $this->bendahara();

        $this->kembalikan($bendahara, $id, ['catatan' => 'Catatan rahasia bendahara.'])->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($s, $id, $bendahara) {
                $json = json_encode($konteks);

                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'kembalikan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($bendahara->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id
                    && (int) ($konteks['id_bidang'] ?? 0) === $s['bidang']
                    && ! str_contains($json, 'Catatan rahasia bendahara.')
                    && ! str_contains($json, 'Peruntukan rahasia internal.')
                    && ! str_contains($json, 'Password123!')
                    && ! str_contains($json, $bendahara->nama_pengguna);
            })
            ->once();
    }

    public function test_percobaan_status_tidak_sah_tercatat_di_log_warning(): void
    {
        Log::spy();

        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s, ['status' => 'disetujui']);
        $bendahara = $this->bendahara();

        $this->kembalikan($bendahara, $id)->assertStatus(409);

        Log::shouldHaveReceived('warning')
            ->withArgs(function ($pesan, $konteks = []) use ($id, $bendahara) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'kembalikan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'ditolak'
                    && ($konteks['alasan'] ?? null) === 'status_bukan_diajukan'
                    && ($konteks['status_saat_ini'] ?? null) === 'disetujui'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($bendahara->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id;
            })
            ->once();
    }

    // ---------- 7. CSRF (AC 5) ----------

    /** CSRF dilewati otomatis saat env "testing"; dipindah ke "local" agar middleware aktif seperti produksi. */
    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_pengembalian_tanpa_token_csrf_ditolak_dan_data_tidak_berubah(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->postJson(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), [
                'catatan' => 'Lampirkan nota asli.',
            ])
            ->assertStatus(419);

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->catatan_pengembalian);
        $this->assertNull($baris->dikembalikan_oleh);
        $this->assertNull($baris->dikembalikan_pada);
    }

    public function test_pengembalian_dengan_token_csrf_salah_ditolak_dan_data_tidak_berubah(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->postJson(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), [
                'catatan' => 'Lampirkan nota asli.',
            ])
            ->assertStatus(419);

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->catatan_pengembalian);
        $this->assertNull($baris->dikembalikan_oleh);
    }

    public function test_pengembalian_dengan_token_csrf_benar_diterima(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->postJson(route('permintaan-dana.kembalikan', ['idPermintaan' => $id]), [
                'catatan' => 'Lampirkan nota asli.',
            ])
            ->assertOk();

        $baris = $this->baris($id);
        $this->assertSame('dikembalikan', $baris->status);
        $this->assertSame('Lampirkan nota asli.', $baris->catatan_pengembalian);
    }

    // ---------- 8. Alur pengaju setelah dikembalikan (AC 1, 2, 3, 4) ----------

    public function test_bendahara_yang_terhubung_ke_bidang_bendahara_berhasil_mengembalikan(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->buatPengguna('Bendahara', $this->buatBidang('Bendahara'), 'bendahara_bidang147');

        $this->kembalikan($bendahara, $id, ['catatan' => 'Perbaiki rincian nota.'])
            ->assertOk()
            ->assertJson(['status' => 'dikembalikan']);

        $this->assertSame($bendahara->id_pengguna, (int) $this->baris($id)->dikembalikan_oleh);
    }

    public function test_pengaju_dapat_mengubah_permintaan_yang_dikembalikan(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();

        $this->kembalikan($bendahara, $id, ['catatan' => 'Sesuaikan nominal dan nomor nota.'])->assertOk();

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', ['idPermintaan' => $id]), [
                'id_kegiatan'          => $s['kegiatan'],
                'tanggal'              => '2026-12-05',
                'nomor_nota'           => 'NOTA-REVISI-147',
                'nominal'              => 1500000,
                'peruntukan'           => 'Peruntukan revisi sesuai catatan.',
                'id_kategori_keuangan' => $s['kategori'],
            ])
            ->assertOk()
            ->assertJson([
                'pesan'              => 'Permintaan dana berhasil diubah.',
                'id_permintaan_dana' => $id,
            ]);

        $baris = $this->baris($id);
        $this->assertSame('NOTA-REVISI-147', $baris->nomor_nota);
        $this->assertSame(1500000.0, (float) $baris->nominal);
        $this->assertSame('Peruntukan revisi sesuai catatan.', $baris->peruntukan);
    }

    public function test_anggota_bidang_lain_tidak_dapat_mengubah_permintaan_yang_dikembalikan(): void
    {
        $s1        = $this->siapkanBidang('Pendidikan', 'anggota_pend147');
        $s2        = $this->siapkanBidang('Ekonomi', 'anggota_ekon147');
        $id        = $this->buatPermintaan($s1);
        $bendahara = $this->bendahara();

        $this->kembalikan($bendahara, $id)->assertOk();

        $this->actingAs($s2['anggota'])
            ->putJson(route('permintaan-dana.update', ['idPermintaan' => $id]), [
                'id_kegiatan'          => $s2['kegiatan'],
                'tanggal'              => '2026-12-05',
                'nomor_nota'           => 'NOTA-ILEGAL-147',
                'nominal'              => 2000000,
                'peruntukan'           => 'Percobaan ubah lintas bidang.',
                'id_kategori_keuangan' => $s2['kategori'],
            ])
            ->assertNotFound();

        $this->assertSame('Peruntukan uji.', $this->baris($id)->peruntukan);
    }

    public function test_catatan_pengembalian_dan_waktu_tampil_bagi_pengaju(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $catatan   = 'Mohon lampirkan kuitansi bermeterai.';

        $this->kembalikan($bendahara, $id, ['catatan' => $catatan])->assertOk();

        $this->actingAs($s['anggota'])
            ->getJson(route('permintaan-dana.saya'))
            ->assertOk()
            ->assertJsonPath('data.0.status', 'dikembalikan')
            ->assertJsonPath('data.0.catatan_pengembalian', $catatan);

        $res = $this->actingAs($s['anggota'])
            ->getJson(route('permintaan-dana.riwayat', ['idPermintaan' => $id]))
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'dikembalikan')
            ->assertJsonPath('riwayat.1.status', 'dikembalikan')
            ->assertJsonPath('riwayat.1.keterangan', $catatan)
            ->assertJsonPath('riwayat.1.oleh', 'Nama ' . $bendahara->nama_pengguna);

        $this->assertNotNull($res->json('riwayat.1.waktu'));
    }
}