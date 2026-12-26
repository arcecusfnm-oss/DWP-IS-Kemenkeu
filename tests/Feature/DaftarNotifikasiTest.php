<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-009 (B-114): feature test halaman daftar notifikasi.
 */
class DaftarNotifikasiTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPengguna(string $peran = 'Admin'): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        $nama = 'ujidaftar_' . Str::lower(Str::random(8));

        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $nama,
            'nama_pengguna' => $nama,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => null,
        ]);
    }

    private function buatNotifikasi(Pengguna $penerima, string $judul): Notifikasi
    {
        $bidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Uji Notifikasi',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Pelaksanaan langsung',
            'tanggal_mulai' => '2037-01-01',
            'tanggal_selesai' => '2037-12-31',
            'tempat' => 'Aula Pengujian',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $penerima->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan Uji ' . Str::random(6),
            'tanggal_mulai' => '2037-03-10',
            'tanggal_selesai' => '2037-03-10',
            'deskripsi' => 'Deskripsi pengujian',
            'dibuat_oleh' => $penerima->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        return Notifikasi::create([
            'id_pengguna' => $penerima->id_pengguna,
            'id_kegiatan' => $kegiatan,
            'jenis' => 'pengingat_1_bulan',
            'tanggal_target' => '2037-03-10',
            'judul' => $judul,
            'pesan' => 'Pesan pengujian',
        ]);
    }

    private function tandaiDibaca(int $idNotifikasi): void
    {
        $this->patchJson(route('notifikasi.tandai-dibaca', $idNotifikasi))
            ->assertOk();
    }

    public function test_halaman_daftar_hanya_menampilkan_notifikasi_milik_pengguna_login(): void
    {
        $pengguna = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna();

        $belumDibaca = $this->buatNotifikasi($pengguna, 'Notifikasi Milik Saya Belum Dibaca');
        $sudahDibaca = $this->buatNotifikasi($pengguna, 'Notifikasi Milik Saya Sudah Dibaca');
        $milikOrangLain = $this->buatNotifikasi($penggunaLain, 'Notifikasi Rahasia Orang Lain');

        $this->actingAs($pengguna);
        $this->tandaiDibaca($sudahDibaca->id_notifikasi);

        $response = $this->get(route('notifikasi.halaman', ['status' => 'semua']))
            ->assertOk()
            ->assertViewHas('status', 'semua')
            ->assertViewHas('jumlahBelumDibaca', 1);

        $response->assertSee('Notifikasi Milik Saya Belum Dibaca');
        $response->assertSee('Notifikasi Milik Saya Sudah Dibaca');
        $response->assertDontSee('Notifikasi Rahasia Orang Lain');
    }

    public function test_filter_belum_dibaca_dan_sudah_dibaca_bekerja(): void
    {
        $pengguna = $this->buatPengguna();

        $belumDibaca = $this->buatNotifikasi($pengguna, 'Judul Notifikasi Belum Dibaca');
        $sudahDibaca = $this->buatNotifikasi($pengguna, 'Judul Notifikasi Sudah Dibaca');

        $this->actingAs($pengguna);
        $this->tandaiDibaca($sudahDibaca->id_notifikasi);

        $this->get(route('notifikasi.halaman', ['status' => 'belum-dibaca']))
            ->assertOk()
            ->assertViewHas('status', 'belum-dibaca')
            ->assertSee('Judul Notifikasi Belum Dibaca')
            ->assertDontSee('Judul Notifikasi Sudah Dibaca');

        $this->get(route('notifikasi.halaman', ['status' => 'sudah-dibaca']))
            ->assertOk()
            ->assertViewHas('status', 'sudah-dibaca')
            ->assertSee('Judul Notifikasi Sudah Dibaca')
            ->assertDontSee('Judul Notifikasi Belum Dibaca');
    }

    public function test_filter_status_invalid_kembali_ke_semua(): void
    {
        $pengguna = $this->buatPengguna();

        $this->buatNotifikasi($pengguna, 'Notifikasi Status Valid');
        $this->actingAs($pengguna);

        $this->get(route('notifikasi.halaman', ['status' => 'status-aneh']))
            ->assertOk()
            ->assertViewHas('status', 'semua')
            ->assertSee('Notifikasi Status Valid');
    }

    public function test_halaman_daftar_tidak_bisa_diakses_tanpa_sesi(): void
    {
        $this->get(route('notifikasi.halaman'))
            ->assertRedirect();
    }
}
