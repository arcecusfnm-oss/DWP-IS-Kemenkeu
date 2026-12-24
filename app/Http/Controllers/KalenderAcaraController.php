<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-002 (B-113, US-012): acara kalender dari kegiatan program kerja.
 *
 * Akses  : semua pengguna yang masuk (middleware auth di routes/web.php).
 * Sumber : tabel kegiatan, satu kegiatan = satu acara.
 * Warna  : per bidang pemilik kegiatan (asumsi tim, pertanyaan 23).
 * Data anggaran dan catatan revisi program sengaja tidak dikirim.
 */
class KalenderAcaraController extends Controller
{
    /** Warna gelap agar terbaca; urutannya mengikuti wireframe T-001 (Ekonomi, Sosial Budaya, dst.). */
    private const WARNA = [
        '#806000', '#8A2A7A', '#17702F', '#2F3FA8', '#B3401C',
        '#0E7490', '#6D28D9', '#BE123C', '#475569', '#4D7C0F',
    ];

    /** Halaman Kalender Acara (T-003); datanya diambil dari index(). */
    public function halaman(): View
    {
        return view('kalender-acara.index');
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bulan' => ['bail', 'nullable', 'string', 'regex:/\A20\d{2}-(0[1-9]|1[0-2])\z/'],
        ], [
            'bulan.string' => 'Bulan tidak valid.',
            'bulan.regex' => 'Bulan harus berformat TTTT-BB, contoh 2026-12.',
        ]);

        // Tanda "!" menetapkan tanggal 1, sehingga bulan pendek tidak meloncat.
        $awal = isset($data['bulan'])
            ? Carbon::createFromFormat('!Y-m', $data['bulan'])
            : Carbon::now()->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $bidang = DB::table('bidang')
            ->orderBy('id_bidang')
            ->get(['id_bidang', 'nama_bidang'])
            ->values()
            ->map(fn ($baris, $urutan) => [
                'id_bidang' => (int) $baris->id_bidang,
                'nama_bidang' => $baris->nama_bidang,
                'warna' => $this->warna($urutan),
            ]);

        $warnaBidang = $bidang->pluck('warna', 'id_bidang');

        // Kegiatan yang melewati pergantian bulan muncul di kedua bulan,
        // tetapi hanya satu baris pada setiap bulan.
        $acara = DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->join('bidang as b', 'b.id_bidang', '=', 'pk.id_bidang')
            ->whereNull('k.dihapus_pada')
            ->whereNull('pk.dihapus_pada')
            ->whereNull('pk.diarsipkan_pada')
            ->where('k.tanggal_mulai', '<=', $akhir->toDateString())
            ->where('k.tanggal_selesai', '>=', $awal->toDateString())
            ->orderBy('k.tanggal_mulai')
            ->orderBy('k.id_kegiatan')
            ->get([
                'k.id_kegiatan',
                'k.nama_kegiatan',
                'k.tanggal_mulai',
                'k.tanggal_selesai',
                'k.deskripsi',
                'pk.id_program_kerja',
                'pk.nama_program',
                'pk.tempat',
                'pk.status',
                'b.id_bidang',
                'b.nama_bidang',
            ])
            ->map(fn ($baris) => [
                'id_kegiatan' => (int) $baris->id_kegiatan,
                'nama_kegiatan' => $baris->nama_kegiatan,
                'tanggal_mulai' => $baris->tanggal_mulai,
                'tanggal_selesai' => $baris->tanggal_selesai,
                'deskripsi' => $baris->deskripsi,
                'tempat' => $baris->tempat,
                'id_program_kerja' => (int) $baris->id_program_kerja,
                'nama_program' => $baris->nama_program,
                'status_program' => $baris->status,
                'id_bidang' => (int) $baris->id_bidang,
                'nama_bidang' => $baris->nama_bidang,
                'warna' => $warnaBidang[$baris->id_bidang],
            ]);

        Log::info('kalender.acara_dilihat', [
            'pengguna_id' => Auth::id(),
            'bulan' => $awal->format('Y-m'),
            'jumlah_acara' => $acara->count(),
        ]);

        return response()->json([
            'bulan' => $awal->format('Y-m'),
            'bulan_sebelumnya' => $awal->copy()->subMonth()->format('Y-m'),
            'bulan_berikutnya' => $awal->copy()->addMonth()->format('Y-m'),
            'total' => $acara->count(),
            'pesan' => $acara->isEmpty() ? 'Tidak ada acara pada bulan ini.' : null,
            'bidang' => $bidang,
            'data' => $acara,
        ]);
    }

    /** Setiap bidang mendapat warna berbeda, termasuk bila bidang bertambah. */
    private function warna(int $urutan): string
    {
        return self::WARNA[$urutan]
            ?? sprintf('hsl(%d, 60%%, 32%%)', ($urutan * 137) % 360);
    }
}
