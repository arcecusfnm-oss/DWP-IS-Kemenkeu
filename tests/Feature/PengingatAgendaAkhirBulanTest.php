<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-008 (B-114): pengingat agenda pada tanggal akhir bulan. */
class PengingatAgendaAkhirBulanTest extends TestCase
{
    use RefreshDatabase;

    private function buatAgenda(string $tanggal): void
    {
        $waktu = ['created_at' => now(), 'updated_at' => now()];
        $idPeran = DB::table('peran')->where('nama_peran', 'Admin')->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => 'Admin'] + $waktu, 'id_peran');

        $admin = Pengguna::create([
            'nama_lengkap' => 'Admin Uji', 'nama_pengguna' => 'uji_agenda',
            'kata_sandi_hash' => 'Password123!', 'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false, 'id_peran' => $idPeran,
        ]);
        $idBidang = DB::table('bidang')->insertGetId(['nama_bidang' => 'Bidang Uji'] + $waktu, 'id_bidang');
        $idProgram = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $idBidang, 'nama_program' => 'Program Uji', 'tujuan' => 'Uji',
            'sasaran_peserta' => 'Anggota', 'metode' => 'Langsung', 'tempat' => 'Aula',
            'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2028-12-31',
            'anggaran' => 1000, 'status' => 'Disetujui', 'dibuat_oleh' => $admin->id_pengguna,
        ] + $waktu, 'id_program_kerja');

        DB::table('kegiatan')->insert([
            'id_program_kerja' => $idProgram, 'nama_kegiatan' => 'Agenda Uji', 'deskripsi' => 'Uji',
            'tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal,
            'dibuat_oleh' => $admin->id_pengguna,
        ] + $waktu);
    }

    private function jalankan(string $acuan): void
    {
        $this->artisan('notifikasi:agenda-harian', ['--tanggal' => $acuan])->assertSuccessful();
    }

    public static function jadwal(): array
    {
        return [
            '30 April' => ['2027-04-30', '2027-02-28', 'pengingat_2_bulan'],
            '29 April' => ['2027-04-29', '2027-02-28', 'pengingat_2_bulan'],
            '31 Maret' => ['2027-03-31', '2027-02-28', 'pengingat_1_bulan'],
            'tahun kabisat' => ['2028-04-30', '2028-02-29', 'pengingat_2_bulan'],
            'tanggal biasa' => ['2027-04-15', '2027-02-15', 'pengingat_2_bulan'],
        ];
    }

    #[DataProvider('jadwal')]
    public function test_pengingat_dibuat_sekali_pada_tanggal_yang_tepat(string $agenda, string $acuan, string $jenis): void
    {
        $this->buatAgenda($agenda);

        $this->jalankan($acuan);
        $this->jalankan($acuan);

        $this->assertDatabaseCount('notifikasi', 1);
        $this->assertDatabaseHas('notifikasi', ['jenis' => $jenis, 'tanggal_target' => $agenda]);
    }

    public function test_tidak_ada_pengingat_di_hari_sebelum_atau_sesudahnya(): void
    {
        $this->buatAgenda('2027-04-30');

        $this->jalankan('2027-02-27');
        $this->jalankan('2027-03-01');

        $this->assertDatabaseCount('notifikasi', 0);
    }
}