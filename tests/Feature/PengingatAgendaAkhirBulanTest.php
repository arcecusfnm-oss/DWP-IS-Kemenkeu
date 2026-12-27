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

    private function buatAgenda(string $tanggal): int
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

        return $idBidang;
    }

    private function buatPenerima(string $peran, string $username, ?int $idBidang): Pengguna
    {
        $waktu = ['created_at' => now(), 'updated_at' => now()];
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran] + $waktu, 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => "Pengguna {$username}",
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => $idBidang,
        ]);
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

    public static function jadwalPenerima(): array
    {
        return [
            'pengingat dua bulan' => ['2027-04-15', '2027-02-15', 'pengingat_2_bulan'],
            'pengingat satu bulan' => ['2027-03-15', '2027-02-15', 'pengingat_1_bulan'],
        ];
    }

    #[DataProvider('jadwalPenerima')]
    public function test_pengingat_agenda_dikirim_hanya_ke_penerima_yang_sesuai(
        string $tanggalAgenda,
        string $tanggalAcuan,
        string $jenis
    ): void {
        $idBidangAgenda = $this->buatAgenda($tanggalAgenda);

        // Admin sudah dibuat oleh helper buatAgenda().
        $adminId = Pengguna::where('nama_pengguna', 'uji_agenda')->value('id_pengguna');

        $sekretariat = $this->buatPenerima('Sekretariat', 'sekretariat_uji', null);
        $pimpinanBidang = $this->buatPenerima('Pimpinan Bidang', 'pimpinan_uji', $idBidangAgenda);
        $anggotaBidang = $this->buatPenerima('Anggota Bidang', 'anggota_uji', $idBidangAgenda);

        $idBidangLain = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Lain Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');

        $anggotaBidangLain = $this->buatPenerima('Anggota Bidang', 'anggota_lain_uji', $idBidangLain);
        $penasihat = $this->buatPenerima('Penasihat', 'penasihat_uji', $idBidangAgenda);

        $this->jalankan($tanggalAcuan);

        $penerimaYangDiharapkan = [
            $adminId,
            $sekretariat->id_pengguna,
            $pimpinanBidang->id_pengguna,
            $anggotaBidang->id_pengguna,
        ];

        $this->assertDatabaseCount('notifikasi', 4);

        foreach ($penerimaYangDiharapkan as $idPengguna) {
            $this->assertDatabaseHas('notifikasi', [
                'id_pengguna' => $idPengguna,
                'jenis' => $jenis,
                'tanggal_target' => $tanggalAgenda,
            ]);
        }

        foreach ([$anggotaBidangLain->id_pengguna, $penasihat->id_pengguna] as $idPengguna) {
            $this->assertDatabaseMissing('notifikasi', [
                'id_pengguna' => $idPengguna,
                'jenis' => $jenis,
                'tanggal_target' => $tanggalAgenda,
            ]);
        }
    }

    public function test_tidak_ada_pengingat_di_hari_sebelum_atau_sesudahnya(): void
    {
        $this->buatAgenda('2027-04-30');

        $this->jalankan('2027-02-27');
        $this->jalankan('2027-03-01');

        $this->assertDatabaseCount('notifikasi', 0);
    }
}