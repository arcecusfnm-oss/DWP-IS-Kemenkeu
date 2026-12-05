<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Database\Seeders\TemplatLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-136 (B-052): feature test templat laporan kegiatan.
 * Mencakup US-047 dan AC B-052 no. 1, 2, 3, 4, 5, 7.
 * AC no. 6 (ponsel 375 px) urusan tampilan, jadi dicek di uji manual.
 * AC no. 5 dicek lewat data (laporan lama tidak berubah) dan struktur
 * (laporan_kegiatan tidak punya kolom label_* yang merujuk templat).
 */
class TemplatLaporanTest extends TestCase
{
    use RefreshDatabase;

    private const URL_PUBLIK = '/template-laporan';
    private const URL_ADMIN = '/admin/template-laporan';
    private const URL_HALAMAN_ADMIN = '/admin/laporan-kegiatan';

    private const KOLOM_LABEL = [
        'label_judul_kegiatan',
        'label_tanggal_kegiatan',
        'label_penjelasan_singkat',
        'label_dokumentasi',
    ];

    // ===== helper =====

    private function buatPengguna(string $namaPeran, string $username, ?int $idBidang = null): Pengguna
    {
        $peran = Peran::firstOrCreate(['nama_peran' => $namaPeran]);

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Akun ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => 0,
            'id_peran' => $peran->id_peran,
            'id_bidang' => $idBidang,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::find($id);
    }

    private function buatBidang(string $nama): Bidang
    {
        return Bidang::create(['nama_bidang' => $nama]);
    }

    private function buatAdmin(string $username = 'admin.templat'): Pengguna
    {
        return $this->buatPengguna('Admin', $username, null);
    }

    /** Membuat templat langsung sebagai data fixture pengujian. */
    private function siapkanTemplat(): object
    {
        if (! $this->barisTemplat()) {
            DB::table('template_laporan')->insert([
                'label_judul_kegiatan' => 'Judul Kegiatan',
                'label_tanggal_kegiatan' => 'Tanggal Kegiatan',
                'label_penjelasan_singkat' => 'Penjelasan Singkat',
                'label_dokumentasi' => 'Dokumentasi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->barisTemplat();
    }

    private function barisTemplat(): ?object
    {
        return DB::table('template_laporan')->orderBy('id_template_laporan')->first();
    }

    /** Payload sama dengan nilai default seeder; override kolom yang mau diubah. */
    private function payload(array $ubah = []): array
    {
        return array_merge([
            'label_judul_kegiatan' => 'Judul Kegiatan',
            'label_tanggal_kegiatan' => 'Tanggal Kegiatan',
            'label_penjelasan_singkat' => 'Penjelasan Singkat',
            'label_dokumentasi' => 'Dokumentasi',
        ], $ubah);
    }

    private function buatProgramKerja(int $idBidang, int $dibuatOleh): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji',
            'tujuan' => 'Tujuan program uji',
            'sasaran_peserta' => 'Seluruh anggota',
            'metode' => 'Tatap muka',
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-06-30',
            'tempat' => 'Aula',
            'anggaran' => 1000000,
            'dibuat_oleh' => $dibuatOleh,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh): int
    {
        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Uji',
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-03-02',
            'deskripsi' => 'Deskripsi kegiatan',
            'dibuat_oleh' => $dibuatOleh,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    public static function semuaPeran(): array
    {
        return [
            'Admin' => ['Admin'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
            'Penasihat' => ['Penasihat'],
            'Sekretariat' => ['Sekretariat'],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> kolom, pesan wajib, pesan maks */
    public static function labelWajib(): array
    {
        return [
            'judul' => [
                'label_judul_kegiatan',
                'Kolom Judul Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
                'Label Judul Kegiatan maksimal 255 karakter',
            ],
            'tanggal' => [
                'label_tanggal_kegiatan',
                'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
                'Label Tanggal Kegiatan maksimal 255 karakter',
            ],
            'penjelasan' => [
                'label_penjelasan_singkat',
                'Label Penjelasan Singkat wajib diisi',
                'Label Penjelasan Singkat maksimal 255 karakter',
            ],
            'dokumentasi' => [
                'label_dokumentasi',
                'Label Dokumentasi wajib diisi',
                'Label Dokumentasi maksimal 255 karakter',
            ],
        ];
    }

    // ===== AC 1: empat kolom templat =====

    public function test_seeder_tidak_membuat_templat_otomatis(): void
    {
        $this->seed(TemplatLaporanSeeder::class);
        $this->seed(TemplatLaporanSeeder::class);

        $this->assertSame(0, DB::table('template_laporan')->count());
    }

    #[DataProvider('semuaPeran')]
    public function test_semua_peran_yang_login_dapat_melihat_empat_kolom_templat(string $namaPeran): void
    {
        $templat = $this->siapkanTemplat();
        $bidang = $this->buatBidang('Bidang lihat ' . $namaPeran);
        $akun = $this->buatPengguna($namaPeran, 'lihat.' . str_replace(' ', '.', strtolower($namaPeran)), $bidang->id_bidang);

        $this->actingAs($akun)
            ->getJson(self::URL_PUBLIK)
            ->assertOk()
            ->assertJsonPath('id_template_laporan', (int) $templat->id_template_laporan)
            ->assertJsonPath('label_judul_kegiatan', 'Judul Kegiatan')
            ->assertJsonPath('label_tanggal_kegiatan', 'Tanggal Kegiatan')
            ->assertJsonPath('label_penjelasan_singkat', 'Penjelasan Singkat')
            ->assertJsonPath('label_dokumentasi', 'Dokumentasi')
            ->assertJsonStructure(['diperbarui_pada']);
    }

    public function test_admin_dapat_melihat_templat_lewat_url_admin(): void
    {
        $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->getJson(self::URL_ADMIN)
            ->assertOk()
            ->assertJsonPath('label_judul_kegiatan', 'Judul Kegiatan')
            ->assertJsonPath('label_dokumentasi', 'Dokumentasi');
    }

    public function test_admin_dapat_membuka_halaman_daftar_templat(): void
    {
        $templat = $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->get(self::URL_HALAMAN_ADMIN)
            ->assertOk()
            ->assertSee('Kelola Templat Laporan')
            ->assertSee('Templat Laporan Global')
            ->assertSee('Judul Kegiatan')
            ->assertSee('Tanggal Kegiatan')
            ->assertSee('Penjelasan Singkat')
            ->assertSee('Dokumentasi')
            ->assertSee(route('admin.template-laporan.edit'));
    }

    public function test_admin_dapat_membuka_halaman_edit_templat(): void
    {
        $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->get(route('admin.template-laporan.edit'))
            ->assertOk()
            ->assertSee('Ubah Templat Laporan')
            ->assertSee('Konfigurasi Kolom Laporan');
    }

    public function test_admin_dapat_menambahkan_templat_pertama_kali(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.template-laporan.store'), $this->payload())
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHas('sukses', 'Templat laporan berhasil ditambahkan.');

        $templat = $this->barisTemplat();

        $this->assertNotNull($templat);
        $this->assertSame('Judul Kegiatan', $templat->label_judul_kegiatan);
        $this->assertSame('Tanggal Kegiatan', $templat->label_tanggal_kegiatan);
        $this->assertSame('Penjelasan Singkat', $templat->label_penjelasan_singkat);
        $this->assertSame('Dokumentasi', $templat->label_dokumentasi);
        $this->assertSame((int) $admin->id_pengguna, (int) $templat->diubah_oleh);
        $this->assertSame(1, DB::table('template_laporan')->count());
    }

    public function test_tambah_templat_dengan_validasi_gagal_kembali_ke_daftar(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.template-laporan.store'), $this->payload([
                'label_tanggal_kegiatan' => '',
            ]))
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHasErrors([
                'label_tanggal_kegiatan' => 'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
            ])
            ->assertSessionHas(
                'galat',
                'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan'
            );

        $this->assertSame(0, DB::table('template_laporan')->count());
    }

    public function test_tidak_dapat_menambahkan_templat_jika_sudah_tersedia(): void
    {
        $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->post(route('admin.template-laporan.store'), $this->payload())
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHas(
                'galat',
                'Templat laporan sudah tersedia. Silakan ubah templat yang ada.'
            );

        $this->assertSame(1, DB::table('template_laporan')->count());
    }

    public function test_non_admin_tidak_dapat_membuka_halaman_pengelolaan_templat(): void
    {
        $this->siapkanTemplat();
        $bidang = $this->buatBidang('Bidang akses templat');
        $akun = $this->buatPengguna('Sekretariat', 'sekretariat.akses.templat', $bidang->id_bidang);

        $this->actingAs($akun)
            ->get(self::URL_HALAMAN_ADMIN)
            ->assertForbidden();

        $this->get(route('admin.template-laporan.edit'))
            ->assertForbidden();
    }

    public function test_templat_belum_ada_menghasilkan_404_dengan_pesan_jelas(): void
    {
        $bidang = $this->buatBidang('Bidang tanpa templat');
        $akun = $this->buatPengguna('Anggota Bidang', 'tanpa.templat', $bidang->id_bidang);

        $this->actingAs($akun)
            ->getJson(self::URL_PUBLIK)
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Template laporan kegiatan belum tersedia.');
    }

    // ===== AC 2: satu templat untuk semua bidang =====

    public function test_perubahan_admin_berlaku_sama_untuk_seluruh_bidang(): void
    {
        $this->siapkanTemplat();
        $bidangA = $this->buatBidang('Bidang A');
        $bidangB = $this->buatBidang('Bidang B');
        $anggotaA = $this->buatPengguna('Anggota Bidang', 'anggota.a', $bidangA->id_bidang);
        $pimpinanB = $this->buatPengguna('Pimpinan Bidang', 'pimpinan.b', $bidangB->id_bidang);

        $this->actingAs($this->buatAdmin())
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Nama Kegiatan']))
            ->assertOk();

        foreach ([$anggotaA, $pimpinanB] as $akun) {
            $this->actingAs($akun)
                ->getJson(self::URL_PUBLIK)
                ->assertOk()
                ->assertJsonPath('label_judul_kegiatan', 'Nama Kegiatan');
        }
    }

    public function test_tidak_ada_templat_per_bidang(): void
    {
        $this->siapkanTemplat();

        $this->assertFalse(Schema::hasColumn('template_laporan', 'id_bidang'));

        $this->actingAs($this->buatAdmin())
            ->putJson(self::URL_ADMIN, $this->payload(['label_dokumentasi' => 'Foto Kegiatan']))
            ->assertOk();

        $this->assertSame(1, DB::table('template_laporan')->count());
    }

    // ===== ubah berhasil =====

    public function test_admin_dapat_mengubah_label_lewat_json(): void
    {
        $templat = $this->siapkanTemplat();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->putJson(self::URL_ADMIN, $this->payload([
                'label_judul_kegiatan' => 'Nama Kegiatan',
                'label_tanggal_kegiatan' => 'Waktu Pelaksanaan',
                'label_penjelasan_singkat' => 'Ringkasan',
                'label_dokumentasi' => 'Foto Kegiatan',
            ]))
            ->assertOk()
            ->assertJsonPath('pesan', 'Data berhasil disimpan.')
            ->assertJsonPath('id_template_laporan', (int) $templat->id_template_laporan)
            ->assertJsonPath('label_judul_kegiatan', 'Nama Kegiatan')
            ->assertJsonPath('label_tanggal_kegiatan', 'Waktu Pelaksanaan')
            ->assertJsonPath('label_penjelasan_singkat', 'Ringkasan')
            ->assertJsonPath('label_dokumentasi', 'Foto Kegiatan');

        $baru = $this->barisTemplat();
        $this->assertSame('Nama Kegiatan', $baru->label_judul_kegiatan);
        $this->assertSame('Waktu Pelaksanaan', $baru->label_tanggal_kegiatan);
        $this->assertSame('Ringkasan', $baru->label_penjelasan_singkat);
        $this->assertSame('Foto Kegiatan', $baru->label_dokumentasi);
        $this->assertSame((int) $admin->id_pengguna, (int) $baru->diubah_oleh);
        $this->assertSame(1, DB::table('template_laporan')->count());
    }

    public function test_ubah_lewat_form_biasa_redirect_kembali_dengan_pesan_sukses(): void
    {
        $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->from(self::URL_HALAMAN_ADMIN)
            ->put(self::URL_ADMIN, $this->payload(['label_dokumentasi' => 'Bukti Foto']))
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHas('sukses', 'Data berhasil disimpan.');

        $this->assertSame('Bukti Foto', $this->barisTemplat()->label_dokumentasi);
    }

    public function test_hanya_label_yang_bisa_diubah_field_lain_diabaikan(): void
    {
        $sebelum = $this->siapkanTemplat();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->putJson(self::URL_ADMIN, $this->payload([
                'label_judul_kegiatan' => 'Nama Kegiatan',
                'id_template_laporan' => 999,
                'diubah_oleh' => 999,
                'created_at' => '2000-01-01 00:00:00',
            ]))
            ->assertOk();

        $sesudah = $this->barisTemplat();

        $this->assertSame((int) $sebelum->id_template_laporan, (int) $sesudah->id_template_laporan);
        $this->assertSame((int) $admin->id_pengguna, (int) $sesudah->diubah_oleh);
        $this->assertSame($sebelum->created_at, $sesudah->created_at);
    }

    public function test_tanpa_perubahan_tidak_menulis_dan_tidak_mencatat_log(): void
    {
        $sebelum = $this->siapkanTemplat();
        Log::spy();

        $this->actingAs($this->buatAdmin())
            ->putJson(self::URL_ADMIN, $this->payload())
            ->assertOk()
            ->assertJsonPath('pesan', 'Tidak ada perubahan pada template laporan kegiatan.');

        $this->assertEquals($sebelum, $this->barisTemplat());
        Log::shouldNotHaveReceived('info');
    }

    public function test_ubah_templat_yang_tidak_ada_menghasilkan_404(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Nama Kegiatan']))
            ->assertNotFound()
            ->assertJsonPath('pesan', 'Template laporan kegiatan belum tersedia.');

        $this->actingAs($admin)
            ->from(self::URL_HALAMAN_ADMIN)
            ->put(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Nama Kegiatan']))
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHas('galat', 'Template laporan kegiatan belum tersedia.');
    }

    // ===== AC 3: kolom wajib tidak boleh dikosongkan =====

    #[DataProvider('labelWajib')]
    public function test_label_kosong_ditolak_dengan_pesan_jelas(string $kolom, string $pesanWajib): void
    {
        $sebelum = $this->siapkanTemplat();
        $this->actingAs($this->buatAdmin());

        foreach (['', '   ', null] as $nilai) {
            $this->putJson(self::URL_ADMIN, $this->payload([$kolom => $nilai]))
                ->assertStatus(422)
                ->assertJsonPath("errors.{$kolom}.0", $pesanWajib);
        }

        // Kolom dihapus sama sekali dari permintaan.
        $tanpaKolom = $this->payload();
        unset($tanpaKolom[$kolom]);

        $this->putJson(self::URL_ADMIN, $tanpaKolom)
            ->assertStatus(422)
            ->assertJsonPath("errors.{$kolom}.0", $pesanWajib);

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    public function test_label_kosong_lewat_form_biasa_kembali_dengan_galat_validasi(): void
    {
        $sebelum = $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->from(self::URL_HALAMAN_ADMIN)
            ->put(self::URL_ADMIN, $this->payload(['label_tanggal_kegiatan' => '']))
            ->assertRedirect(self::URL_HALAMAN_ADMIN)
            ->assertSessionHasErrors([
                'label_tanggal_kegiatan' => 'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
            ])
            ->assertSessionHas('galat', 'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan');

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    #[DataProvider('labelWajib')]
    public function test_label_lebih_dari_255_karakter_ditolak(string $kolom, string $pesanWajib, string $pesanMaks): void
    {
        $sebelum = $this->siapkanTemplat();
        $this->actingAs($this->buatAdmin());

        $this->putJson(self::URL_ADMIN, $this->payload([$kolom => str_repeat('a', 256)]))
            ->assertStatus(422)
            ->assertJsonPath("errors.{$kolom}.0", $pesanMaks);

        $this->assertEquals($sebelum, $this->barisTemplat());

        // Tepat 255 karakter masih diterima.
        $this->putJson(self::URL_ADMIN, $this->payload([$kolom => str_repeat('a', 255)]))
            ->assertOk();
    }

    public function test_label_bukan_teks_ditolak(): void
    {
        $sebelum = $this->siapkanTemplat();

        $this->actingAs($this->buatAdmin())
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => ['bukan', 'teks']]))
            ->assertStatus(422)
            ->assertJsonPath('errors.label_judul_kegiatan.0', 'Label Judul Kegiatan tidak valid');

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    // ===== AC 4: hanya Admin, ditolak di server, tercatat di log =====

    public function test_peran_selain_admin_tidak_dapat_mengubah_templat(): void
    {
        $sebelum = $this->siapkanTemplat();
        $bidang = $this->buatBidang('Bidang RBAC');

        foreach (['Pimpinan Bidang', 'Anggota Bidang', 'Penasihat', 'Sekretariat'] as $i => $namaPeran) {
            $akun = $this->buatPengguna($namaPeran, 'rbac.templat.' . $i, $bidang->id_bidang);

            $this->actingAs($akun)
                ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Dibajak ' . $i]))
                ->assertForbidden();

            $this->actingAs($akun)
                ->getJson(self::URL_ADMIN)
                ->assertForbidden();
        }

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $sebelum = $this->siapkanTemplat();

        $this->getJson(self::URL_PUBLIK)->assertUnauthorized();
        $this->getJson(self::URL_ADMIN)->assertUnauthorized();
        $this->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Tanpa Sesi']))->assertUnauthorized();

        $this->get(self::URL_PUBLIK)->assertRedirect(route('login'));
        $this->put(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Tanpa Sesi']))
            ->assertRedirect(route('login'));

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    public function test_perubahan_tercatat_di_log_tanpa_isi_label(): void
    {
        $templat = $this->siapkanTemplat();
        $admin = $this->buatAdmin('admin.log');
        Log::spy();

        $this->actingAs($admin)
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Judul Baru Rahasia']))
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use ($admin, $templat) {
                $json = json_encode($konteks);

                return $pesan === 'Template laporan kegiatan diubah'
                    && (int) $konteks['pengubah_id'] === (int) $admin->id_pengguna
                    && (int) $konteks['id_template'] === (int) $templat->id_template_laporan
                    && $konteks['kolom_berubah'] === ['label_judul_kegiatan']
                    && ! empty($konteks['dicatat_pada'])
                    && ! str_contains($json, 'Judul Baru Rahasia')
                    && ! str_contains($json, 'Rahasia123');
            })
            ->once();
    }

    public function test_log_mencatat_semua_kolom_yang_berubah_sesuai_urutan(): void
    {
        $this->siapkanTemplat();
        Log::spy();

        $this->actingAs($this->buatAdmin('admin.log.semua'))
            ->putJson(self::URL_ADMIN, [
                'label_judul_kegiatan' => 'A',
                'label_tanggal_kegiatan' => 'B',
                'label_penjelasan_singkat' => 'C',
                'label_dokumentasi' => 'D',
            ])
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(fn ($pesan, $konteks = []) => $konteks['kolom_berubah'] === self::KOLOM_LABEL)
            ->once();
    }

    public function test_permintaan_ditolak_tidak_dicatat_sebagai_perubahan(): void
    {
        $this->siapkanTemplat();
        $bidang = $this->buatBidang('Bidang log tolak');
        $pimpinan = $this->buatPengguna('Pimpinan Bidang', 'pimpinan.log.tolak', $bidang->id_bidang);
        $admin = $this->buatAdmin('admin.log.tolak');
        Log::spy();

        // Ditolak karena peran.
        $this->actingAs($pimpinan)
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Dibajak']))
            ->assertForbidden();

        // Ditolak karena validasi.
        $this->actingAs($admin)
            ->putJson(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => '']))
            ->assertStatus(422);

        Log::shouldNotHaveReceived('info');
    }

    // ===== AC 5: laporan lama tidak berubah =====

    public function test_laporan_yang_sudah_tersimpan_tidak_berubah_saat_templat_diubah(): void
    {
        $this->siapkanTemplat();
        $bidang = $this->buatBidang('Bidang laporan lama');
        $anggota = $this->buatPengguna('Anggota Bidang', 'anggota.laporan', $bidang->id_bidang);
        $idProgram = $this->buatProgramKerja($bidang->id_bidang, $anggota->id_pengguna);
        $idKegiatan = $this->buatKegiatan($idProgram, $anggota->id_pengguna);

        $idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan' => $idKegiatan,
            'id_bidang' => $bidang->id_bidang,
            'judul_kegiatan' => 'Judul laporan lama',
            'tanggal_kegiatan' => '2026-03-01',
            'penjelasan_singkat' => 'Penjelasan laporan lama',
            'status' => 'Terkirim',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_kegiatan');

        $sebelum = DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $idLaporan)->first();

        $this->actingAs($this->buatAdmin())
            ->putJson(self::URL_ADMIN, [
                'label_judul_kegiatan' => 'Nama Kegiatan Baru',
                'label_tanggal_kegiatan' => 'Waktu Baru',
                'label_penjelasan_singkat' => 'Ringkasan Baru',
                'label_dokumentasi' => 'Foto Baru',
            ])
            ->assertOk();

        $sesudah = DB::table('laporan_kegiatan')->where('id_laporan_kegiatan', $idLaporan)->first();

        $this->assertEquals($sebelum, $sesudah);
        $this->assertSame('Judul laporan lama', $sesudah->judul_kegiatan);
        $this->assertSame('Penjelasan laporan lama', $sesudah->penjelasan_singkat);
    }

    public function test_tabel_laporan_menyimpan_isian_sendiri_bukan_label_templat(): void
    {
        foreach (self::KOLOM_LABEL as $kolom) {
            $this->assertFalse(Schema::hasColumn('laporan_kegiatan', $kolom), "laporan_kegiatan tidak boleh punya kolom {$kolom}");
        }

        $this->assertFalse(Schema::hasColumn('laporan_kegiatan', 'id_template_laporan'));
    }

    // ===== CSRF (AC 7) =====

    /**
     * Laravel melewati verifikasi CSRF saat unit test. Lingkungan dipindah ke 'local'
     * hanya untuk uji ini supaya middleware CSRF aktif seperti di produksi.
     */
    private function aktifkanCsrf(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_ubah_tanpa_token_csrf_ditolak(): void
    {
        $sebelum = $this->siapkanTemplat();
        $admin = $this->buatAdmin();
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->put(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Tanpa Token']))
            ->assertStatus(419);

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    public function test_ubah_dengan_token_csrf_salah_ditolak(): void
    {
        $sebelum = $this->siapkanTemplat();
        $admin = $this->buatAdmin();
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-palsu')
            ->put(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Token Palsu']))
            ->assertStatus(419);

        $this->assertEquals($sebelum, $this->barisTemplat());
    }

    public function test_ubah_dengan_token_csrf_benar_diterima(): void
    {
        $this->siapkanTemplat();
        $admin = $this->buatAdmin();
        $this->aktifkanCsrf();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-asli'])
            ->withHeader('X-CSRF-TOKEN', 'token-asli')
            ->put(self::URL_ADMIN, $this->payload(['label_judul_kegiatan' => 'Token Benar']))
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Data berhasil disimpan.');

        $this->assertSame('Token Benar', $this->barisTemplat()->label_judul_kegiatan);
    }
}