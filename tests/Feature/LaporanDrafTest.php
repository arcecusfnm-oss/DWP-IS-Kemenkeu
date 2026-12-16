<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-080 T-039: feature test simpan laporan kegiatan sebagai draf (US-133).
 *
 * Tiga hal yang dicek:
 *  1. Draf yang belum lengkap tetap tersimpan.
 *  2. Draf tanpa kegiatan ditolak.
 *  3. Draf tidak terlihat oleh bidang lain (di semua endpoint laporan).
 *
 * Cara baca: tiap test = (1) siapkan data, (2) jalankan, (3) cek hasil.
 */
class LaporanDrafTest extends TestCase
{
    use RefreshDatabase;

    private const JUDUL_DRAF = 'Draf Rahasia Bidang A';

    private int $bidangA;
    private int $bidangB;
    private Pengguna $anggotaA;
    private Pengguna $anggotaB;
    private int $kegiatanA;

    // Jalan otomatis sebelum SETIAP test: siapkan 2 bidang, 2 anggota, 1 kegiatan milik bidang A
    protected function setUp(): void
    {
        parent::setUp();

        $this->bidangA = $this->buatBidang('Bidang Draf A');
        $this->bidangB = $this->buatBidang('Bidang Draf B');

        $this->anggotaA = $this->buatPengguna('Anggota Bidang', $this->bidangA, 'anggota_draf_a');
        $this->anggotaB = $this->buatPengguna('Anggota Bidang', $this->bidangB, 'anggota_draf_b');

        $program = $this->buatProgram($this->bidangA, $this->anggotaA->id_pengguna);
        $this->kegiatanA = $this->buatKegiatan($program, $this->anggotaA->id_pengguna);
    }

    // ---------- Fungsi bantu ----------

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

    private function buatPengguna(string $peran, int $idBidang, string $username): Pengguna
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

    // Program kerja berstatus Disetujui (syarat agar kegiatannya boleh dilaporkan)
    private function buatProgram(int $idBidang, int $dibuatOleh): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Pengujian',
            'tujuan'          => 'Tujuan program test',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Pelaksanaan langsung',
            'tanggal_mulai'   => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Tempat pengujian',
            'anggaran'        => 1000000,
            'keterangan'      => null,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $dibuatOleh,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');
    }

    private function buatKegiatan(int $idProgram, int $dibuatOleh): int
    {
        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Pengujian',
            'tanggal_mulai'    => '2026-11-01',
            'tanggal_selesai'  => '2026-11-30',
            'deskripsi'        => 'Deskripsi kegiatan test',
            'dibuat_oleh'      => $dibuatOleh,
            'dihapus_pada'     => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');
    }

    // Kirim form simpan laporan (sama seperti klik tombol Simpan Draf)
    private function simpan(Pengguna $pengguna, array $data)
    {
        return $this->actingAs($pengguna)
            ->postJson(route('api.laporan-kegiatan.store'), $data);
    }

    // Bikin satu draf milik bidang A, balikannya id laporan
    private function buatDrafBidangA(): int
    {
        return $this->simpan($this->anggotaA, [
            'id_kegiatan'        => $this->kegiatanA,
            'judul_kegiatan'     => self::JUDUL_DRAF,
            'tanggal_kegiatan'   => now()->toDateString(),
            'penjelasan_singkat' => 'Isi draf bidang A.',
        ])->assertCreated()->json('id_laporan_kegiatan');
    }

    // Ubah status laporan langsung di database (buat kontrol: yang Terkirim HARUS terlihat)
    private function setStatus(int $idLaporan, string $status): void
    {
        DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $idLaporan)
            ->update(['status' => $status]);
    }

    // ---------- 1. Draf tidak lengkap tersimpan ----------

    public function test_draf_hanya_berisi_judul_tetap_tersimpan(): void
    {
        // Hanya kegiatan + judul. Tanggal dan penjelasan sengaja tidak diisi.
        $respons = $this->simpan($this->anggotaA, [
            'id_kegiatan'    => $this->kegiatanA,
            'judul_kegiatan' => 'Baru judul saja',
        ]);

        $respons->assertCreated()->assertJsonPath('status', 'Draf');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $respons->json('id_laporan_kegiatan'),
            'id_bidang'           => $this->bidangA,
            'judul_kegiatan'      => 'Baru judul saja',
            'tanggal_kegiatan'    => null,
            'penjelasan_singkat'  => null,
            'status'              => 'Draf',
        ]);
    }

    public function test_draf_hanya_berisi_kegiatan_tetap_tersimpan(): void
    {
        $respons = $this->simpan($this->anggotaA, ['id_kegiatan' => $this->kegiatanA]);

        $respons->assertCreated()->assertJsonPath('status', 'Draf');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $respons->json('id_laporan_kegiatan'),
            'judul_kegiatan'      => null,
            'status'              => 'Draf',
        ]);
    }

    // ---------- 2. Tanpa kegiatan ditolak ----------

    public function test_draf_tanpa_kegiatan_ditolak(): void
    {
        // Kolom lain terisi lengkap, tapi id_kegiatan tidak dikirim sama sekali
        $this->simpan($this->anggotaA, [
            'judul_kegiatan'     => 'Tanpa kegiatan',
            'tanggal_kegiatan'   => now()->toDateString(),
            'penjelasan_singkat' => 'Tidak ada kegiatan yang dipilih.',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id_kegiatan.0', 'Pilih kegiatan terlebih dahulu');

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    public function test_draf_dengan_kegiatan_yang_tidak_ada_ditolak(): void
    {
        $this->simpan($this->anggotaA, ['id_kegiatan' => 999999, 'judul_kegiatan' => 'Kegiatan hantu'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kegiatan']);

        $this->assertDatabaseCount('laporan_kegiatan', 0);
    }

    // ---------- 3. Draf tidak terlihat bidang lain ----------

    public function test_draf_hanya_terlihat_di_daftar_bidang_sendiri(): void
    {
        $this->buatDrafBidangA();

        // Bidang A (pemilik): draf terlihat
        $this->actingAs($this->anggotaA)
            ->getJson(route('api.laporan-kegiatan.index'))
            ->assertOk()
            ->assertSee(self::JUDUL_DRAF);

        // Bidang B: daftar laporan bidangnya sendiri tidak memuat draf A
        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.index'))
            ->assertOk()
            ->assertDontSee(self::JUDUL_DRAF);
    }

    public function test_draf_tidak_muncul_di_laporan_bidang_lain(): void
    {
        $idLaporan = $this->buatDrafBidangA();

        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.bidang-lain'))
            ->assertOk()
            ->assertDontSee(self::JUDUL_DRAF);

        // Kontrol: setelah laporan dikirim (Terkirim), baru terlihat oleh bidang B
        $this->setStatus($idLaporan, 'Terkirim');

        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.bidang-lain'))
            ->assertOk()
            ->assertSee(self::JUDUL_DRAF);
    }

    public function test_draf_tidak_muncul_di_riwayat_bidang_lain(): void
    {
        $idLaporan = $this->buatDrafBidangA();
        $tahun = now()->year;

        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.riwayat', ['tahun' => $tahun]))
            ->assertOk()
            ->assertDontSee(self::JUDUL_DRAF);

        // Bidang pemilik tetap melihat drafnya di riwayat
        $this->actingAs($this->anggotaA)
            ->getJson(route('api.laporan-kegiatan.riwayat', ['tahun' => $tahun]))
            ->assertOk()
            ->assertSee(self::JUDUL_DRAF);

        // Kontrol: yang sudah Terkirim terlihat bidang lain
        $this->setStatus($idLaporan, 'Terkirim');

        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.riwayat', ['tahun' => $tahun]))
            ->assertOk()
            ->assertSee(self::JUDUL_DRAF);
    }

    public function test_draf_tidak_muncul_di_laporan_seluruh_bidang_penasihat_dan_admin(): void
    {
        $idLaporan = $this->buatDrafBidangA();

        $penasihat = $this->buatPengguna('Penasihat', $this->bidangB, 'penasihat_draf');
        $admin     = $this->buatPengguna('Admin', $this->bidangB, 'admin_draf');

        foreach ([$penasihat, $admin] as $akun) {
            // daftar seluruh bidang: tanpa draf
            $this->actingAs($akun)
                ->getJson(route('api.laporan-kegiatan.seluruh-bidang.index'))
                ->assertOk()
                ->assertDontSee(self::JUDUL_DRAF);

            // detail draf lewat jalur seluruh bidang: 404
            $this->actingAs($akun)
                ->getJson(route('api.laporan-kegiatan.seluruh-bidang.show', $idLaporan))
                ->assertNotFound();
        }

        // Kontrol: setelah Terkirim, Penasihat bisa lihat di daftar dan detail
        $this->setStatus($idLaporan, 'Terkirim');

        $this->actingAs($penasihat)
            ->getJson(route('api.laporan-kegiatan.seluruh-bidang.index'))
            ->assertOk()
            ->assertSee(self::JUDUL_DRAF);

        $this->actingAs($penasihat)
            ->getJson(route('api.laporan-kegiatan.seluruh-bidang.show', $idLaporan))
            ->assertOk();
    }

    public function test_bidang_lain_tidak_bisa_membuka_mengubah_atau_mengirim_draf(): void
    {
        $idLaporan = $this->buatDrafBidangA();

        // buka detail: 404
        $this->actingAs($this->anggotaB)
            ->getJson(route('api.laporan-kegiatan.show', $idLaporan))
            ->assertNotFound();

        // ubah: 404, isi draf tidak berubah
        $this->actingAs($this->anggotaB)
            ->putJson(route('api.laporan-kegiatan.update', $idLaporan), [
                'id_kegiatan'    => $this->kegiatanA,
                'judul_kegiatan' => 'Dibajak bidang B',
            ])
            ->assertNotFound();

        // kirim: 404, status tetap Draf
        $this->actingAs($this->anggotaB)
            ->postJson(route('api.laporan-kegiatan.kirim', $idLaporan))
            ->assertNotFound();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $idLaporan,
            'judul_kegiatan'      => self::JUDUL_DRAF,
            'status'              => 'Draf',
        ]);
    }
}