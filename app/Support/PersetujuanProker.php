<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Persetujuan program kerja berjenjang. Tiap tahap dicatat Admin; status baru menjadi
 * Disetujui setelah tahap terakhir. Program yang direvisi diulang dari tahap pertama.
 * Revisi, penolakan, dan tanggapan Ketua Bidang disimpan sebagai riwayat.
 */
class PersetujuanProker
{
    /** Urutan tahap, dari bidang ke pucuk. Ubah di sini kalau urutannya berbeda. */
    public const TAHAP = [1 => 'Verifikasi Admin', 2 => 'Ketua Bidang', 3 => 'Wakil Ketua', 4 => 'Ketua DWP'];

    public const TABEL = 'persetujuan_program_kerja';

    public const RIWAYAT = 'riwayat_persetujuan_program_kerja';

    public static function jumlah(int $idProgram): int
    {
        return DB::table(self::TABEL)->where('id_program_kerja', $idProgram)->count();
    }

    /** Tahap yang sedang ditunggu. */
    public static function tahapBerikut(int $jumlah): int
    {
        return min($jumlah + 1, count(self::TAHAP));
    }

    public static function ulang(int $idProgram): void
    {
        DB::table(self::TABEL)->where('id_program_kerja', $idProgram)->delete();
    }

    /** Simpan satu catatan: jenis 'revisi', 'tolak', atau 'tanggapan'. */
    public static function catat(int $idProgram, string $jenis, ?int $tahap, string $catatan, int $idPengguna): void
    {
        DB::table(self::RIWAYAT)->insert([
            'id_program_kerja' => $idProgram,
            'jenis'            => $jenis,
            'tahap'            => $tahap,
            'catatan'          => $catatan,
            'dibuat_oleh'      => $idPengguna,
            'dibuat_pada'      => now(),
        ]);
    }

    /** Subquery jumlah tahap yang sudah tercatat, untuk daftar program kerja. */
    public static function hitung()
    {
        return DB::table(self::TABEL)
            ->selectRaw('COUNT(*)')
            ->whereColumn(self::TABEL . '.id_program_kerja', 'program_kerja.id_program_kerja');
    }

    /** "1 dari 4 disetujui, menunggu Ketua Bidang" */
    public static function keterangan(int $jumlah): string
    {
        $total = count(self::TAHAP);
        $jumlah = min($jumlah, $total - 1);

        return "{$jumlah} dari {$total} disetujui, menunggu " . self::TAHAP[$jumlah + 1];
    }
}
