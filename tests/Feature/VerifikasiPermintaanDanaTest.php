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
 * T-076 (B-065 / US-165): pengujian endpoint verifikasi permintaan dana.
 * Skenario: berhasil, status selain 'diajukan' ditolak 409, verifikasi ganda,
 *           data dari request diabaikan, 404, peran lain/tanpa sesi, log.
 */
class VerifikasiPermintaanDanaTest extends TestCase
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

    private function bendahara(string $username = 'bendahara_uji076'): Pengguna
    {
        return $this->buatPengguna('Bendahara', null, $username);
    }

    /** Satu bidang lengkap: anggota pengaju, program, kegiatan, kategori. */
    private function siapkanBidang(string $namaBidang = 'Pendidikan', string $username = 'anggota_uji076'): array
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

    private function verifikasi(Pengguna $pelaku, int $idPermintaan, array $data = [])
    {
        return $this->actingAs($pelaku)->postJson(
            route('permintaan-dana.verifikasi', ['idPermintaan' => $idPermintaan]),
            $data
        );
    }

    private function baris(int $id): object
    {
        return DB::table('permintaan_dana')->where('id_permintaan_dana', $id)->first();
    }

    // ---------- 1. Berhasil ----------

    public function test_bendahara_berhasil_memverifikasi_permintaan_dana(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();

        $this->verifikasi($bendahara, $id)
            ->assertOk()
            ->assertJson([
                'pesan'              => 'Permintaan dana berhasil diverifikasi.',
                'id_permintaan_dana' => $id,
                'status'             => 'disetujui',
            ])
            ->assertJsonStructure(['pesan', 'id_permintaan_dana', 'status', 'diverifikasi_pada']);

        $baris = $this->baris($id);
        $this->assertSame('disetujui', $baris->status);
        $this->assertSame($bendahara->id_pengguna, (int) $baris->diverifikasi_oleh);
        $this->assertNotNull($baris->diverifikasi_pada);
    }

    public function test_verifikasi_tidak_mengisi_kolom_penolakan_dan_pencairan(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->verifikasi($this->bendahara(), $id)->assertOk();

        $baris = $this->baris($id);
        $this->assertNull($baris->ditolak_oleh);
        $this->assertNull($baris->ditolak_pada);
        $this->assertNull($baris->alasan_penolakan);
        $this->assertNull($baris->dicairkan_oleh);
        $this->assertNull($baris->jumlah_dicairkan);
    }

    public function test_verifikasi_dari_formulir_biasa_mengembalikan_pesan_sukses(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->actingAs($this->bendahara())
            ->post(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Permintaan dana berhasil diverifikasi.');

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_hanya_permintaan_yang_dipilih_yang_berubah(): void
    {
        $s    = $this->siapkanBidang();
        $id1  = $this->buatPermintaan($s);
        $id2  = $this->buatPermintaan($s);

        $this->verifikasi($this->bendahara(), $id1)->assertOk();

        $this->assertSame('disetujui', $this->baris($id1)->status);
        $this->assertSame('diajukan', $this->baris($id2)->status);
        $this->assertNull($this->baris($id2)->diverifikasi_oleh);
    }

    public function test_status_pelaku_dan_waktu_dari_request_diabaikan(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $lain      = $this->bendahara('bendahara_lain076');

        $this->verifikasi($bendahara, $id, [
            'status'            => 'dicairkan',
            'diverifikasi_oleh' => $lain->id_pengguna,
            'diverifikasi_pada' => '2020-01-01 00:00:00',
        ])->assertOk();

        $baris = $this->baris($id);
        $this->assertSame('disetujui', $baris->status);
        $this->assertSame($bendahara->id_pengguna, (int) $baris->diverifikasi_oleh);
        $this->assertStringNotContainsString('2020-01-01', (string) $baris->diverifikasi_pada);
    }

    // ---------- 2. Status selain 'diajukan' ----------

    public static function statusSelainDiajukan(): array
    {
        return [
            'disetujui'  => ['disetujui'],
            'ditolak'    => ['ditolak'],
            'dicairkan'  => ['dicairkan'],
            'selesai'    => ['selesai'],
            'dibatalkan' => ['dibatalkan'],
        ];
    }

    #[DataProvider('statusSelainDiajukan')]
    public function test_status_selain_diajukan_ditolak_409(string $status): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => $status]);

        $this->verifikasi($this->bendahara(), $id)
            ->assertStatus(409)
            ->assertJson(['pesan' => 'Permintaan dana ini tidak dapat diverifikasi karena statusnya bukan diajukan.']);

        $baris = $this->baris($id);
        $this->assertSame($status, $baris->status);
        $this->assertNull($baris->diverifikasi_oleh);
        $this->assertNull($baris->diverifikasi_pada);
    }

    public function test_verifikasi_ganda_ditolak_dan_pemverifikasi_pertama_tidak_tertimpa(): void
    {
        $s        = $this->siapkanBidang();
        $id       = $this->buatPermintaan($s);
        $pertama  = $this->bendahara();
        $kedua    = $this->bendahara('bendahara_dua076');

        $this->verifikasi($pertama, $id)->assertOk();
        $this->verifikasi($kedua, $id)->assertStatus(409);

        $this->assertSame($pertama->id_pengguna, (int) $this->baris($id)->diverifikasi_oleh);
    }

    public function test_verifikasi_dari_formulir_biasa_yang_ditolak_status_mengembalikan_pesan_galat(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => 'ditolak']);

        $this->actingAs($this->bendahara())
            ->post(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertRedirect()
            ->assertSessionHas('galat', 'Permintaan dana ini tidak dapat diverifikasi karena statusnya bukan diajukan.');
    }

    // ---------- 3. Tidak ditemukan ----------

    public function test_permintaan_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->verifikasi($this->bendahara(), 99999)->assertNotFound();
    }

    // ---------- 4. Peran dan sesi ----------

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
        $akun = $this->buatPengguna($peran, $s['bidang'], 'peran_lain076');

        $this->verifikasi($akun, $id)->assertForbidden();

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->diverifikasi_oleh);
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $s  = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->post(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertRedirect(route('login'));

        $this->assertSame('diajukan', $this->baris($id)->status);
    }

    // ---------- 5. Log ----------

    public function test_verifikasi_tercatat_di_log_tanpa_data_sensitif(): void
    {
        Log::spy();

        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s, ['peruntukan' => 'Peruntukan rahasia internal.']);
        $bendahara = $this->bendahara();

        $this->verifikasi($bendahara, $id)->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($s, $id, $bendahara) {
                $json = json_encode($konteks);

                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'verifikasi_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($bendahara->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id
                    && (int) ($konteks['id_bidang'] ?? 0) === $s['bidang']
                    && ! str_contains($json, 'Peruntukan rahasia internal.')
                    && ! str_contains($json, 'Password123!')
                    && ! str_contains($json, $bendahara->nama_pengguna);
            })
            ->once();
    }

    public function test_percobaan_verifikasi_status_tidak_sah_tercatat_di_log_warning(): void
    {
        Log::spy();

        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s, ['status' => 'disetujui']);
        $bendahara = $this->bendahara();

        $this->verifikasi($bendahara, $id)->assertStatus(409);

        Log::shouldHaveReceived('warning')
            ->withArgs(function ($pesan, $konteks = []) use ($id, $bendahara) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'verifikasi_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'ditolak'
                    && ($konteks['alasan'] ?? null) === 'status_bukan_diajukan'
                    && ($konteks['status_saat_ini'] ?? null) === 'disetujui'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($bendahara->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id;
            })
            ->once();
    }

        // ---------- 6. CSRF (AC 6) ----------

    /** CSRF dilewati otomatis saat env "testing"; dipindah ke "local" agar middleware aktif seperti produksi. */
    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_verifikasi_tanpa_token_csrf_ditolak_dan_data_tidak_berubah(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->postJson(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertStatus(419);

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->diverifikasi_oleh);
        $this->assertNull($baris->diverifikasi_pada);
    }

    public function test_verifikasi_dengan_token_csrf_salah_ditolak_dan_data_tidak_berubah(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->postJson(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertStatus(419);

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->diverifikasi_oleh);
    }

    public function test_verifikasi_dengan_token_csrf_benar_diterima(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();
        $this->aktifkanCsrf();

        $this->actingAs($bendahara)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->postJson(route('permintaan-dana.verifikasi', ['idPermintaan' => $id]))
            ->assertOk();

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    // ---------- 7. Pelaku dan tampilan (AC 1, 2, 4) ----------

    public function test_bendahara_yang_terhubung_ke_bidang_bendahara_berhasil_memverifikasi(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->buatPengguna('Bendahara', $this->buatBidang('Bendahara'), 'bendahara_bidang076');

        $this->verifikasi($bendahara, $id)
            ->assertOk()
            ->assertJson(['status' => 'disetujui']);

        $this->assertSame($bendahara->id_pengguna, (int) $this->baris($id)->diverifikasi_oleh);
    }

    public function test_pimpinan_bidang_pengaju_tidak_dapat_memverifikasi_permintaannya_sendiri(): void
    {
        $s        = $this->siapkanBidang();
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', $s['bidang'], 'pimpinan_pengaju076');
        $id       = $this->buatPermintaan($s, ['diajukan_oleh' => $pimpinan->id_pengguna]);

        $this->verifikasi($pimpinan, $id)->assertForbidden();

        $baris = $this->baris($id);
        $this->assertSame('diajukan', $baris->status);
        $this->assertNull($baris->diverifikasi_oleh);
    }

    public function test_pemverifikasi_dan_waktu_verifikasi_tampil_pada_riwayat_status_pengaju(): void
    {
        $s         = $this->siapkanBidang();
        $id        = $this->buatPermintaan($s);
        $bendahara = $this->bendahara();

        $this->verifikasi($bendahara, $id)->assertOk();

        $res = $this->actingAs($s['anggota'])
            ->getJson(route('permintaan-dana.riwayat', ['idPermintaan' => $id]))
            ->assertOk()
            ->assertJsonPath('statusSaatIni', 'disetujui')
            ->assertJsonPath('riwayat.1.status', 'disetujui')
            ->assertJsonPath('riwayat.1.oleh', 'Nama ' . $bendahara->nama_pengguna);

        $this->assertNotNull($res->json('riwayat.1.waktu'));
    }
}