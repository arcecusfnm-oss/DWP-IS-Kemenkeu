<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnggaranMataAnggaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_mata_anggaran_tersimpan_tampil_dan_divalidasi(): void
    {
        $idBidang = DB::table('bidang')->insertGetId(['nama_bidang' => 'Bidang Uji Anggaran']);
        $idPeran = DB::table('peran')->where('nama_peran', 'Bendahara')->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => 'Bendahara']);

        $bendahara = Pengguna::create([
            'nama_lengkap' => 'Bendahara Anggaran',
            'nama_pengguna' => 'bendahara_anggaran',
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);

        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang,
            'nama_program' => 'Program Uji',
            'tujuan' => 'Uji',
            'sasaran_peserta' => 'Anggota',
            'metode' => 'Luring',
            'tanggal_mulai' => '2027-01-10',
            'tanggal_selesai' => '2027-01-11',
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'Disetujui',
            'dibuat_oleh' => $bendahara->id_pengguna,
        ]);

        $idKategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Konsumsi Uji',
            'jenis' => 'keluar',
        ]);

        $data = [
            'id_bidang' => $idBidang,
            'id_program_kerja' => $idProgram,
            'nominal' => 500000,
            'id_kategori_keuangan' => $idKategori,
        ];

        $this->actingAs($bendahara)
            ->postJson(route('bendahara.anggaran-program-kerja.store'), $data)
            ->assertCreated()
            ->assertJsonPath('data.id_kategori_keuangan', $idKategori);

        $this->actingAs($bendahara)
            ->getJson(route('keuangan.anggaran-program-kerja.index'))
            ->assertOk()
            ->assertJsonPath('data.0.nama_kategori', 'Konsumsi Uji');

        $this->actingAs($bendahara)
            ->postJson(route('bendahara.anggaran-program-kerja.store'), ['id_kategori_keuangan' => 999999] + $data)
            ->assertJsonValidationErrors('id_kategori_keuangan');

        // Kategori dengan jenis pemasukan harus ditolak.
        $idKategoriMasuk = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Donasi Uji',
            'jenis' => 'masuk',
            'aktif' => true,
        ]);

        $this->actingAs($bendahara)
            ->postJson(
                route('bendahara.anggaran-program-kerja.store'),
                ['id_kategori_keuangan' => $idKategoriMasuk] + $data
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_kategori_keuangan');

        // Kategori yang tidak aktif harus ditolak.
        $idKategoriNonaktif = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Nonaktif Uji',
            'jenis' => 'keluar',
            'aktif' => false,
        ]);

        $this->actingAs($bendahara)
            ->postJson(
                route('bendahara.anggaran-program-kerja.store'),
                ['id_kategori_keuangan' => $idKategoriNonaktif] + $data
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_kategori_keuangan');
    }
}
