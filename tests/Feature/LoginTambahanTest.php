<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTambahanTest extends TestCase
{
    use RefreshDatabase;

    private const IP_A = '203.0.113.10';
    private const IP_B = '198.51.100.20';

    private function buatPengguna(
        string $username = 'fahira',
        string $password = 'password123',
        string $status = 'aktif'
    ): Pengguna {
        $peran = Peran::firstOrCreate(
            ['nama_peran' => 'Admin']
        );

        $bidang = Bidang::firstOrCreate(
            ['nama_bidang' => 'Umum']
        );

        return Pengguna::create([
            'nama_lengkap' => 'Pengguna Uji ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make($password),
            'status' => $status,
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $peran->id_peran,
            'id_bidang' => $bidang->id_bidang,
        ]);
    }

    /**
     * Lakukan lima kali login gagal agar lockout aktif.
     */
    private function kunciAkun(string $username): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'username' => $username,
                'password' => 'salah123',
            ]);
        }
    }

    public function test_username_lebih_dari_50_karakter_ditolak(): void
    {
        $this->buatPengguna();

        $response = $this->from('/login')->post('/login', [
            'username' => str_repeat('a', 51),
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');

        $this->assertGuest();

        // Batas tepat 50 karakter lolos validasi (gagal pada kredensial, bukan panjang).
        $this->from('/login')->post('/login', [
            'username' => str_repeat('a', 50),
            'password' => 'password123',
        ])->assertSessionDoesntHaveErrors('username')
            ->assertSessionHasErrors('login');
    }

    public function test_password_lebih_dari_100_karakter_ditolak(): void
    {
        $this->buatPengguna();

        $response = $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => str_repeat('p', 101),
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('password');

        $this->assertGuest();

        // Batas tepat 100 karakter lolos validasi (gagal pada kredensial, bukan panjang).
        $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => str_repeat('p', 100),
        ])->assertSessionDoesntHaveErrors('password')
            ->assertSessionHasErrors('login');
    }

    public function test_variasi_huruf_besar_kecil_username_dihitung_dalam_satu_lockout(): void
    {
        $this->buatPengguna();

        $variasi = ['fahira', 'FAHIRA', 'Fahira', 'fAhIrA', 'FaHiRa'];

        foreach ($variasi as $indeks => $username) {
            $response = $this->from('/login')->post('/login', [
                'username' => $username,
                'password' => 'salah123',
            ]);

            if ($indeks < 4) {
                // Empat kegagalan pertama masih kredensial salah.
                $response->assertSessionHasErrors('login');
            } else {
                // Kegagalan kelima (huruf berbeda-beda) mengaktifkan lockout.
                $response->assertSessionHasErrors('throttle');
            }
        }

        // Password benar ditolak, baik dengan huruf kecil maupun huruf besar.
        foreach (['fahira', 'FAHIRA'] as $username) {
            $this->from('/login')->post('/login', [
                'username' => $username,
                'password' => 'password123',
            ])->assertStatus(429)
                ->assertHeader('Retry-After');
        }

        $this->assertGuest();
    }

    public function test_lockout_satu_username_tidak_mengunci_username_lain(): void
    {
        $this->buatPengguna('fahira');
        $this->buatPengguna('budi.santoso');

        $this->kunciAkun('fahira');

        // Username pertama terkunci.
        $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => 'password123',
        ])->assertStatus(429);

        // Username lain dari IP yang sama tidak ikut terkunci.
        $this->from('/login')->post('/login', [
            'username' => 'budi.santoso',
            'password' => 'salah123',
        ])->assertSessionHasErrors('login')
            ->assertSessionDoesntHaveErrors('throttle');

        $this->post('/login', [
            'username' => 'budi.santoso',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_lockout_dari_satu_ip_tidak_mengunci_ip_lain(): void
    {
        $this->buatPengguna();

        // Kunci kombinasi username + IP pertama.
        $this->withServerVariables(['REMOTE_ADDR' => self::IP_A]);
        $this->kunciAkun('fahira');

        $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => 'password123',
        ])->assertStatus(429)
            ->assertHeader('Retry-After');

        // Username yang sama dari IP kedua tidak terkunci.
        $this->withServerVariables(['REMOTE_ADDR' => self::IP_B]);

        $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => 'salah123',
        ])->assertSessionHasErrors('login')
            ->assertSessionDoesntHaveErrors('throttle');

        $this->post('/login', [
            'username' => 'fahira',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();

        // IP pertama tetap terkunci.
        $this->post('/logout')->assertRedirect('/login');

        $this->withServerVariables(['REMOTE_ADDR' => self::IP_A]);

        $this->from('/login')->post('/login', [
            'username' => 'fahira',
            'password' => 'password123',
        ])->assertStatus(429);

        $this->assertGuest();
    }
}