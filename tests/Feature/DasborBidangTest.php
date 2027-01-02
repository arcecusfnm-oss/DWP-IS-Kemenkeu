<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DasborBidangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatAkun(string $peran, Bidang $bidang, string $username): Pengguna
    {
        $p = Peran::firstOrCreate(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'           => 'Akun ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => Hash::make('password123'),
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $p->id_peran,
            'id_bidang'              => $bidang->id_bidang,
        ]);
    }

    private function buatProgram(Bidang $bidang, int $pembuat, string $nama, string $mulai, string $selesai, int $anggaran): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $bidang->id_bidang,
            'nama_program'    => $nama,
            'tujuan'          => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Tatap muka',
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'tempat'          => 'Aula Uji',
            'anggaran'        => $anggaran,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $pembuat,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    private function buatKegiatan(int $idProgram, int $pembuat, string $nama, string $mulai, string $selesai): void
    {
        DB::table('kegiatan')->insert([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => $nama,
            'tanggal_mulai'    => $mulai,
            'tanggal_selesai'  => $selesai,
            'deskripsi'        => 'Deskripsi uji',
            'dibuat_oleh'      => $pembuat,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('dasbor.bidang'))->assertRedirect(route('login'));
    }

    public function test_hanya_anggota_bidang_bisa_membuka_dasbor(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);

        $this->actingAs($this->buatAkun('Anggota Bidang', $bidang, 'anggota.uji'))
            ->get(route('dasbor.bidang'))
            ->assertOk()
            ->assertViewIs('anggota.dasbor');

        $this->actingAs($this->buatAkun('Pimpinan Bidang', $bidang, 'pimpinan.uji'))
            ->get(route('dasbor.bidang'))
            ->assertForbidden();
    }
    public function test_kartu_ringkasan_dan_status_dihitung_dari_bidang_sendiri(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);
        $lain   = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Lain']);
        $akun   = $this->buatAkun('Anggota Bidang', $bidang, 'pimpinan.uji');
        $akunLain = $this->buatAkun('Anggota Bidang', $lain, 'pimpinan.lain');

        $berjalan = $this->buatProgram($bidang, $akun->id_pengguna, 'Proker Berjalan', '2026-06-01', '2026-06-30', 1000000);
        $this->buatProgram($bidang, $akun->id_pengguna, 'Proker Akan Datang', '2026-09-01', '2026-09-30', 2000000);
        $selesai = $this->buatProgram($bidang, $akun->id_pengguna, 'Proker Selesai', '2026-02-01', '2026-02-28', 3000000);

        $this->buatKegiatan($berjalan, $akun->id_pengguna, 'Kegiatan Depan', '2026-06-20', '2026-06-21');
        $this->buatKegiatan($selesai, $akun->id_pengguna, 'Kegiatan Lewat', '2026-02-10', '2026-02-10');

        $programLain = $this->buatProgram($lain, $akunLain->id_pengguna, 'Proker Bidang Lain', '2026-06-01', '2026-06-30', 9000000);
        $this->buatKegiatan($programLain, $akunLain->id_pengguna, 'Kegiatan Bidang Lain', '2026-06-22', '2026-06-22');

        $this->actingAs($akun)
            ->get(route('dasbor.bidang'))
            ->assertOk()
            ->assertViewHas('totalProgram', 3)
            ->assertViewHas('totalBerjalan', 1)
            ->assertViewHas('persenBerjalan', 33)
            ->assertViewHas('totalKegiatan', 2)
            ->assertViewHas('totalAnggaran', 6000000.0)
            ->assertSee('Proker Berjalan')
            ->assertSee('Kegiatan Depan')
            // Kegiatan lewat kini tampil di "Kegiatan Terbaru" (B-120), bukan di daftar mendatang.
            ->assertViewHas('kegiatanMendatang', fn ($k) => $k->pluck('nama_kegiatan')->all() === ['Kegiatan Depan'])
            ->assertDontSee('Proker Bidang Lain')
            ->assertDontSee('Kegiatan Bidang Lain');
    }

    public function test_keadaan_kosong_menampilkan_pesan(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Kosong']);
        $akun   = $this->buatAkun('Anggota Bidang', $bidang, 'anggota.kosong');

        $this->actingAs($akun)
            ->get(route('dasbor.bidang'))
            ->assertOk()
            ->assertSee('Belum ada program kerja untuk tahun 2026')
            ->assertSee('Belum ada kegiatan mendatang');
    }

    public function test_tombol_ubah_dan_tambah_muncul_untuk_pengelola_program(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Bidang Uji']);
        $akun   = $this->buatAkun('Anggota Bidang', $bidang, 'pimpinan.uji');
        $this->buatProgram($bidang, $akun->id_pengguna, 'Proker A', '2026-06-01', '2026-06-30', 1000);

        $this->actingAs($akun)
            ->get(route('dasbor.bidang'))
            ->assertOk()
            ->assertSee('Ubah')
            ->assertSee('Tambah Program Kerja');
    }
}