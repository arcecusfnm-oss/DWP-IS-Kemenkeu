<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Peran yang melihat seluruh bidang tetapi tidak mengubah apa pun:
 * Penasihat, Ketua DWP, dan Wakil Ketua (peran akun "Penanggung Jawab").
 */
class PeranPemantau
{
    public const PERAN = ['Penasihat', 'Ketua DWP', 'Penanggung Jawab'];

    /** Peran yang hak bacanya mengikuti Penasihat (dipakai middleware role). */
    public const IKUT_PENASIHAT = ['Ketua DWP', 'Penanggung Jawab'];

    public const WAKIL = 'Penanggung Jawab';

    public static function adalah(?string $namaPeran): bool
    {
        return in_array($namaPeran, self::PERAN, true);
    }

    /** Boleh membaca data semua bidang: Admin dan para pemantau. */
    public static function lihatSemua(?string $namaPeran): bool
    {
        return $namaPeran === 'Admin' || self::adalah($namaPeran);
    }

    /** Nama peran yang ditampilkan ke pengguna. */
    public static function label(?string $namaPeran): ?string
    {
        return $namaPeran === self::WAKIL ? 'Wakil Ketua' : $namaPeran;
    }

    /** Isi awal filter bidang untuk Wakil Ketua bila filter belum pernah dipilih. */
    public static function isiFilterAwal(Request $request, string $isian): void
    {
        if ($request->expectsJson() || $request->has($isian)) {
            return;
        }

        $bidang = self::bidangWakil($request->user());

        if ($bidang) {
            $request->merge([$isian => $bidang->id_bidang]);
        }
    }

    /** Bidang yang dipegang Wakil Ketua (yang pertama), untuk isi awal filter. Selain Wakil: null. */
    public static function bidangWakil($pengguna): ?object
    {
        if ($pengguna?->peran?->nama_peran !== self::WAKIL) {
            return null;
        }

        return DB::table('bidang')
            ->whereIn('id_bidang', DB::table('pengguna_bidang')
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->select('id_bidang'))
            ->orWhere('id_bidang', $pengguna->id_bidang)
            ->orderBy('nama_bidang')
            ->first(['id_bidang', 'nama_bidang']);
    }
}
