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
 * T-010 (B-061 / US-131): pengujian endpoint ajukan permintaan dana.
 * Skenario: berhasil, kolom wajib, nominal, nomor nota unik, kegiatan bidang sendiri,
 *           kolom yang tidak boleh dari request, peran lain/tanpa sesi, log.
 */
class AjukanPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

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

    private function buatAnggota(?int $idBidang, string $username = 'anggota_uji010'): Pengguna
    {
        return $this->buatPengguna('Anggota Bidang', $idBidang, $username);
    }

    private function buatProgram(int $idBidang, int $dibuatOleh): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Pelatihan Literasi Keuangan',
            'tujuan'          => 'Meningkatkan literasi keuangan keluarga.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 5000000,
            'keterangan'      => null,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $dibuatOleh,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh, array $ubah = []): int
    {
        return DB::table('kegiatan')->insertGetId(array_merge([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Workshop Manajemen Keuangan',
            'tanggal_mulai'    => '2026-11-12',
            'tanggal_selesai'  => '2026-11-15',
            'deskripsi'        => 'Sesi praktik penyusunan anggaran.',
            'dibuat_oleh'      => $dibuatOleh,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], $ubah), 'id_kegiatan');
    }

    private function buatKategori(string $jenis = 'keluar', bool $aktif = true): int
    {
        return DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Uji ' . uniqid(),
            'jenis'         => $jenis,
            'aktif'         => $aktif,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], 'id_kategori_keuangan');
    }

    /** Satu bidang lengkap: anggota, program, kegiatan, kategori. */
    private function siapkan(string $namaBidang = 'Pendidikan', string $username = 'anggota_uji010'): array
    {
        $bidang   = $this->buatBidang($namaBidang);
        $anggota  = $this->buatAnggota($bidang, $username);
        $program  = $this->buatProgram($bidang, $anggota->id_pengguna);
        $kegiatan = $this->buatKegiatan($program, $anggota->id_pengguna);

        return [
            'bidang'   => $bidang,
            'anggota'  => $anggota,
            'kegiatan' => $kegiatan,
            'kategori' => $this->buatKategori(),
        ];
    }

    private function dataValid(array $s, array $ubah = []): array
    {
        return array_merge([
            'id_kegiatan'          => $s['kegiatan'],
            'tanggal'              => '2026-12-09',
            'nomor_nota'           => 'NOTA-001',
            'nominal'              => 1500000,
            'peruntukan'           => 'Pembelian konsumsi workshop.',
            'id_kategori_keuangan' => $s['kategori'],
        ], $ubah);
    }

    private function kirimJson(Pengguna $pelaku, array $data)
    {
        return $this->actingAs($pelaku)->postJson(route('permintaan-dana.store'), $data);
    }

    // ---------- 1. Berhasil ----------

    public function test_anggota_bidang_berhasil_mengajukan_permintaan_dana_json(): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s))
            ->assertCreated()
            ->assertJson([
                'pesan'  => 'Data berhasil disimpan.',
                'status' => 'diajukan',
            ])
            ->assertJsonStructure(['pesan', 'id_permintaan_dana', 'status']);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_bidang'            => $s['bidang'],
            'id_kegiatan'          => $s['kegiatan'],
            'diajukan_oleh'        => $s['anggota']->id_pengguna,
            'tanggal'              => '2026-12-09',
            'nomor_nota'           => 'NOTA-001',
            'peruntukan'           => 'Pembelian konsumsi workshop.',
            'id_kategori_keuangan' => $s['kategori'],
            'status'               => 'diajukan',
        ]);
        $this->assertSame(1, DB::table('permintaan_dana')->count());
    }

    public function test_pengajuan_dari_formulir_biasa_mengembalikan_pesan_sukses(): void
    {
        $s = $this->siapkan();

        $this->actingAs($s['anggota'])
            ->post(route('permintaan-dana.store'), $this->dataValid($s))
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Data berhasil disimpan.')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('permintaan_dana')->count());
    }

    public function test_bidang_pengaju_dan_status_dari_request_diabaikan(): void
    {
        $s          = $this->siapkan();
        $bidangLain = $this->buatBidang('Ekonomi');
        $lain       = $this->buatAnggota($bidangLain, 'anggota_lain010');

        $this->kirimJson($s['anggota'], $this->dataValid($s, [
            'id_bidang'         => $bidangLain,
            'diajukan_oleh'     => $lain->id_pengguna,
            'status'            => 'disetujui',
            'diverifikasi_oleh' => $lain->id_pengguna,
        ]))->assertCreated();

        $this->assertDatabaseHas('permintaan_dana', [
            'nomor_nota'    => 'NOTA-001',
            'id_bidang'     => $s['bidang'],
            'diajukan_oleh' => $s['anggota']->id_pengguna,
            'status'        => 'diajukan',
        ]);
        $this->assertNull(DB::table('permintaan_dana')->value('diverifikasi_oleh'));
    }

    // ---------- 2. Validasi kolom ----------

    public static function kolomWajib(): array
    {
        return [
            'kegiatan'   => ['id_kegiatan', 'Kegiatan wajib dipilih.'],
            'tanggal'    => ['tanggal', 'Tanggal wajib diisi.'],
            'nomor nota' => ['nomor_nota', 'Nomor nota wajib diisi.'],
            'nominal'    => ['nominal', 'Nominal wajib diisi.'],
            'peruntukan' => ['peruntukan', 'Peruntukan wajib diisi.'],
            'kategori'   => ['id_kategori_keuangan', 'Kategori wajib dipilih.'],
        ];
    }

    #[DataProvider('kolomWajib')]
    public function test_kolom_wajib_yang_kosong_ditolak(string $kolom, string $pesan): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s, [$kolom => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$kolom => $pesan]);

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    public static function nominalTidakSah(): array
    {
        return [
            'nol'          => [0, 'Nominal harus lebih dari 0.'],
            'negatif'      => [-5000, 'Nominal harus lebih dari 0.'],
            'bukan angka'  => ['abc', 'Nominal harus berupa angka.'],
            'tiga desimal' => ['100.123', 'Nominal maksimal 2 angka di belakang koma.'],
            'terlalu besar' => ['99999999999999.99', 'Nominal terlalu besar.'],
        ];
    }

    #[DataProvider('nominalTidakSah')]
    public function test_nominal_tidak_sah_ditolak(mixed $nominal, string $pesan): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s, ['nominal' => $nominal]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nominal' => $pesan]);

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    public function test_format_tanggal_tidak_sah_ditolak(): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s, ['tanggal' => '09-12-2026']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal' => 'Format tanggal tidak sah.']);
    }

    public function test_kategori_nonaktif_atau_jenis_pemasukan_ditolak(): void
    {
        $s = $this->siapkan();

        foreach ([$this->buatKategori('keluar', false), $this->buatKategori('masuk', true)] as $idKategori) {
            $this->kirimJson($s['anggota'], $this->dataValid($s, ['id_kategori_keuangan' => $idKategori]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['id_kategori_keuangan' => 'Kategori tidak tersedia.']);
        }

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    // ---------- 3. Nomor nota unik ----------

    public function test_nomor_nota_yang_sudah_dipakai_ditolak(): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();

        $this->kirimJson($s['anggota'], $this->dataValid($s))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_nota' => 'Nomor nota sudah digunakan.']);

        // Spasi di awal/akhir dipangkas dulu, jadi tetap dianggap sama.
        $this->kirimJson($s['anggota'], $this->dataValid($s, ['nomor_nota' => '  NOTA-001  ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_nota' => 'Nomor nota sudah digunakan.']);

        $this->assertSame(1, DB::table('permintaan_dana')->count());
    }

    public function test_nomor_nota_unik_berlaku_lintas_bidang(): void
    {
        $s1 = $this->siapkan('Pendidikan', 'anggota_satu010');
        $s2 = $this->siapkan('Ekonomi', 'anggota_dua010');

        $this->kirimJson($s1['anggota'], $this->dataValid($s1))->assertCreated();

        $this->kirimJson($s2['anggota'], $this->dataValid($s2))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_nota' => 'Nomor nota sudah digunakan.']);

        $this->assertSame(1, DB::table('permintaan_dana')->count());
    }

    // ---------- 4. Kegiatan bidang sendiri ----------

    public function test_kegiatan_bidang_lain_ditolak_403(): void
    {
        $s          = $this->siapkan();
        $bidangLain = $this->buatBidang('Ekonomi');
        $pemilik    = $this->buatAnggota($bidangLain, 'anggota_lain010');
        $programLain  = $this->buatProgram($bidangLain, $pemilik->id_pengguna);
        $kegiatanLain = $this->buatKegiatan($programLain, $pemilik->id_pengguna);

        $this->kirimJson($s['anggota'], $this->dataValid($s, ['id_kegiatan' => $kegiatanLain]))
            ->assertForbidden();

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    public function test_kegiatan_tidak_ada_atau_sudah_dihapus_ditolak(): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s, ['id_kegiatan' => 99999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan' => 'Kegiatan tidak tersedia.']);

        DB::table('kegiatan')->where('id_kegiatan', $s['kegiatan'])->update(['dihapus_pada' => now()]);

        $this->kirimJson($s['anggota'], $this->dataValid($s))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan' => 'Kegiatan tidak tersedia.']);

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    public function test_akun_tanpa_bidang_ditolak(): void
    {
        $s    = $this->siapkan();
        $akun = $this->buatAnggota(null, 'anggota_tanpa_bidang010');

        $this->kirimJson($akun, $this->dataValid($s))->assertForbidden();

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    // ---------- 5. Peran dan sesi ----------

    public static function peranYangDitolak(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penasihat'        => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Bendahara'        => ['Bendahara'],
            'Pimpinan Bidang'  => ['Pimpinan Bidang'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_anggota_bidang_ditolak(string $peran): void
    {
        $s    = $this->siapkan();
        $akun = $this->buatPengguna($peran, $s['bidang'], 'peran_lain010');

        $this->kirimJson($akun, $this->dataValid($s))->assertForbidden();

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $s = $this->siapkan();

        $this->post(route('permintaan-dana.store'), $this->dataValid($s))
            ->assertRedirect(route('login'));

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

    // ---------- 6. Log ----------

    public function test_pengajuan_tercatat_di_log_tanpa_data_sensitif(): void
    {
        Log::spy();

        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s, [
            'peruntukan' => 'Peruntukan rahasia internal.',
        ]))->assertCreated();

        $idPermintaan = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($s, $idPermintaan) {
                $json = json_encode($konteks);

                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'ajukan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($s['anggota']->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $idPermintaan
                    && (int) ($konteks['id_kegiatan'] ?? 0) === $s['kegiatan']
                    && (int) ($konteks['id_bidang'] ?? 0) === $s['bidang']
                    && ! str_contains($json, 'Peruntukan rahasia internal.')
                    && ! str_contains($json, 'Password123!')
                    && ! str_contains($json, $s['anggota']->nama_pengguna);
            })
            ->once();
    }

    public function test_percobaan_pada_kegiatan_bidang_lain_tercatat_di_log_warning(): void
    {
        Log::spy();

        $s          = $this->siapkan();
        $bidangLain = $this->buatBidang('Ekonomi');
        $pemilik    = $this->buatAnggota($bidangLain, 'anggota_lain010');
        $programLain  = $this->buatProgram($bidangLain, $pemilik->id_pengguna);
        $kegiatanLain = $this->buatKegiatan($programLain, $pemilik->id_pengguna);

        $this->kirimJson($s['anggota'], $this->dataValid($s, ['id_kegiatan' => $kegiatanLain]));

        Log::shouldHaveReceived('warning')
            ->withArgs(function ($pesan, $konteks = []) use ($s, $kegiatanLain) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'ajukan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'ditolak'
                    && ($konteks['alasan'] ?? null) === 'kegiatan_bidang_lain'
                    && ($konteks['pengguna'] ?? null) === LogKeamanan::idAnonim($s['anggota']->id_pengguna)
                    && (int) ($konteks['id_kegiatan'] ?? 0) === $kegiatanLain;
            })
            ->once();
    }


    // ---------- T-118: ubah permintaan dana ----------

    public function test_anggota_bidang_dapat_mengubah_permintaan_dana_milik_bidangnya(): void
    {
        $s = $this->siapkan();

        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();
        $id = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        $data = $this->dataValid($s, [
            'nomor_nota' => 'NOTA-UBAH-001',
            'nominal' => 2500000,
            'peruntukan' => 'Pembelian perlengkapan kegiatan.',
        ]);

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', $id), $data)
            ->assertOk()
            ->assertJson([
                'pesan' => 'Permintaan dana berhasil diubah.',
                'id_permintaan_dana' => $id,
            ]);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'nomor_nota' => 'NOTA-UBAH-001',
            'nominal' => 2500000,
            'peruntukan' => 'Pembelian perlengkapan kegiatan.',
            'status' => 'diajukan',
            'id_bidang' => $s['bidang'],
            'diajukan_oleh' => $s['anggota']->id_pengguna,
        ]);
    }

    public function test_permintaan_dana_dikembalikan_dapat_diubah(): void
    {
        $s = $this->siapkan();
        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();
        $id = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        DB::table('permintaan_dana')->where('id_permintaan_dana', $id)->update([
            'status' => 'dikembalikan',
        ]);

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', $id), $this->dataValid($s, [
                'nomor_nota' => 'NOTA-SETELAH-KEMBALI',
            ]))
            ->assertOk();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'status' => 'dikembalikan',
            'nomor_nota' => 'NOTA-SETELAH-KEMBALI',
        ]);
    }

    public function test_permintaan_dana_dengan_status_selain_diajukan_dan_dikembalikan_tidak_dapat_diubah(): void
    {
        $s = $this->siapkan();
        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();
        $id = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        DB::table('permintaan_dana')->where('id_permintaan_dana', $id)->update([
            'status' => 'disetujui',
        ]);

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', $id), $this->dataValid($s, [
                'nomor_nota' => 'NOTA-TIDAK-BOLEH',
            ]))
            ->assertStatus(409);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'nomor_nota' => 'NOTA-001',
            'status' => 'disetujui',
        ]);
    }

    public function test_anggota_bidang_tidak_dapat_mengubah_permintaan_bidang_lain(): void
    {
        $pemilik = $this->siapkan('Pendidikan', 'pemilik_bidang010');
        $pengubah = $this->siapkan('Ekonomi', 'pengubah_bidang010');

        $this->kirimJson($pemilik['anggota'], $this->dataValid($pemilik))->assertCreated();
        $id = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        $this->actingAs($pengubah['anggota'])
            ->putJson(route('permintaan-dana.update', $id), $this->dataValid($pengubah, [
                'nomor_nota' => 'NOTA-ILEGAL',
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'nomor_nota' => 'NOTA-001',
            'id_bidang' => $pemilik['bidang'],
        ]);
    }

    public function test_perubahan_permintaan_dana_mengabaikan_status_dan_identitas_dari_request(): void
    {
        $s = $this->siapkan();
        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();
        $id = (int) DB::table('permintaan_dana')->value('id_permintaan_dana');

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', $id), $this->dataValid($s, [
                'nomor_nota' => 'NOTA-AMAN',
                'id_bidang' => 99999,
                'diajukan_oleh' => 99999,
                'status' => 'disetujui',
                'diverifikasi_oleh' => 99999,
                'jumlah_dicairkan' => 1,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $id,
            'id_bidang' => $s['bidang'],
            'diajukan_oleh' => $s['anggota']->id_pengguna,
            'status' => 'diajukan',
            'nomor_nota' => 'NOTA-AMAN',
            'diverifikasi_oleh' => null,
            'jumlah_dicairkan' => null,
        ]);
    }

    public function test_nomor_nota_yang_sudah_dipakai_permintaan_lain_ditolak_saat_mengubah(): void
    {
        $s = $this->siapkan();
        $this->kirimJson($s['anggota'], $this->dataValid($s))->assertCreated();

        $dataKedua = $this->dataValid($s, ['nomor_nota' => 'NOTA-002']);
        $this->kirimJson($s['anggota'], $dataKedua)->assertCreated();

        $idKedua = (int) DB::table('permintaan_dana')
            ->where('nomor_nota', 'NOTA-002')
            ->value('id_permintaan_dana');

        $this->actingAs($s['anggota'])
            ->putJson(route('permintaan-dana.update', $idKedua), $this->dataValid($s))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_nota']);

        $this->assertDatabaseHas('permintaan_dana', [
            'id_permintaan_dana' => $idKedua,
            'nomor_nota' => 'NOTA-002',
        ]);
    }


    public function test_halaman_form_pengajuan_dana_menampilkan_kegiatan_program_disetujui(): void
    {
        $s = $this->siapkan();

        $this->actingAs($s['anggota'])
            ->get(route('permintaan-dana.create'))
            ->assertOk()
            ->assertViewIs('permintaan-dana.tambah')
            ->assertSee('Ajukan Permintaan Dana')
            ->assertSee('Workshop Manajemen Keuangan')
            ->assertSee('name="_token"', false);
    }

    public function test_pengajuan_dari_program_yang_belum_disetujui_ditolak(): void
    {
        $s = $this->siapkan();

        $idProgram = DB::table('kegiatan')
            ->where('id_kegiatan', $s['kegiatan'])
            ->value('id_program_kerja');

        DB::table('program_kerja')
            ->where('id_program_kerja', $idProgram)
            ->update(['status' => 'Diajukan']);

        $this->kirimJson($s['anggota'], $this->dataValid($s))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan']);

        $this->assertSame(0, DB::table('permintaan_dana')->count());
    }

}
