<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

/** Data uji bersama untuk test perbaikan revisi Januari 2027. */
trait BuatDataUji
{
    private function bidang(string $nama): int
    {
        return (int) (DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId(['nama_bidang' => $nama], 'id_bidang'));
    }

    private function akun(string $peran, ?int $idBidang = null, ?string $nama = null): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran], 'id_peran');
        $kunci = 'u' . uniqid();

        return Pengguna::create([
            'nama_lengkap'           => $nama ?? 'Akun ' . $kunci,
            'nama_pengguna'          => $kunci,
            'kata_sandi_hash'        => 'UjiKataSandi1!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $idBidang,
        ]);
    }

    private function program(int $idBidang, int $idPembuat, string $nama, string $status = 'Diajukan', bool $dihapus = false): int
    {
        return DB::table('program_kerja')->insertGetId([
            'id_bidang'       => $idBidang,
            'nama_program'    => $nama,
            'tujuan'          => 'Tujuan uji',
            'sasaran_peserta' => 'Anggota',
            'metode'          => 'Workshop',
            'tanggal_mulai'   => '2031-01-10',
            'tanggal_selesai' => '2031-01-12',
            'tempat'          => 'Kantor',
            'anggaran'        => 1000000,
            'status'          => $status,
            'dibuat_oleh'     => $idPembuat,
            'dihapus_pada'    => $dihapus ? now() : null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], 'id_program_kerja');
    }
}
