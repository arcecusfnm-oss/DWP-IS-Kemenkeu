<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DaftarPermintaanDanaPimpinanBidangTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $nama]);
    }

    private function siapkanBidang(string $nama, string $peran): array
    {
        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama . ' ' . Str::random(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $username = 'uji_pimpinan_' . Str::lower(Str::random(8));

        $pengguna = Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->buatPeran($peran),
            'id_bidang' => $idBidang,
        ]);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Pengujian',
            'tujuan' => 'Tujuan uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 5000000,
            'dibuat_oleh' => $pengguna->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $idProgram,
            'nama_kegiatan' => 'Kegiatan Pengujian',
            'tanggal_mulai' => '2026-11-12',
            'tanggal_selesai' => '2026-11-15',
            'deskripsi' => 'Deskripsi uji.',
            'dibuat_oleh' => $pengguna->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori ' . Str::random(6),
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        return compact('idBidang', 'pengguna', 'idKegiatan', 'idKategori');
    }

    private function buatPermintaan(array $bidang, string $nomorNota): void
    {
        DB::table('permintaan_dana')->insert([
            'id_bidang' => $bidang['idBidang'],
            'id_kegiatan' => $bidang['idKegiatan'],
            'diajukan_oleh' => $bidang['pengguna']->id_pengguna,
            'tanggal' => '2026-12-01',
            'nomor_nota' => $nomorNota,
            'nominal' => 1000000,
            'peruntukan' => 'Peruntukan uji.',
            'id_kategori_keuangan' => $bidang['idKategori'],
            'status' => 'diajukan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_pimpinan_bidang_hanya_melihat_permintaan_bidangnya_sendiri(): void
    {
        $a = $this->siapkanBidang('Bidang Pimpinan A', 'Pimpinan Bidang');
        $b = $this->siapkanBidang('Bidang Pimpinan B', 'Anggota Bidang');

        $notaA = 'NOTA-PIMPINAN-A-' . Str::random(6);
        $notaB = 'NOTA-PIMPINAN-B-' . Str::random(6);

        $this->buatPermintaan($a, $notaA);
        $this->buatPermintaan($b, $notaB);

        $data = $this->actingAs($a['pengguna'])
            ->getJson(route('permintaan-dana.saya', ['id_bidang' => $b['idBidang']]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->json('data');

        $this->assertSame([$notaA], collect($data)->pluck('nomor_nota')->all());
    }
}
