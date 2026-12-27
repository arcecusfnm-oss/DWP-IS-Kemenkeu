<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TautanTransaksiProgramKerjaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idBidang;
    private int $idRekening;
    private int $idProgramKerja;
    private int $idTransaksi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Pengujian',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idPeran = DB::table('peran')->insertGetId([
            'nama_peran' => 'Bendahara',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->bendahara = Pengguna::create([
            'nama_lengkap' => 'Bendahara Test',
            'nama_pengguna' => 'bendahara_test',
            'kata_sandi_hash' => bcrypt('password'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $this->idBidang,
        ]);

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Pengujian',
            'jenis' => 'bank',
            'aktif' => true,
        ]);

        $this->idProgramKerja = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->idBidang,
            'nama_program' => 'Program Pengujian',
            'tujuan' => 'Tujuan pengujian',
            'sasaran_peserta' => 'Peserta pengujian',
            'metode' => 'Tatap muka',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'tempat' => 'Jakarta',
            'anggaran' => 1000000,
            'status' => 'direncanakan',
            'dibuat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->idTransaksi = DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => now()->toDateString(),
            'id_rekening' => $this->idRekening,
            'jenis' => 'keluar',
            'keterangan' => 'Transaksi pengujian',
            'nominal' => 500000,
            'id_bidang' => $this->idBidang,
            'status_posting' => 'belum_diposting',
            'dicatat_oleh' => $this->bendahara->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_bendahara_dapat_menautkan_transaksi_ke_program_kerja(): void
    {
        $this->actingAs($this->bendahara)
            ->put(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => $this->idTransaksi,
            ]), [
                'id_program_kerja' => $this->idProgramKerja,
            ])
            ->assertSuccessful();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $this->idTransaksi,
            'id_program_kerja' => $this->idProgramKerja,
        ]);
    }

    public function test_bendahara_dapat_melepas_tautan_program_kerja(): void
    {
        DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $this->idTransaksi)
            ->update(['id_program_kerja' => $this->idProgramKerja]);

        $this->actingAs($this->bendahara)
            ->put(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => $this->idTransaksi,
            ]), [
                'id_program_kerja' => null,
            ])
            ->assertSuccessful();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $this->idTransaksi,
            'id_program_kerja' => null,
        ]);
    }

    public function test_transaksi_yang_sudah_diposting_tidak_dapat_ditautkan(): void
    {
        DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $this->idTransaksi)
            ->update(['status_posting' => 'diposting']);

        $this->actingAs($this->bendahara)
            ->put(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => $this->idTransaksi,
            ]), [
                'id_program_kerja' => $this->idProgramKerja,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $this->idTransaksi,
            'status_posting' => 'diposting',
            'id_program_kerja' => null,
        ]);
    }

    public function test_program_kerja_yang_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->bendahara)
            ->putJson(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => $this->idTransaksi,
            ]), [
                'id_program_kerja' => 999999,
            ])
            ->assertStatus(422);
    }

    public function test_transaksi_yang_tidak_ditemukan_menghasilkan_404(): void
    {
        $this->actingAs($this->bendahara)
            ->put(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => 999999,
            ]), [
                'id_program_kerja' => $this->idProgramKerja,
            ])
            ->assertNotFound();
    }

    public function test_role_selain_bendahara_ditolak(): void
    {
        $idPeranAdmin = DB::table('peran')->insertGetId([
            'nama_peran' => 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $admin = Pengguna::create([
            'nama_lengkap' => 'Admin Test',
            'nama_pengguna' => 'admin_test',
            'kata_sandi_hash' => bcrypt('password'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeranAdmin,
            'id_bidang' => $this->idBidang,
        ]);

        $this->actingAs($admin)
            ->put(route('keuangan.transaksi.tautkan-program-kerja', [
                'idTransaksi' => $this->idTransaksi,
            ]), [
                'id_program_kerja' => $this->idProgramKerja,
            ])
            ->assertForbidden();
    }
}
