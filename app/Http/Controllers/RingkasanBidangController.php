<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RingkasanBidangController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
        ]);

        $pengguna = Auth::user();
        $idBidang = $pengguna->id_bidang;

        abort_unless($idBidang, 403, 'Akun Anda belum terhubung dengan bidang.');

        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $hariIni = Carbon::today()->toDateString();

        try {
            $bidang = DB::table('bidang')
                ->where('id_bidang', $idBidang)
                ->first(['id_bidang', 'nama_bidang']);

            abort_unless($bidang, 403, 'Bidang akun tidak ditemukan.');

            $programTahun = fn () => DB::table('program_kerja')
                ->where('id_bidang', $idBidang)
                ->whereNull('dihapus_pada')
                ->whereNull('diarsipkan_pada')
                ->whereYear('tanggal_mulai', $tahun);

            $totalProgram = $programTahun()->count();

            $totalBerjalan = $programTahun()
                ->where('tanggal_mulai', '<=', $hariIni)
                ->where('tanggal_selesai', '>=', $hariIni)
                ->count();

            $totalKegiatan = DB::table('kegiatan')
                ->join(
                    'program_kerja',
                    'program_kerja.id_program_kerja',
                    '=',
                    'kegiatan.id_program_kerja'
                )
                ->where('program_kerja.id_bidang', $idBidang)
                ->whereNull('program_kerja.dihapus_pada')
                ->whereNull('program_kerja.diarsipkan_pada')
                ->whereNull('kegiatan.dihapus_pada')
                ->whereYear('program_kerja.tanggal_mulai', $tahun)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'bidang' => [
                        'id_bidang' => $bidang->id_bidang,
                        'nama_bidang' => $bidang->nama_bidang,
                    ],
                    'tahun' => $tahun,
                    'ringkasan' => [
                        'total_program' => $totalProgram,
                        'program_berjalan' => $totalBerjalan,
                        'persentase_program_berjalan' => $totalProgram > 0
                            ? (int) round($totalBerjalan / $totalProgram * 100)
                            : 0,
                        'total_kegiatan' => $totalKegiatan,
                        'total_anggaran' => (float) $programTahun()->where('status', '!=', 'Ditolak')->sum('anggaran'),
                    ],
                ],
            ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat ringkasan bidang', [
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ringkasan bidang belum bisa dimuat. Silakan coba lagi.',
            ], 500);
        }
    }
}
