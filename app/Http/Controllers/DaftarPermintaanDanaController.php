<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-054 (B-064 / US-164): daftar permintaan dana seluruh bidang.
 *
 * Akses  : Bendahara dan Penasihat (middleware 'role:Bendahara,Penasihat' di routes/web.php).
 * Aturan :
 * - Hanya baca; menampilkan permintaan dari semua bidang, terbaru lebih dulu.
 * - Filter opsional: status (diajukan, disetujui, ditolak, dicairkan, selesai, dibatalkan, dikembalikan).
 * - Yang dikembalikan hanya nama lengkap pengaju; username dan data akun tidak ikut.
 */
class DaftarPermintaanDanaController extends Controller
{
    public const DAFTAR_STATUS = [
        'diajukan', 'disetujui', 'ditolak', 'dicairkan', 'selesai', 'dibatalkan', 'dikembalikan',
    ];

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', Rule::in(self::DAFTAR_STATUS)],
        ], [
            'status.string' => 'Status tidak dikenal.',
            'status.in'     => 'Status tidak dikenal.',
        ]);

        $status = $data['status'] ?? null;

        try {
            $permintaan = DB::table('permintaan_dana as p')
                ->join('bidang as b', 'b.id_bidang', '=', 'p.id_bidang')
                ->join('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
                ->join('pengguna as u', 'u.id_pengguna', '=', 'p.diajukan_oleh')
                ->join('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'p.id_kategori_keuangan')
                ->when($status, fn ($q) => $q->where('p.status', $status))
                ->select([
                    'p.id_permintaan_dana', 'p.tanggal', 'p.nomor_nota', 'p.nominal',
                    'p.peruntukan', 'p.status', 'p.created_at',
                    'b.id_bidang', 'b.nama_bidang',
                    'k.id_kegiatan', 'k.nama_kegiatan',
                    'u.nama_lengkap as nama_pengaju',
                    'kk.id_kategori_keuangan', 'kk.nama_kategori',
                ])
                ->orderByDesc('p.tanggal')
                ->orderByDesc('p.id_permintaan_dana')
                ->paginate(15)
                ->withQueryString();

            $ringkasanStatus = DB::table('permintaan_dana')
                ->select('status', DB::raw('count(*) as jumlah'))
                ->groupBy('status')
                ->pluck('jumlah', 'status');
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar permintaan dana', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Daftar permintaan dana belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $permintaan->total() === 0 ? 'Belum ada permintaan dana.' : null;

        // Selama view-nya belum ada, balas JSON.
        if ($request->expectsJson() || ! view()->exists('keuangan.permintaan-dana.index')) {
            return response()->json([
                'data'            => $permintaan->items(),
                'total'           => $permintaan->total(),
                'halaman'         => $permintaan->currentPage(),
                'status'          => $status,
                'daftarStatus'    => self::DAFTAR_STATUS,
                'ringkasanStatus' => $ringkasanStatus,
                'pesan'           => $pesan,
            ]);
        }

        return view('keuangan.permintaan-dana.index', [
            'permintaan'      => $permintaan,
            'status'          => $status,
            'daftarStatus'    => self::DAFTAR_STATUS,
            'ringkasanStatus' => $ringkasanStatus,
            'pesan'           => $pesan,
        ]);
    }
}