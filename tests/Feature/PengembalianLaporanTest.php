<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * B-074 T-104: feature test pengembalian laporan kegiatan (US-058).
 *
 * Yang dicek: sukses, status salah, non-Admin, dapat diubah.
 */
class PengembalianLaporanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $anggota;
    private int $idKegiatan;
    private int $idLaporan;

    // Sebelum tiap test: satu Admin, satu anggota, dan satu laporan Terkirim.
    protected function setUp(): void
    {
        parent::setUp();

        $idBidang = DB::table('bidang')->insertGetId(['nama_bidang' => 'Bidang Uji T104']);

        $this->admin = $this->buatPengguna('Admin', 'admin_kembali104', null);
        $this->anggota = $this->buatPengguna('Anggota Bidang', 'anggota_kembali104', $idBidang);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Uji',
            'tujuan'          => 'Tujuan',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'tempat'          => 'Aula',
            'anggaran'        => 1000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $this->anggota->id_pengguna,
        ], 'id_program_kerja');

        $this->idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Uji',
            'tanggal_mulai'    => '2026-11-10',
            'tanggal_selesai'  => '2026-11-12',
            'deskripsi'        => 'Deskripsi',
            'dibuat_oleh'      => $this->anggota->id_pengguna,
        ], 'id_kegiatan');

        $this->idLaporan = DB::table('laporan_kegiatan')->insertGetId([
            'id_kegiatan'        => $this->idKegiatan,
            'id_bidang'          => $idBidang,
            'judul_kegiatan'     => 'Judul Lama',
            'tanggal_kegiatan'   => '2026-11-10',
            'penjelasan_singkat' => 'Penjelasan lama.',
            'status'             => 'Terkirim',
            'dibuat_oleh'        => $this->anggota->id_pengguna,
        ], 'id_laporan_kegiatan');
    }

    // ---------- Fungsi bantu ----------

    private function buatPengguna(string $peran, string $username, ?int $idBidang): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $idBidang,
        ]);
    }

    private function kembalikan(Pengguna $pelaku)
    {
        return $this->actingAs($pelaku)->postJson(
            route('api.pemeriksaan-laporan.kembalikan', $this->idLaporan),
            ['catatan' => 'Mohon diperbaiki.']
        );
    }

    private function pastikanStatus(string $status): void
    {
        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'status'              => $status,
        ]);
    }

    // ---------- 1. Sukses ----------

    public function test_admin_berhasil_mengembalikan_laporan(): void
    {
        $this->kembalikan($this->admin)->assertOk();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'status'              => 'Dikembalikan',
            'catatan'             => 'Mohon diperbaiki.',
            'dikembalikan_oleh'   => $this->admin->id_pengguna,
        ]);
    }

    // ---------- 2. Status salah ----------

    public function test_status_selain_terkirim_tidak_bisa_dikembalikan(): void
    {
        foreach (['Draf', 'Dikembalikan', 'Diperiksa'] as $status) {
            DB::table('laporan_kegiatan')->update(['status' => $status]);

            $this->kembalikan($this->admin)->assertStatus(422);

            $this->pastikanStatus($status);
        }
    }

    // ---------- 3. Non-Admin ----------

    public function test_non_admin_tidak_bisa_mengembalikan_laporan(): void
    {
        $this->kembalikan($this->anggota)->assertForbidden();
        $this->pastikanStatus('Terkirim');

        foreach (['Pimpinan Bidang', 'Penasihat', 'Bendahara'] as $peran) {
            $pengguna = $this->buatPengguna($peran, 'nonadmin_' . strtolower(str_replace(' ', '_', $peran)), null);
            $this->kembalikan($pengguna)->assertForbidden();
            $this->pastikanStatus('Terkirim');
        }
    }

    // ---------- 4. Dapat diubah ----------

    public function test_laporan_yang_dikembalikan_dapat_diubah(): void
    {
        $this->kembalikan($this->admin)->assertOk();

        $this->actingAs($this->anggota)
            ->putJson(route('api.laporan-kegiatan.update', $this->idLaporan), [
                'id_kegiatan'        => $this->idKegiatan,
                'judul_kegiatan'     => 'Judul Revisi',
                'tanggal_kegiatan'   => '2026-11-11',
                'penjelasan_singkat' => 'Penjelasan revisi.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'judul_kegiatan'      => 'Judul Revisi',
            'status'              => 'Dikembalikan',
        ]);
    }

    public function test_laporan_yang_dikembalikan_dapat_diubah_lewat_halaman(): void
    {
        $this->kembalikan($this->admin)->assertOk();

        $this->actingAs($this->anggota)
            ->get(route('laporan-kegiatan.ubah', $this->idLaporan))
            ->assertOk()
            ->assertSee('Ubah Laporan Kegiatan')
            ->assertSee('Judul Lama');

        $this->actingAs($this->anggota)
            ->put(route('api.laporan-kegiatan.update', $this->idLaporan), [
                'id_kegiatan'        => $this->idKegiatan,
                'judul_kegiatan'     => 'Judul Revisi Form',
                'tanggal_kegiatan'   => '2026-11-11',
                'penjelasan_singkat' => 'Penjelasan revisi dari halaman.',
            ])
            ->assertRedirect(route('laporan-kegiatan.index'))
            ->assertSessionHas('sukses', 'Laporan berhasil diperbarui.');

        $this->assertDatabaseHas('laporan_kegiatan', [
            'id_laporan_kegiatan' => $this->idLaporan,
            'judul_kegiatan'      => 'Judul Revisi Form',
            'status'              => 'Dikembalikan',
        ]);
    }
}