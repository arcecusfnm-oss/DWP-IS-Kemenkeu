<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UbahProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->buatAkun('Admin', 'admin_uji');
    }

    private function buatAkun(string $peran, string $username): Pengguna
    {
        $p = Peran::firstOrCreate(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap'          => ucfirst(str_replace('_', ' ', $username)),
            'nama_pengguna'         => $username,
            'kata_sandi_hash'       => 'Rahasia#12345',
            'status'                => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'              => $p->id_peran,
            'id_bidang'             => null,
        ]);
    }

    private function buatAnggota(Pengguna $akun, array $ekstra = []): int
    {
        return DB::table('anggota')->insertGetId(array_merge([
            'id_pengguna'   => $akun->id_pengguna,
            'nama_lengkap'  => 'Ibu ' . $akun->nama_pengguna,
            'nomor_telepon' => '081234567890',
            'status'        => 'aktif',
            'dibuat_oleh'   => $this->admin->id_pengguna,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], $ekstra));
    }

    private function nilaiAnggota(int $id, string $kolom)
    {
        return DB::table('anggota')
            ->where('id_anggota', $id)
            ->value($kolom);
    }

    public function test_pengguna_dapat_mengubah_data_profil_sendiri(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'ubah_profil');
        $id = $this->buatAnggota($akun);

        $this->actingAs($akun)->put('/profil-saya', [
            'nama_suami'         => 'Budi Santoso',
            'nama_panggilan'     => 'Ani',
            'alamat_lengkap'     => 'Jl. Merdeka No. 10',
            'email'              => 'ani@example.test',
            'tingkat_pendidikan' => 'S1 (Sarjana)',
            'bidang_pendidikan'  => 'Akuntansi',
            'keahlian'           => 'Administrasi',
            'bidang_usaha'       => 'Katering',
            'bekerja'            => 'Ya',
            'instansi_kerja'     => 'Kantor Pusat',
        ])
            ->assertRedirect(route('profil-saya'))
            ->assertSessionHas('sukses');

        $this->assertSame('Budi Santoso', $this->nilaiAnggota($id, 'nama_suami'));
        $this->assertSame('Ny. Ani', $this->nilaiAnggota($id, 'nama_panggilan'));
        $this->assertSame('Jl. Merdeka No. 10', $this->nilaiAnggota($id, 'alamat_lengkap'));
        $this->assertSame('ani@example.test', $this->nilaiAnggota($id, 'email'));
        $this->assertSame('S1 (Sarjana)', $this->nilaiAnggota($id, 'tingkat_pendidikan'));
        $this->assertSame('Akuntansi', $this->nilaiAnggota($id, 'bidang_pendidikan'));
        $this->assertSame('Administrasi', $this->nilaiAnggota($id, 'keahlian'));
        $this->assertSame('Katering', $this->nilaiAnggota($id, 'bidang_usaha'));
        $this->assertSame('Ya', $this->nilaiAnggota($id, 'bekerja'));
        $this->assertSame('Kantor Pusat', $this->nilaiAnggota($id, 'instansi_kerja'));
    }

    public function test_nama_panggilan_dirapikan_dengan_awalan_ny(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'panggilan');
        $id = $this->buatAnggota($akun);

        $this->actingAs($akun)->put('/profil-saya', [
            'nama_panggilan' => '  nyonya   Siti  ',
        ])->assertRedirect(route('profil-saya'));

        $this->assertSame('Ny. Siti', $this->nilaiAnggota($id, 'nama_panggilan'));
    }

    public function test_tidak_bekerja_mengosongkan_instansi_kerja(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'tidak_bekerja');
        $id = $this->buatAnggota($akun, [
            'bekerja' => 'Ya',
            'instansi_kerja' => 'Instansi Lama',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'bekerja' => 'Tidak',
            'instansi_kerja' => 'Instansi Baru',
        ])->assertRedirect(route('profil-saya'));

        $this->assertSame('Tidak', $this->nilaiAnggota($id, 'bekerja'));
        $this->assertNull($this->nilaiAnggota($id, 'instansi_kerja'));
    }

    public function test_request_tidak_dapat_mengubah_identitas_dan_jabatan_yang_dilindungi(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'kolom_terlindungi');
        $id = $this->buatAnggota($akun, [
            'nama_lengkap'          => 'Ibu Nama Asli',
            'nomor_telepon'         => '081234567890',
            'jabatan_bidang'        => 'ketua',
            'posisi_kepengurusan'   => 'Bendahara',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'nama_lengkap'          => 'Nama Palsu',
            'nomor_telepon'         => '089999999999',
            'id_pengguna'           => $this->admin->id_pengguna,
            'id_anggota'            => 999999,
            'id_bidang'             => 999999,
            'jabatan_bidang'        => 'wakil_ketua',
            'posisi_kepengurusan'   => 'Ketua DWP',
            'status'                => 'nonaktif',
            'email'                 => 'baru@example.test',
        ])->assertRedirect(route('profil-saya'));

        $this->assertSame('Ibu Nama Asli', $this->nilaiAnggota($id, 'nama_lengkap'));
        $this->assertSame('081234567890', $this->nilaiAnggota($id, 'nomor_telepon'));
        $this->assertSame($akun->id_pengguna, $this->nilaiAnggota($id, 'id_pengguna'));
        $this->assertSame('aktif', $this->nilaiAnggota($id, 'status'));
        $this->assertNull($this->nilaiAnggota($id, 'id_bidang'));
        $this->assertSame('ketua', $this->nilaiAnggota($id, 'jabatan_bidang'));
        $this->assertSame('Bendahara', $this->nilaiAnggota($id, 'posisi_kepengurusan'));
        $this->assertSame('baru@example.test', $this->nilaiAnggota($id, 'email'));
    }

    private function fotoJpegPalsu(string $nama = 'foto.jpg', int $ukuranTambahan = 0): UploadedFile
    {
        $jpeg = base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAAB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAwE/EX//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAwE/EX//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAQ/EH//2Q=='
        );

        return UploadedFile::fake()->createWithContent(
            $nama,
            $jpeg . str_repeat(' ', $ukuranTambahan)
        );
    }

    public function test_upload_pdf_melalui_update_profil_ditolak_dan_data_tetap(): void
    {
        Storage::fake('local');

        $akun = $this->buatAkun('Anggota Bidang', 'pdf_ditolak');
        $id = $this->buatAnggota($akun, [
            'email' => 'lama@example.test',
            'nama_suami' => 'Nama Lama',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'baru@example.test',
            'nama_suami' => 'Nama Baru',
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('foto');

        $this->assertSame('lama@example.test', $this->nilaiAnggota($id, 'email'));
        $this->assertSame('Nama Lama', $this->nilaiAnggota($id, 'nama_suami'));
        $this->assertNull($this->nilaiAnggota($id, 'foto_path'));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_jpg_3000_kb_melalui_update_profil_ditolak_dan_data_tetap(): void
    {
        Storage::fake('local');

        $akun = $this->buatAkun('Anggota Bidang', 'jpg_besar');
        $id = $this->buatAnggota($akun, [
            'email' => 'lama@example.test',
            'nama_suami' => 'Nama Lama',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'baru@example.test',
            'nama_suami' => 'Nama Baru',
            'foto' => $this->fotoJpegPalsu('besar.jpg', 3000 * 1024),
        ])->assertSessionHasErrors('foto');

        $this->assertSame('lama@example.test', $this->nilaiAnggota($id, 'email'));
        $this->assertSame('Nama Lama', $this->nilaiAnggota($id, 'nama_suami'));
        $this->assertNull($this->nilaiAnggota($id, 'foto_path'));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_jpg_valid_melalui_update_profil_berhasil_disimpan(): void
    {
        Storage::fake('local');

        $akun = $this->buatAkun('Anggota Bidang', 'jpg_valid');
        $id = $this->buatAnggota($akun);

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'foto@example.test',
            'foto' => $this->fotoJpegPalsu('profil.jpg'),
        ])
            ->assertRedirect(route('profil-saya'))
            ->assertSessionHas('sukses');

        $path = $this->nilaiAnggota($id, 'foto_path');

        $this->assertNotNull($path);
        $this->assertNotSame('', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame('foto@example.test', $this->nilaiAnggota($id, 'email'));
    }

    public function test_request_hanya_mengubah_anggota_milik_pengguna_yang_login(): void
    {
        $saya = $this->buatAkun('Anggota Bidang', 'pemilik');
        $orangLain = $this->buatAkun('Anggota Bidang', 'orang_lain');

        $idSaya = $this->buatAnggota($saya, ['email' => 'saya@example.test']);
        $idOrangLain = $this->buatAnggota($orangLain, ['email' => 'lain@example.test']);

        $this->actingAs($saya)->put('/profil-saya', [
            'id_anggota' => $idOrangLain,
            'id_pengguna' => $orangLain->id_pengguna,
            'email' => 'email_baru@example.test',
        ])->assertRedirect(route('profil-saya'));

        $this->assertSame('email_baru@example.test', $this->nilaiAnggota($idSaya, 'email'));
        $this->assertSame('lain@example.test', $this->nilaiAnggota($idOrangLain, 'email'));
    }

    public function test_email_pendidikan_dan_input_teks_tidak_valid_ditolak(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'validasi');
        $id = $this->buatAnggota($akun, [
            'email' => 'lama@example.test',
            'nama_suami' => 'Nama Lama',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'bukan-email',
            'tingkat_pendidikan' => 'Pendidikan Tidak Valid',
        ])->assertSessionHasErrors([
            'email',
            'tingkat_pendidikan',
        ]);

        $this->actingAs($akun)->put('/profil-saya', [
            'nama_suami' => '<script>alert(1)</script>',
        ])->assertSessionHasErrors('nama_suami');

        $this->actingAs($akun)->put('/profil-saya', [
            'bekerja' => 'Mungkin',
        ])->assertSessionHasErrors('bekerja');

        $this->assertSame('lama@example.test', $this->nilaiAnggota($id, 'email'));
        $this->assertSame('Nama Lama', $this->nilaiAnggota($id, 'nama_suami'));
    }

    public function test_akun_tanpa_anggota_aktif_tidak_dapat_mengubah_profil(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'tanpa_anggota');

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'baru@example.test',
        ])
            ->assertRedirect()
            ->assertSessionHas('galat');
    }

    public function test_audit_log_hanya_mencatat_kolom_tanpa_nilai_pribadi(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'audit');
        $id = $this->buatAnggota($akun);

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($pesan, $data) use ($akun, $id) {
                return $pesan === 'Anggota mengubah profil sendiri'
                    && $data['pengguna_id'] === $akun->id_pengguna
                    && $data['anggota_id'] === $id
                    && in_array('email', $data['kolom_diubah'], true)
                    && isset($data['dicatat_pada'])
                    && ! array_key_exists('email', $data)
                    && ! array_key_exists('nilai_lama', $data)
                    && ! array_key_exists('nilai_baru', $data);
            });

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'pribadi@example.test',
        ])->assertRedirect(route('profil-saya'));
    }

    public function test_update_tanpa_perubahan_tidak_mencatat_audit_log(): void
    {
        $akun = $this->buatAkun('Anggota Bidang', 'tanpa_perubahan');
        $this->buatAnggota($akun, ['email' => 'sama@example.test']);

        Log::shouldReceive('info')->never();

        $this->actingAs($akun)->put('/profil-saya', [
            'email' => 'sama@example.test',
        ])->assertRedirect(route('profil-saya'));
    }

    public function test_pengguna_tanpa_login_diarahkan_ke_login(): void
    {
        $this->put('/profil-saya', [
            'email' => 'baru@example.test',
        ])->assertRedirect(route('login'));
    }
}
