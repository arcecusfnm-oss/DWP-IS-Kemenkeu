<?php

namespace App\Support;

use App\Models\Peran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Akun aktif berperan Pimpinan Bidang otomatis menjadi Ketua Bidang, dan sebaliknya:
 * anggota yang ditetapkan sebagai ketua akunnya menjadi Pimpinan Bidang.
 * Bidang tanpa akun Pimpinan tetap memakai penetapan manual (anggota.jabatan_bidang).
 */
class KetuaBidang
{
    /** Akun Pimpinan Bidang aktif, dikunci per id_bidang. */
    public static function akun(): Collection
    {
        return DB::table('pengguna as p')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('r.nama_peran', 'Pimpinan Bidang')
            ->where('p.status', 'aktif')
            ->whereNull('p.dihapus_pada')
            ->whereNotNull('p.id_bidang')
            ->get(['p.id_pengguna', 'p.id_bidang', 'p.nama_lengkap'])
            ->keyBy('id_bidang');
    }

    public static function dari(int $idBidang): ?object
    {
        return self::akun()->get($idBidang);
    }

    /**
     * Samakan peran akun dengan ketua yang baru ditetapkan: Pimpinan lama di bidang itu kembali
     * menjadi Anggota Bidang, dan akun ketua baru (kalau Anggota Bidang) menjadi Pimpinan Bidang.
     * Peran lain (misalnya Admin) tidak diubah.
     *
     * @return array<int, array{id_pengguna: int, peran_lama: string, peran_baru: string}>
     */
    public static function sesuaikanAkun(int $idBidang, ?int $idPenggunaKetua): array
    {
        $berubah = [];
        $idAnggotaBidang = Peran::firstOrCreate(['nama_peran' => 'Anggota Bidang'])->id_peran;
        $idPimpinan = Peran::firstOrCreate(['nama_peran' => 'Pimpinan Bidang'])->id_peran;

        $lama = DB::table('pengguna')
            ->where('id_peran', $idPimpinan)
            ->where('id_bidang', $idBidang)
            ->whereNull('dihapus_pada')
            ->when($idPenggunaKetua, fn ($q) => $q->where('id_pengguna', '!=', $idPenggunaKetua))
            ->pluck('id_pengguna');

        foreach ($lama as $id) {
            DB::table('pengguna')->where('id_pengguna', $id)
                ->update(['id_peran' => $idAnggotaBidang, 'updated_at' => now()]);
            $berubah[] = ['id_pengguna' => (int) $id, 'peran_lama' => 'Pimpinan Bidang', 'peran_baru' => 'Anggota Bidang'];
        }

        // Akun ketua baru (Anggota Bidang, atau Pimpinan yang bidangnya belum sama) ikut disamakan.
        $peran = $idPenggunaKetua
            ? DB::table('pengguna')->where('id_pengguna', $idPenggunaKetua)->value('id_peran')
            : null;

        if ($peran !== null && in_array((int) $peran, [(int) $idAnggotaBidang, (int) $idPimpinan], true)) {
            DB::table('pengguna')->where('id_pengguna', $idPenggunaKetua)
                ->update(['id_peran' => $idPimpinan, 'id_bidang' => $idBidang, 'updated_at' => now()]);

            if ((int) $peran === (int) $idAnggotaBidang) {
                $berubah[] = ['id_pengguna' => $idPenggunaKetua, 'peran_lama' => 'Anggota Bidang', 'peran_baru' => 'Pimpinan Bidang'];
            }
        }

        return $berubah;
    }

    /**
     * Samakan data anggota dengan akunnya setelah peran atau bidang akun berubah.
     * Hanya untuk akun Anggota Bidang dan Pimpinan Bidang yang bidangnya dipindah,
     * dan untuk melepas jabatan ketua dari akun yang bukan Pimpinan lagi.
     */
    public static function ikutAkun(int $idPengguna, ?string $peranLama = null): void
    {
        $akun = DB::table('pengguna as p')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('p.id_pengguna', $idPengguna)
            ->first(['p.id_bidang', 'r.nama_peran']);

        $anggota = DB::table('anggota')
            ->where('id_pengguna', $idPengguna)
            ->whereNull('dihapus_pada')
            ->first(['id_anggota', 'id_bidang', 'jabatan_bidang']);

        if (! $akun || ! $anggota) {
            return;
        }

        $jabatan = $anggota->jabatan_bidang;
        $ubah = [];

        if (in_array($akun->nama_peran, ['Anggota Bidang', 'Pimpinan Bidang'], true)
            && $akun->id_bidang
            && (int) $akun->id_bidang !== (int) $anggota->id_bidang) {
            $ubah['id_bidang'] = $akun->id_bidang;
            $jabatan = null;

            DB::table('bidang')
                ->where('id_penanggung_jawab_sistem', $anggota->id_anggota)
                ->update(['id_penanggung_jawab_sistem' => null, 'updated_at' => now()]);
        }

        if ($akun->nama_peran === 'Pimpinan Bidang' && $akun->id_bidang) {
            DB::table('anggota')
                ->where('id_bidang', $akun->id_bidang)
                ->where('jabatan_bidang', 'ketua')
                ->where('id_anggota', '!=', $anggota->id_anggota)
                ->update(['jabatan_bidang' => null, 'updated_at' => now()]);
            $jabatan = 'ketua';
        } elseif ($peranLama === 'Pimpinan Bidang' && $jabatan === 'ketua') {
            $jabatan = null;
        }

        if ($jabatan !== $anggota->jabatan_bidang) {
            $ubah['jabatan_bidang'] = $jabatan;
        }

        if ($ubah) {
            DB::table('anggota')->where('id_anggota', $anggota->id_anggota)
                ->update($ubah + ['updated_at' => now()]);
        }
    }

    /**
     * Ketua tetapan manual yang akan tergantikan kalau akun ini menjadi Pimpinan di bidang tersebut.
     * Bidang yang sudah punya akun Pimpinan aktif dilewati karena ketuanya sudah mengikuti akun itu.
     */
    public static function manual(array $namaBidang, ?int $idPengguna = null): ?object
    {
        return DB::table('anggota as a')
            ->join('bidang as b', 'b.id_bidang', '=', 'a.id_bidang')
            ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'a.id_pengguna')
            ->whereIn('b.nama_bidang', $namaBidang)
            ->where('a.jabatan_bidang', 'ketua')
            ->where('a.status', 'aktif')
            ->whereNull('a.dihapus_pada')
            ->where(fn ($w) => $w->whereNull('a.id_pengguna')
                ->orWhere(fn ($x) => $x->where('p.status', 'aktif')->whereNull('p.dihapus_pada')))
            ->when($idPengguna, fn ($q) => $q->where(fn ($w) => $w->whereNull('a.id_pengguna')
                ->orWhere('a.id_pengguna', '!=', $idPengguna)))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('pengguna as x')
                ->join('peran as r', 'r.id_peran', '=', 'x.id_peran')
                ->whereColumn('x.id_bidang', 'b.id_bidang')
                ->where('r.nama_peran', 'Pimpinan Bidang')
                ->where('x.status', 'aktif')
                ->whereNull('x.dihapus_pada'))
            ->first(['a.nama_lengkap', 'b.id_bidang', 'b.nama_bidang']);
    }

    /** Lepas jabatan ketua manual setelah Admin setuju menggantinya. */
    public static function lepasManual(int $idBidang, int $idPengguna): void
    {
        DB::table('anggota')
            ->where('id_bidang', $idBidang)
            ->where('jabatan_bidang', 'ketua')
            ->where(fn ($w) => $w->whereNull('id_pengguna')->orWhere('id_pengguna', '!=', $idPengguna))
            ->update(['jabatan_bidang' => null, 'updated_at' => now()]);
    }

    /**
     * Ekspresi SQL jabatan anggota. Kalau bidang punya akun Pimpinan, data anggota milik akun itu
     * dianggap 'ketua' dan penetapan ketua manual yang lama diabaikan.
     */
    public static function kolomJabatan(?object $pimpinan): string
    {
        if (! $pimpinan) {
            return 'anggota.jabatan_bidang';
        }

        $id = (int) $pimpinan->id_pengguna;

        return "CASE WHEN anggota.id_pengguna = {$id} THEN 'ketua' "
            ."WHEN anggota.jabatan_bidang = 'ketua' THEN NULL ELSE anggota.jabatan_bidang END";
    }
}
