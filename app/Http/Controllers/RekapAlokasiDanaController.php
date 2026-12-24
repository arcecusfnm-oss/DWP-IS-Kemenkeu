<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-120 (B-103, US-184): rekap alokasi dana per bidang beserta total seluruh bidang.
 *
 * Akses : Bendahara dan Penasihat, hanya baca (middleware role di routes/web.php).
 * Sumber: tabel alokasi_dana (B-102). Bidang tanpa alokasi tetap tampil bernilai nol.
 */
class RekapAlokasiDanaController extends Controller
{
    /** Halaman Alokasi Dana (T-121); datanya diambil dari index(). */
    public function halaman(): View
    {
        return view('keuangan.alokasi-dana.index');
    }

    public function index(): JsonResponse
    {
        // Berangkat dari tabel bidang agar bidang tanpa alokasi tidak hilang.
        $rekap = DB::table('bidang as b')
            ->leftJoin('alokasi_dana as a', 'a.id_bidang', '=', 'b.id_bidang')
            ->groupBy('b.id_bidang', 'b.nama_bidang')
            ->orderBy('b.nama_bidang')
            ->select('b.id_bidang', 'b.nama_bidang')
            ->selectRaw('COUNT(a.id_alokasi_dana) as jumlah_alokasi')
            ->selectRaw('COALESCE(SUM(a.nominal), 0) as total_nominal')
            ->get()
            ->map(fn ($baris) => [
                'id_bidang' => (int) $baris->id_bidang,
                'nama_bidang' => $baris->nama_bidang,
                'jumlah_alokasi' => (int) $baris->jumlah_alokasi,
                'total_nominal' => $this->nominal($baris->total_nominal),
            ]);

        // Dijumlahkan di basis data (DECIMAL) agar tidak ada selisih pembulatan.
        $total = DB::table('alokasi_dana')->sum('nominal');

        Log::info('keuangan.rekap_alokasi_dana_dilihat', [
            'pengguna_id' => Auth::id(),
            'peran' => Auth::user()->peran?->nama_peran,
            'jumlah_bidang' => $rekap->count(),
        ]);

        return response()->json([
            'data' => $rekap,
            'total_seluruh_bidang' => $this->nominal($total),
        ]);
    }

    private function nominal(mixed $nilai): string
    {
        return number_format((float) $nilai, 2, '.', '');
    }
}
