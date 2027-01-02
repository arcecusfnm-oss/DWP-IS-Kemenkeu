<?php

namespace Tests\Feature;

use Dotenv\Dotenv;
use Tests\TestCase;

/** T-041 (B-034): .env.example aman dipakai sebagai dasar konfigurasi produksi. */
class KonfigurasiProduksiTest extends TestCase
{
    private function contoh(): array
    {
        return Dotenv::parse(file_get_contents(base_path('.env.example')));
    }

    public function test_mode_produksi_tanpa_debug(): void
    {
        $env = $this->contoh();

        $this->assertSame('production', $env['APP_ENV']);
        $this->assertSame('false', $env['APP_DEBUG']);
        $this->assertNotSame('debug', $env['LOG_LEVEL']);
    }

    public function test_cookie_dan_masa_sesi_aman(): void
    {
        $env = $this->contoh();

        $this->assertSame('true', $env['SESSION_SECURE_COOKIE']);
        $this->assertSame('true', $env['SESSION_HTTP_ONLY']);
        $this->assertSame('30', $env['SESSION_LIFETIME']);
    }

    public function test_tidak_memuat_kata_sandi_atau_kunci(): void
    {
        $env = $this->contoh();

        foreach (['APP_KEY', 'DB_PASSWORD', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'REDIS_PASSWORD',
            'AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'SEED_ADMIN_PASSWORD', 'SEED_USER_PASSWORD'] as $nama) {
            $this->assertContains($env[$nama], ['', 'null'], "{$nama} harus kosong di .env.example.");
        }
    }
}
