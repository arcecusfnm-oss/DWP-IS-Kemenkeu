<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-020 (B-116, US-014): feature test tandai notifikasi sudah dibaca.
 */
class TandaiNotifikasiDibacaTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran, ?int $idBidang = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);
        $nama = 'ujibaca_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
    }

    private function buatKegiatan(Pengguna $pembuat): int
    {
        $bidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Notifikasi ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Notifikasi',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => '2037-01-01',
            'tanggal_selesai' => '2037-12-31',
            'tempat' => 'Aula Pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $pembuat->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        return DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan ' . Str::random(6),
            'tanggal_mulai' => '2037-03-10',
            'tanggal_selesai' => '2037-03-10',
            'deskripsi' => 'Deskripsi pengujian',
            'dibuat_oleh' => $pembuat->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function buatNotifikasi(Pengguna $penerima): Notifikasi
    {
        return Notifikasi::create([
            'id_pengguna' => $penerima->id_pengguna,
            'id_kegiatan' => $this->buatKegiatan($penerima),
            'jenis' => 'pengingat_1_bulan',
            'tanggal_target' => '2037-03-10',
            'judul' => 'Pengingat Pengujian',
            'pesan' => 'Pesan pengujian',
        ]);
    }

    private function tandai(int $idNotifikasi)
    {
        return $this->patchJson(route('notifikasi.tandai-dibaca', $idNotifikasi));
    }

    private function daftarId(string $status): array
    {
        $data = $this->getJson(route('notifikasi.index', ['status' => $status]))
            ->assertOk()
            ->json('data');

        return array_column($data, 'id_notifikasi');
    }

    private function jumlahBelumDibaca(): int
    {
        return $this->getJson(route('notifikasi.unread-count'))
            ->assertOk()
            ->json('jumlah_belum_dibaca');
    }

    public function test_notifikasi_berpindah_ke_daftar_sudah_dibaca(): void
    {
        $pengguna = $this->buatPengguna('Admin');
        $id = $this->buatNotifikasi($pengguna)->id_notifikasi;
        $this->actingAs($pengguna);

        $this->assertContains($id, $this->daftarId('belum-dibaca'));
        $this->assertNotContains($id, $this->daftarId('sudah-dibaca'));

        $this->tandai($id)->assertOk();

        $this->assertNotContains($id, $this->daftarId('belum-dibaca'));
        $this->assertContains($id, $this->daftarId('sudah-dibaca'));
    }

    public function test_jumlah_belum_dibaca_berkurang_satu(): void
    {
        $pengguna = $this->buatPengguna('Admin');
        $pertama = $this->buatNotifikasi($pengguna);
        $this->buatNotifikasi($pengguna);
        $this->actingAs($pengguna);

        $this->assertSame(2, $this->jumlahBelumDibaca());

        $this->tandai($pertama->id_notifikasi)->assertOk();

        $this->assertSame(1, $this->jumlahBelumDibaca());
    }

    public function test_menandai_ulang_tidak_mengurangi_jumlah_dan_waktu_baca_tetap(): void
    {
        $pengguna = $this->buatPengguna('Admin');
        $notif = $this->buatNotifikasi($pengguna);
        $this->buatNotifikasi($pengguna);
        $this->actingAs($pengguna);

        $this->tandai($notif->id_notifikasi)->assertOk();
        $dibacaPertama = $notif->fresh()->dibaca_pada;

        $this->travel(5)->minutes();
        $this->tandai($notif->id_notifikasi)->assertOk();

        $this->assertTrue($dibacaPertama->equalTo($notif->fresh()->dibaca_pada));
        $this->assertSame(1, $this->jumlahBelumDibaca());
    }

    public function test_notifikasi_milik_orang_lain_ditolak_dengan_403(): void
    {
        $notif = $this->buatNotifikasi($this->buatPengguna('Admin'));

        $this->actingAs($this->buatPengguna('Admin'));
        $this->tandai($notif->id_notifikasi)->assertForbidden();

        $this->assertNull($notif->fresh()->dibaca_pada);
    }

    public function test_id_yang_tidak_ada_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Admin'));

        $this->tandai(999999999)->assertNotFound();
    }

    public function test_tanpa_sesi_ditolak(): void
    {
        $notif = $this->buatNotifikasi($this->buatPengguna('Admin'));

        $this->tandai($notif->id_notifikasi)->assertUnauthorized();

        $this->assertNull($notif->fresh()->dibaca_pada);
    }
}