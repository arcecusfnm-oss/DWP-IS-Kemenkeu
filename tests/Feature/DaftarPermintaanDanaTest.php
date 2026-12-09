<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-054 (B-064 / US-164): pengujian endpoint daftar permintaan dana seluruh bidang.
 * Skenario: Bendahara dan Penasihat melihat semua bidang, filter status, status tidak dikenal,
 *           urutan, paginasi, daftar kosong, peran lain/tanpa sesi, data akun tidak bocor.
 */
class DaftarPermintaanDanaTest extends TestCase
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

    /** Satu bidang lengkap: anggota pengaju, program, kegiatan, kategori. */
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
            'nomor_nota'           => 'NOTA-' . str_pad((string) $this->urutanNota, 4, '0', STR_PAD_LEFT),
            'nominal'              => 1000000,
            'peruntukan'           => 'Peruntukan uji.',
            'id_kategori_keuangan' => $s['kategori'],
            'status'               => 'diajukan',
            'created_at'           => now(),
            'updated_at'           => now(),
        ], $ubah), 'id_permintaan_dana');
    }

    private function bendahara(): Pengguna
    {
        // Bendahara tidak terikat bidang.
        return $this->buatPengguna('Bendahara', null, 'bendahara_uji054');
    }

    private function lihat(Pengguna $pelaku, array $query = [])
    {
        return $this->actingAs($pelaku)->getJson(route('permintaan-dana.index', $query));
    }

    private function nomorNota($res): array
    {
        return collect($res->json('data'))->pluck('nomor_nota')->all();
    }

    // ---------- 1. Akses dan isi ----------

    public function test_bendahara_melihat_permintaan_dana_seluruh_bidang(): void
    {
        $s1 = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $s2 = $this->siapkanBidang('Ekonomi', 'anggota_dua054');
        $this->buatPermintaan($s1, ['nomor_nota' => 'NOTA-PEND']);
        $this->buatPermintaan($s2, ['nomor_nota' => 'NOTA-EKON']);

        $res = $this->lihat($this->bendahara())
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('pesan', null);

        $this->assertEqualsCanonicalizing(['NOTA-PEND', 'NOTA-EKON'], $this->nomorNota($res));
        $this->assertEqualsCanonicalizing(
            ['Pendidikan', 'Ekonomi'],
            collect($res->json('data'))->pluck('nama_bidang')->all()
        );
    }

    public function test_penasihat_boleh_melihat_daftar_permintaan_dana(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s, ['nomor_nota' => 'NOTA-PEND']);

        $penasihat = $this->buatPengguna('Penasihat', null, 'penasihat_uji054');

        $this->lihat($penasihat)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nomor_nota', 'NOTA-PEND');
    }

    public function test_setiap_baris_memuat_kolom_yang_dibutuhkan(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s);

        $this->lihat($this->bendahara())
            ->assertOk()
            ->assertJsonStructure(['data' => [[
                'id_permintaan_dana', 'tanggal', 'nomor_nota', 'nominal', 'peruntukan', 'status',
                'id_bidang', 'nama_bidang', 'id_kegiatan', 'nama_kegiatan',
                'nama_pengaju', 'id_kategori_keuangan', 'nama_kategori',
            ]], 'total', 'halaman', 'status', 'daftarStatus', 'ringkasanStatus', 'pesan'])
            ->assertJsonPath('data.0.nama_pengaju', 'Nama anggota_satu054');
    }

    public function test_data_akun_pengaju_tidak_bocor_di_respons(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s);

        // Nama lengkap sengaja dibuat berbeda dari username supaya kebocoran username terdeteksi.
        DB::table('pengguna')
            ->where('id_pengguna', $s['anggota']->id_pengguna)
            ->update(['nama_lengkap' => 'Siti Aminah']);

        $res = $this->lihat($this->bendahara())
            ->assertOk()
            ->assertJsonPath('data.0.nama_pengaju', 'Siti Aminah');

        $baris = $res->json('data.0');
        $this->assertArrayNotHasKey('nama_pengguna', $baris);
        $this->assertArrayNotHasKey('kata_sandi_hash', $baris);
        $this->assertStringNotContainsString('anggota_satu054', $res->getContent());
        $this->assertStringNotContainsString('Password123!', $res->getContent());
    }

    // ---------- 2. Filter status ----------

    public function test_filter_status_hanya_menampilkan_status_yang_dipilih(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s, ['nomor_nota' => 'N-DIAJUKAN', 'status' => 'diajukan']);
        $this->buatPermintaan($s, ['nomor_nota' => 'N-DISETUJUI', 'status' => 'disetujui']);
        $this->buatPermintaan($s, ['nomor_nota' => 'N-DITOLAK', 'status' => 'ditolak']);

        $res = $this->lihat($this->bendahara(), ['status' => 'disetujui'])
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('status', 'disetujui');

        $this->assertSame(['N-DISETUJUI'], $this->nomorNota($res));
    }

    public function test_tanpa_filter_semua_status_tampil_dan_ringkasan_status_dihitung(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s, ['status' => 'diajukan']);
        $this->buatPermintaan($s, ['status' => 'diajukan']);
        $this->buatPermintaan($s, ['status' => 'dicairkan']);

        $this->lihat($this->bendahara())
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('status', null)
            ->assertJsonPath('ringkasanStatus.diajukan', 2)
            ->assertJsonPath('ringkasanStatus.dicairkan', 1)
            ->assertJsonPath('daftarStatus', [
                'diajukan', 'disetujui', 'ditolak', 'dicairkan', 'selesai', 'dibatalkan', 'dikembalikan',
            ]);
    }

    public function test_status_tidak_dikenal_ditolak_422(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s);

        $this->lihat($this->bendahara(), ['status' => 'sembarang'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'Status tidak dikenal.']);
    }

    public function test_filter_status_tanpa_hasil_mengembalikan_daftar_kosong(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s, ['status' => 'diajukan']);

        $this->lihat($this->bendahara(), ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Belum ada permintaan dana.');
    }

    // ---------- 3. Urutan, paginasi, kosong ----------

    public function test_daftar_diurutkan_dari_tanggal_terbaru(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s, ['nomor_nota' => 'N-LAMA', 'tanggal' => '2026-11-01']);
        $this->buatPermintaan($s, ['nomor_nota' => 'N-BARU', 'tanggal' => '2026-12-05']);
        $this->buatPermintaan($s, ['nomor_nota' => 'N-TENGAH', 'tanggal' => '2026-11-20']);

        $res = $this->lihat($this->bendahara())->assertOk();

        $this->assertSame(['N-BARU', 'N-TENGAH', 'N-LAMA'], $this->nomorNota($res));
    }

    public function test_daftar_dipaginasi_15_per_halaman(): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        for ($i = 0; $i < 16; $i++) {
            $this->buatPermintaan($s);
        }

        $bendahara = $this->bendahara();

        $halaman1 = $this->lihat($bendahara)->assertOk()->assertJsonPath('total', 16);
        $this->assertCount(15, $halaman1->json('data'));

        $halaman2 = $this->lihat($bendahara, ['page' => 2])->assertOk()->assertJsonPath('halaman', 2);
        $this->assertCount(1, $halaman2->json('data'));
    }

    public function test_belum_ada_permintaan_dana_menampilkan_pesan_kosong(): void
    {
        $this->lihat($this->bendahara())
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Belum ada permintaan dana.');
    }

    // ---------- 4. Peran dan sesi ----------

    public static function peranYangDitolak(): array
    {
        return [
            'Admin'            => ['Admin'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang'  => ['Pimpinan Bidang'],
            'Anggota Bidang'   => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_bendahara_dan_penasihat_ditolak(string $peran): void
    {
        $s = $this->siapkanBidang('Pendidikan', 'anggota_satu054');
        $this->buatPermintaan($s);

        $akun = $this->buatPengguna($peran, $s['bidang'], 'peran_lain054');

        $this->lihat($akun)->assertForbidden();
    }

    public function test_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('permintaan-dana.index'))->assertRedirect(route('login'));
    }
}