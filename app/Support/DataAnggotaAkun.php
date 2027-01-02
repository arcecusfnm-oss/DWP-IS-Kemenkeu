<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Akun aktif yang terikat bidang (Anggota Bidang, Pimpinan Bidang, Bendahara) selalu punya
 * data anggota, supaya muncul di struktur organisasi, Kelola Anggota, dan kandidat ketua.
 * Data yang dibuat otomatis hanya berisi nama dan bidang; sisanya dilengkapi Admin atau pemiliknya.
 */
class DataAnggotaAkun
{
    public const PERAN = ['Anggota Bidang', 'Pimpinan Bidang', 'Bendahara'];

    /** Isian yang menandakan data anggota sudah pernah dilengkapi. */
    private const ISIAN = ['nomor_telepon', 'tanggal_lahir', 'alamat_lengkap', 'posisi_kepengurusan'];

    public static function pastikan(int $idPengguna, ?int $idPembuat): void
    {
        $akun = DB::table('pengguna as p')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('p.id_pengguna', $idPengguna)
            ->where('p.status', 'aktif')
            ->whereNull('p.dihapus_pada')
            ->first(['p.nama_lengkap', 'p.id_bidang', 'r.nama_peran']);

        // Akun yang pernah tertaut (termasuk ke data yang sudah dihapus) tidak dibuatkan lagi.
        if (! $idPembuat || ! $akun || ! $akun->id_bidang
            || ! in_array($akun->nama_peran, self::PERAN, true)
            || DB::table('anggota')->where('id_pengguna', $idPengguna)->exists()) {
            return;
        }

        // Data anggota bernama sama di bidang itu yang belum berakun disambungkan, bukan digandakan.
        $senama = DB::table('anggota')
            ->whereNull('id_pengguna')
            ->whereNull('dihapus_pada')
            ->where('id_bidang', $akun->id_bidang)
            ->get(['id_anggota', 'nama_lengkap'])
            ->filter(fn ($a) => self::kunciNama($a->nama_lengkap) === self::kunciNama($akun->nama_lengkap));

        if ($senama->count() > 1) {
            return; // tidak jelas yang mana, biarkan Admin yang memilih
        }

        if ($senama->count() === 1) {
            DB::table('anggota')->where('id_anggota', $senama->first()->id_anggota)
                ->update(['id_pengguna' => $idPengguna, 'updated_at' => now()]);

            return;
        }

        DB::table('anggota')->insert([
            'id_pengguna'  => $idPengguna,
            'nama_lengkap' => $akun->nama_lengkap,
            'id_bidang'    => $akun->id_bidang,
            'status'       => 'aktif',
            'dibuat_oleh'  => $idPembuat,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    /** Syarat "data anggota masih kosong" untuk query tabel anggota. */
    public static function syaratKosong($query): void
    {
        foreach (self::ISIAN as $kolom) {
            $query->whereNull('anggota.' . $kolom);
        }

        $query->whereNull('anggota.dihapus_pada');
    }

    /** id data anggota milik akun itu yang masih kosong, kalau ada. */
    public static function idKosong(int $idPengguna): ?int
    {
        $id = DB::table('anggota')
            ->where('anggota.id_pengguna', $idPengguna)
            ->where(fn ($q) => self::syaratKosong($q))
            ->value('anggota.id_anggota');

        return $id === null ? null : (int) $id;
    }

    private static function kunciNama(?string $nama): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $nama)));
    }
}
