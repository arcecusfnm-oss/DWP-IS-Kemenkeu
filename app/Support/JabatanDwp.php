<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jabatan Ketua dan Wakil Ketua DWP yang dipegang akun.
 * Ketua DWP: akun berperan Ketua DWP. Wakil Ketua: akun berperan Penanggung Jawab.
 */
class JabatanDwp
{
    public const PERAN = [
        'ketua' => 'Ketua DWP',
        'wakil_ketua' => 'Penanggung Jawab',
    ];

    /**
     * Semua jabatan beserta pemegangnya. Akun yang sudah dihapus atau sudah ganti peran
     * tidak dihitung sebagai pemegang.
     */
    public static function daftar(): Collection
    {
        return DB::table('jabatan_dwp as j')
            ->leftJoin('pengguna as p', function ($join) {
                $join->on('p.id_pengguna', '=', 'j.id_pengguna')
                    ->whereNull('p.dihapus_pada');
            })
            ->leftJoin('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->orderBy('j.urutan')
            ->orderBy('j.id_jabatan')
            ->get([
                'j.id_jabatan', 'j.jenis', 'j.nama_jabatan',
                'p.id_pengguna', 'p.nama_lengkap', 'p.status', 'p.id_bidang', 'r.nama_peran',
            ])
            ->map(function ($j) {
                if (($j->nama_peran ?? null) !== (self::PERAN[$j->jenis] ?? null)) {
                    $j->id_pengguna = null;
                    $j->nama_lengkap = null;
                    $j->status = null;
                    $j->id_bidang = null;
                }

                return $j;
            });
    }

    public static function wakil(): Collection
    {
        return self::daftar()->where('jenis', 'wakil_ketua')->values();
    }

    public static function milik(int $idPengguna): ?object
    {
        return self::daftar()->first(fn ($j) => (int) $j->id_pengguna === $idPengguna);
    }

    /** Bidang yang dipegang akun pejabat (multi-bidang di pengguna_bidang). */
    public static function idBidang(object $jabatan): array
    {
        $daftar = DB::table('pengguna_bidang')
            ->where('id_pengguna', $jabatan->id_pengguna)
            ->pluck('id_bidang')
            ->all();

        return $daftar ?: array_filter([$jabatan->id_bidang]);
    }

    /**
     * Sesuaikan jabatan akun dengan perannya. Jabatan lama selalu dilepas dulu.
     */
    public static function tetapkan(int $idPengguna, ?string $peran, ?int $idJabatan = null): void
    {
        DB::table('jabatan_dwp')->where('id_pengguna', $idPengguna)
            ->update(['id_pengguna' => null, 'updated_at' => now()]);

        if ($peran === self::PERAN['ketua']) {
            $idJabatan = DB::table('jabatan_dwp')->where('jenis', 'ketua')->orderBy('urutan')->value('id_jabatan');
        } elseif ($peran !== self::PERAN['wakil_ketua']) {
            return;
        }

        if ($idJabatan) {
            DB::table('jabatan_dwp')->where('id_jabatan', $idJabatan)
                ->update(['id_pengguna' => $idPengguna, 'updated_at' => now()]);
        }
    }
}
