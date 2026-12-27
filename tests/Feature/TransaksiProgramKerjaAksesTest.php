<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** B-104 (T-126): hak akses dan transaksi batal pada daftar transaksi program kerja. */
class TransaksiProgramKerjaAksesTest extends TestCase
{
    use RefreshDatabase;

    private function bidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId(['nama_bidang' => $nama], 'id_bidang');
    }

    private function akun(string $peran, ?int $idBidang = null): Pengguna
    {
        static $urut = 0;
        $urut++;

        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran], 'id_peran');

        return Pengguna::create([
            'nama_lengkap' => 'Uji Akses', 'nama_pengguna' => 'uji_akses_'.$urut,
            'kata_sandi_hash' => 'Password123!', 'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false, 'id_peran' => $idPeran, 'id_bidang' => $idBidang,
        ]);
    }

    private function program(): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang' => $this->bidang('Pendidikan'), 'nama_program' => 'Program Uji', 'tujuan' => 'Uji',
            'sasaran_peserta' => 'Anggota', 'metode' => 'Langsung', 'tempat' => 'Aula',
            'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-12-31', 'anggaran' => 1000,
            'status' => 'Disetujui', 'dibuat_oleh' => $this->akun('Admin')->id_pengguna,
        ], 'id_program_kerja');
    }

    private function transaksi(int $idProgram, string $status): int
    {
        $idRekening = DB::table('rekening')->value('id_rekening')
            ?? DB::table('rekening')->insertGetId(['nama_rekening' => 'Uji', 'jenis' => 'kas'], 'id_rekening');

        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal' => '2027-02-01', 'id_rekening' => $idRekening, 'jenis' => 'keluar',
            'keterangan' => 'Uji', 'nominal' => 1000, 'id_program_kerja' => $idProgram,
            'status_posting' => $status, 'dicatat_oleh' => $this->akun('Bendahara')->id_pengguna,
        ], 'id_transaksi_keuangan');
    }

    private function buka(Pengguna $akun, int $idProgram)
    {
        return $this->actingAs($akun)
            ->getJson(route('program-kerja.transaksi.index', ['idProgramKerja' => $idProgram]));
    }

    public static function peran(): array
    {
        return [
            'Bendahara' => ['Bendahara', null, 200],
            'Penasihat' => ['Penasihat', null, 200],
            'Admin' => ['Admin', null, 200],
            'Pimpinan bidang pemilik' => ['Pimpinan Bidang', 'Pendidikan', 200],
            'Anggota bidang pemilik' => ['Anggota Bidang', 'Pendidikan', 200],
            'Pimpinan bidang lain' => ['Pimpinan Bidang', 'Ekonomi', 403],
            'Anggota bidang lain' => ['Anggota Bidang', 'Ekonomi', 403],
            'Akun tanpa bidang' => ['Anggota Bidang', null, 403],
        ];
    }

    #[DataProvider('peran')]
    public function test_akses_sesuai_peran_dan_bidang(string $peran, ?string $bidang, int $status): void
    {
        $program = $this->program();

        $this->buka($this->akun($peran, $bidang ? $this->bidang($bidang) : null), $program)
            ->assertStatus($status);
    }

    public function test_transaksi_batal_tidak_tampil(): void
    {
        $program = $this->program();
        $aktif = $this->transaksi($program, 'belum_diposting');
        $terposting = $this->transaksi($program, 'diposting');
        $this->transaksi($program, 'batal');

        $respons = $this->buka($this->akun('Admin'), $program)->assertOk()->assertJsonPath('total', 2);

        $this->assertEqualsCanonicalizing(
            [$aktif, $terposting],
            array_column($respons->json('data'), 'id_transaksi_keuangan')
        );
    }
}