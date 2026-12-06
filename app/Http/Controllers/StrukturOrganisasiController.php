<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class StrukturOrganisasiController extends Controller
{
    public function index()
    {
        // Ketua dan Wakil Ketua DWP.
        $pejabat = DB::table('jabatan_dwp as j')
            ->leftJoin('anggota as a', function ($join) {
                $join->on('a.id_anggota', '=', 'j.id_anggota')
                    ->whereNull('a.dihapus_pada')
                    ->where('a.status', 'aktif');
            })
            ->orderBy('j.urutan')
            ->orderBy('j.id_jabatan')
            ->get(['j.jenis', 'j.nama_jabatan', 'a.nama_lengkap']);

        $ketua = $pejabat->firstWhere('jenis', 'ketua');

        $wakil = $pejabat->where('jenis', 'wakil_ketua')
            ->map(fn ($p) => [
                'jabatan' => $p->nama_jabatan,
                'nama' => $p->nama_lengkap,
            ])
            ->values()
            ->all();

        // Penasihat dikenali melalui peran akun yang terhubung ke anggota.
        $penasihat = DB::table('anggota as a')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'a.id_pengguna')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('r.nama_peran', 'Penasihat')
            ->where('a.status', 'aktif')
            ->whereNull('a.dihapus_pada')
            ->where('p.status', 'aktif')
            ->whereNull('p.dihapus_pada')
            ->orderBy('a.nama_lengkap')
            ->get(['a.nama_lengkap'])
            ->map(fn ($a) => [
                'jabatan' => 'Penasihat',
                'nama' => $a->nama_lengkap,
            ])
            ->values()
            ->all();

        // Sekretariat dan Bendahara merupakan bidang tetap.
        $tetap = collect(config('dwp.peran_bidang_tetap', []))
            ->flatten()
            ->all();

        $daftarBidang = DB::table('bidang')
            ->whereNotIn('nama_bidang', $tetap)
            ->orderBy('nama_bidang')
            ->get(['id_bidang', 'nama_bidang']);

        $bidang = $daftarBidang->map(function ($b) {
            $anggota = DB::table('anggota')
                ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'anggota.id_pengguna')
                ->where('anggota.id_bidang', $b->id_bidang)
                ->where('anggota.status', 'aktif')
                ->whereNull('anggota.dihapus_pada')
                ->where(function ($query) {
                    $query->whereNull('anggota.id_pengguna')
                        ->orWhere(function ($akun) {
                            $akun->where('pengguna.status', 'aktif')
                                ->whereNull('pengguna.dihapus_pada');
                        });
                })
                ->orderByRaw("
                    CASE anggota.jabatan_bidang
                        WHEN 'ketua' THEN 0
                        WHEN 'wakil_ketua' THEN 1
                        ELSE 2
                    END
                ")
                ->orderBy('anggota.nama_lengkap')
                ->get([
                    'anggota.nama_lengkap',
                    'anggota.jabatan_bidang',
                ]);

            $ketuaBidang = $anggota->firstWhere('jabatan_bidang', 'ketua');

            $wakilBidang = $anggota
                ->where('jabatan_bidang', 'wakil_ketua')
                ->map(fn ($a) => [
                    'nama' => $a->nama_lengkap,
                ])
                ->values()
                ->all();

            $daftarAnggota = $anggota->map(fn ($a) => [
                'nama' => $a->nama_lengkap,
                'jabatan' => match ($a->jabatan_bidang) {
                    'ketua' => 'Ketua Bidang',
                    'wakil_ketua' => 'Wakil Ketua Bidang',
                    default => 'Anggota Bidang',
                },
            ])->values()->all();

            return [
                'nama' => $b->nama_bidang,
                'ketua' => $ketuaBidang
                    ? ['nama' => $ketuaBidang->nama_lengkap]
                    : null,
                'wakil_ketua' => $wakilBidang,
                'anggota' => $daftarAnggota,
                'jumlah_anggota' => $anggota->count(),
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'penasihat' => $penasihat,
                'ketua_dwp' => [
                    'jabatan' => $ketua->nama_jabatan ?? 'Ketua DWP',
                    'nama' => $ketua->nama_lengkap ?? null,
                ],
                'wakil_ketua_dwp' => $wakil,
                'sekretariat' => [
                    'nama' => config('dwp.peran_bidang_tetap.Admin.0', 'Sekretariat'),
                ],
                'bendahara' => [
                    'nama' => config('dwp.peran_bidang_tetap.Bendahara.0', 'Bendahara'),
                ],
                'bidang' => $bidang,
            ],
        ]);
    }
}
