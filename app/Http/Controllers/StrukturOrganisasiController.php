<?php

namespace App\Http\Controllers;

use App\Support\JabatanDwp;
use App\Support\KetuaBidang;
use Illuminate\Support\Facades\DB;

class StrukturOrganisasiController extends Controller
{
    public function index()
    {
        // Ketua dan Wakil Ketua DWP diambil dari akun yang memegang jabatan.
        $pejabat = JabatanDwp::daftar();
        $namaAktif = fn ($p) => $p && $p->status === 'aktif' ? $p->nama_lengkap : null;

        $ketua = $pejabat->firstWhere('jenis', 'ketua');

        // Bidang yang dipegang tiap Wakil Ketua aktif: [id_bidang => id_jabatan].
        $pembina = [];

        foreach ($pejabat->where('jenis', 'wakil_ketua') as $p) {
            if ($namaAktif($p) !== null) {
                foreach (JabatanDwp::idBidang($p) as $idBidang) {
                    $pembina[$idBidang] ??= $p->id_jabatan;
                }
            }
        }

        $wakil = $pejabat->where('jenis', 'wakil_ketua')
            ->map(fn ($p) => [
                'id' => $p->id_jabatan,
                'jabatan' => $p->nama_jabatan,
                'nama' => $namaAktif($p),
            ])
            ->values()
            ->all();

        // Penasihat bukan anggota, jadi namanya diambil langsung dari akun aktif.
        $penasihat = DB::table('pengguna as p')
            ->join('peran as r', 'r.id_peran', '=', 'p.id_peran')
            ->where('r.nama_peran', 'Penasihat')
            ->where('p.status', 'aktif')
            ->whereNull('p.dihapus_pada')
            ->orderBy('p.nama_lengkap')
            ->get(['p.nama_lengkap'])
            ->map(fn ($p) => [
                'jabatan' => 'Penasihat',
                'nama' => $p->nama_lengkap,
            ])
            ->values()
            ->all();

        // Sekretariat dan Bendahara merupakan bidang tetap.
        $tetap = collect(config('dwp.peran_bidang_tetap', []))
            ->flatten()
            ->all();

        $semuaBidang = DB::table('bidang')
            ->orderBy('nama_bidang')
            ->get(['id_bidang', 'nama_bidang']);

        $bidang = $semuaBidang
            ->whereNotIn('nama_bidang', $tetap)
            ->map(fn ($b) => ['nama' => $b->nama_bidang, 'id_wakil' => $pembina[$b->id_bidang] ?? null]
                + $this->isiBidang($b->id_bidang))
            ->values()
            ->all();

        // Sekretariat dan Bendahara: kartu Ketua hanya dikirim kalau sudah ditetapkan.
        $kelompokTetap = function (string $nama) use ($semuaBidang, $pembina) {
            $b = $semuaBidang->firstWhere('nama_bidang', $nama);
            $isi = $b ? $this->isiBidang($b->id_bidang) : [];

            if (($isi['ketua'] ?? null) === null) {
                unset($isi['ketua']);
            }

            return ['nama' => $nama, 'id_wakil' => $pembina[$b?->id_bidang] ?? null] + $isi;
        };

        return response()->json([
            'data' => [
                'penasihat' => $penasihat,
                'ketua_dwp' => [
                    'jabatan' => $ketua->nama_jabatan ?? 'Ketua DWP',
                    'nama' => $namaAktif($ketua),
                ],
                'wakil_ketua_dwp' => $wakil,
                'sekretariat' => $kelompokTetap(config('dwp.peran_bidang_tetap.Admin.0', 'Sekretariat')),
                'bendahara' => $kelompokTetap(config('dwp.peran_bidang_tetap.Bendahara.0', 'Bendahara')),
                'bidang' => $bidang,
            ],
        ]);
    }

    /** Ketua, wakil, dan anggota aktif suatu bidang (hanya nama dan jabatan). */
    private function isiBidang(int $idBidang): array
    {
        $pimpinan = KetuaBidang::dari($idBidang);
        $jabatan = KetuaBidang::kolomJabatan($pimpinan);

        $anggota = DB::table('anggota')
            ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'anggota.id_pengguna')
            ->where('anggota.id_bidang', $idBidang)
            ->where('anggota.status', 'aktif')
            ->whereNull('anggota.dihapus_pada')
            ->where(function ($query) {
                $query->whereNull('anggota.id_pengguna')
                    ->orWhere(function ($akun) {
                        $akun->where('pengguna.status', 'aktif')
                            ->whereNull('pengguna.dihapus_pada');
                    });
            })
            ->orderByRaw("CASE ({$jabatan}) WHEN 'ketua' THEN 0 WHEN 'wakil_ketua' THEN 1 ELSE 2 END")
            ->orderBy('anggota.nama_lengkap')
            ->get([
                'anggota.nama_lengkap',
                DB::raw("({$jabatan}) as jabatan_bidang"),
            ]);

        $ketua = $anggota->firstWhere('jabatan_bidang', 'ketua');

        return [
            'ketua' => $pimpinan
                ? ['nama' => $pimpinan->nama_lengkap]
                : ($ketua ? ['nama' => $ketua->nama_lengkap] : null),
            'wakil_ketua' => $anggota
                ->where('jabatan_bidang', 'wakil_ketua')
                ->map(fn ($a) => ['nama' => $a->nama_lengkap])
                ->values()
                ->all(),
            'anggota' => $anggota->map(fn ($a) => [
                'nama' => $a->nama_lengkap,
                'jabatan' => match ($a->jabatan_bidang) {
                    'ketua' => 'Ketua Bidang',
                    'wakil_ketua' => 'Wakil Ketua Bidang',
                    default => 'Anggota Bidang',
                },
            ])->values()->all(),
            'jumlah_anggota' => $anggota->count(),
        ];
    }
}
