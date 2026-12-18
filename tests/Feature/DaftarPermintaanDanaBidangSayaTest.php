<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-051 (B-062): Pengujian daftar permintaan dana bidang saya.
 * Fokus: isolasi antar bidang, peran Pimpinan Bidang, kondisi kosong, dan akses tanpa sesi.
 */
class DaftarPermintaanDanaBidangSayaTest extends TestCase
{
    use DatabaseTransactions;

    // Route permintaan-dana.saya terbuka untuk Anggota Bidang dan Pimpinan Bidang.
    private const PERAN = 'Anggota Bidang';

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    /** Satu bidang lengkap: bidang, pengguna, program, kegiatan, kategori. */
    private function siapkanBidang(string $nama, string $peran = self::PERAN): array
    {
        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $username = 'uji51_' . Str::lower(Str::random(8));
        $pengguna = Pengguna::create([
            'nama_lengkap'           => 'Nama ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $this->buatPeran($peran),
            'id_bidang'              => $idBidang,
        ]);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => 'Program Pengujian',
            'tujuan'          => 'Tujuan uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat'          => 'Aula Kemenkeu',
            'anggaran'        => 5000000,
            'status'          => 'Disetujui',
            'dibuat_oleh'     => $pengguna->id_pengguna,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan'    => 'Kegiatan Pengujian',
            'tanggal_mulai'    => '2026-11-12',
            'tanggal_selesai'  => '2026-11-15',
            'deskripsi'        => 'Deskripsi uji.',
            'dibuat_oleh'      => $pengguna->id_pengguna,
            'created_at'       => now(),
            'updated_at'       => now(),
        ], 'id_kegiatan');

        $idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori ' . Str::random(6),
            'jenis'         => 'keluar',
            'aktif'         => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], 'id_kategori_keuangan');

        return [
            'bidang'   => $idBidang,
            'pengguna' => $pengguna,
            'kegiatan' => $idKegiatan,
            'kategori' => $idKategori,
        ];
    }

    private function buatPermintaan(array $s, string $nomorNota): void
    {
        DB::table('permintaan_dana')->insert([
            'id_bidang'            => $s['bidang'],
            'id_kegiatan'          => $s['kegiatan'],
            'diajukan_oleh'        => $s['pengguna']->id_pengguna,
            'tanggal'              => '2026-12-01',
            'nomor_nota'           => $nomorNota,
            'nominal'              => 1000000,
            'peruntukan'           => 'Peruntukan uji.',
            'id_kategori_keuangan' => $s['kategori'],
            'status'               => 'diajukan',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);
    }

    public function test_hanya_melihat_permintaan_dana_bidang_sendiri(): void
    {
        $a = $this->siapkanBidang('Bidang Isolasi A');
        $b = $this->siapkanBidang('Bidang Isolasi B');

        $notaA = 'NOTA-A-' . Str::random(6);
        $notaB = 'NOTA-B-' . Str::random(6);
        $this->buatPermintaan($a, $notaA);
        $this->buatPermintaan($b, $notaB);

        $json = $this->actingAs($a['pengguna'])
            ->getJson(route('permintaan-dana.saya'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->json('data');

        $this->assertSame([$notaA], collect($json)->pluck('nomor_nota')->all());
    }

    public function test_pimpinan_bidang_hanya_melihat_permintaan_dana_bidang_sendiri(): void
    {
        $a = $this->siapkanBidang('Bidang Pimpinan A', 'Pimpinan Bidang');
        $b = $this->siapkanBidang('Bidang Pimpinan B', 'Pimpinan Bidang');

        $notaA = 'NOTA-PA-' . Str::random(6);
        $notaB = 'NOTA-PB-' . Str::random(6);
        $this->buatPermintaan($a, $notaA);
        $this->buatPermintaan($b, $notaB);

        $json = $this->actingAs($a['pengguna'])
            ->getJson(route('permintaan-dana.saya'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->json('data');

        $this->assertSame([$notaA], collect($json)->pluck('nomor_nota')->all());
    }

    public function test_parameter_id_bidang_diabaikan(): void
    {
        $a = $this->siapkanBidang('Bidang Param A', 'Pimpinan Bidang');
        $b = $this->siapkanBidang('Bidang Param B', 'Anggota Bidang');

        $notaA = 'NOTA-A-' . Str::random(6);
        $notaB = 'NOTA-B-' . Str::random(6);
        $this->buatPermintaan($a, $notaA);
        $this->buatPermintaan($b, $notaB);

        $json = $this->actingAs($a['pengguna'])
            ->getJson(route('permintaan-dana.saya', ['id_bidang' => $b['bidang']]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->json('data');

        $nomorNota = collect($json)->pluck('nomor_nota')->all();

        $this->assertNotContains($notaB, $nomorNota);
        $this->assertSame([$notaA], $nomorNota);
    }

    public function test_bidang_tanpa_permintaan_menampilkan_daftar_kosong(): void
    {
        $s = $this->siapkanBidang('Bidang Kosong');

        $this->actingAs($s['pengguna'])
            ->getJson(route('permintaan-dana.saya'))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', [])
            ->assertJsonPath('pesan', 'Belum ada permintaan dana');

        $this->actingAs($s['pengguna'])
            ->get(route('permintaan-dana.saya'))
            ->assertOk();
    }

    public function test_tamu_tanpa_sesi_ditolak(): void
    {
        $this->getJson(route('permintaan-dana.saya'))
            ->assertUnauthorized();

        $this->get(route('permintaan-dana.saya'))
            ->assertRedirect(route('login'));
    }
}