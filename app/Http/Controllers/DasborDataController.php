<?php

namespace App\Http\Controllers;

use App\Support\PeranProgramKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * T-002 (B-120, US-011): data dasbor untuk semua peran.
 * Kegiatan mengikuti aturan lihat Kalender Acara (semua pengguna yang masuk).
 */
class DasborDataController extends Controller
{
    private const MENU_PERAN = [
        'Admin' => 'admin',
        'Penanggung Jawab' => 'penasihat',
        'Pimpinan Bidang' => 'bidang',
        'Anggota Bidang' => 'bidang',
        'Bendahara' => 'bendahara',
        'Penasihat' => 'penasihat',
        'Ketua DWP' => 'penasihat',
    ];

    private const BATAS = 5;

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->data($request));
    }

    /** Halaman dasbor (T-003). Admin dan Anggota Bidang sudah punya dasbor sendiri. */
    public function halaman(Request $request): View|RedirectResponse
    {
        return match ($request->user()->peran?->nama_peran) {
            'Admin' => redirect()->route('admin.dashboard'),
            'Anggota Bidang' => redirect()->route('dasbor.bidang'),
            default => view('dasbor.index'),
        };
    }

    /** Isi dasbor sesuai peran; dipakai endpoint dan halaman. */
    public function data(Request $request): array
    {
        $pengguna = $request->user();
        $peran = $pengguna->peran?->nama_peran;

        abort_unless(isset(self::MENU_PERAN[$peran]), 403, 'Anda tidak memiliki hak akses.');

        $hariIni = Carbon::today()->toDateString();

        // Mendatang mencakup kegiatan yang sedang berlangsung.
        $acara = $this->kegiatan()
            ->where('k.tanggal_selesai', '>=', $hariIni)
            ->orderBy('k.tanggal_mulai')
            ->orderBy('k.id_kegiatan')
            ->limit(self::BATAS)
            ->get();

        // Terbaru = kegiatan yang paling baru selesai (asumsi tim).
        $terbaru = $this->kegiatan()
            ->where('k.tanggal_selesai', '<', $hariIni)
            ->orderByDesc('k.tanggal_selesai')
            ->orderByDesc('k.id_kegiatan')
            ->limit(self::BATAS)
            ->get();

        Log::info('dasbor.data_dilihat', [
            'pengguna_id' => $pengguna->getKey(),
            'peran' => $peran,
            'jumlah_acara' => $acara->count(),
            'jumlah_terbaru' => $terbaru->count(),
        ]);

        return [
            'acara_mendatang' => [
                'data' => $acara,
                'pesan' => $acara->isEmpty() ? 'Belum ada acara mendatang.' : null,
            ],
            'kegiatan_terbaru' => [
                'data' => $terbaru,
                'pesan' => $terbaru->isEmpty() ? 'Belum ada kegiatan terbaru.' : null,
            ],
            'tautan_menu' => $this->tautanMenu($pengguna, $peran),
        ];
    }

    private function kegiatan()
    {
        return DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->join('bidang as b', 'b.id_bidang', '=', 'pk.id_bidang')
            ->whereNull('k.dihapus_pada')
            ->whereNull('pk.dihapus_pada')
            ->whereNull('pk.diarsipkan_pada')
            ->select([
                'k.id_kegiatan',
                'k.nama_kegiatan',
                'k.tanggal_mulai',
                'k.tanggal_selesai',
                'pk.nama_program',
                'b.nama_bidang',
            ]);
    }

    /** Aturan sembunyi sama dengan layouts/bidang dan layouts/penasihat. */
    private function tautanMenu($pengguna, string $peran): array
    {
        $menu = collect(config('menu.' . self::MENU_PERAN[$peran], []));
        // Halaman Persuratan sudah memuat SK.
        $skLewatSurat = $menu->contains('label', 'Persuratan')
            && \App\Http\Middleware\AksesPersuratan::boleh($pengguna);

        return $menu
            ->reject(fn ($item) => $item['label'] === 'Dasbor'
                || empty($item['href'])
                || ! Route::has($item['href'])
                || ($item['label'] === 'Persuratan' && ! \App\Http\Middleware\AksesPersuratan::boleh($pengguna))
                || ($item['label'] === 'Surat Keputusan' && $skLewatSurat)
                || ($item['label'] === 'Dhawa Fest' && ! PeranProgramKerja::bolehLihatDhawaFest($pengguna))
                || ($item['label'] === 'Laporan Realisasi' && $peran !== 'Anggota Bidang'))
            ->map(fn ($item) => [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'url' => route($item['href']),
            ])
            ->values()
            ->all();
    }
}