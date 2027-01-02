<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Beranda/Dasbor Pimpinan Bidang dan Anggota Bidang (B-120/B-121).
 * Data selalu dari bidang akun yang login, id bidang dari request tidak dibaca.
 */
class DasborBidangController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = Auth::user();
        abort_unless($pengguna->peran->nama_peran === 'Anggota Bidang', 403);
        $idBidang = $pengguna->id_bidang;

        if (! $idBidang) {
            abort(403, 'Akun Anda belum terhubung dengan bidang.');
        }

        $hariIni = Carbon::today()->toDateString();

        try {
            $tahunSekarang = now()->year;

            $tahunTersedia = DB::table('program_kerja')
                ->where('id_bidang', $idBidang)
                ->whereNull('dihapus_pada')
                ->selectRaw('YEAR(tanggal_mulai) as tahun')
                ->distinct()
                ->pluck('tahun')
                ->map(fn ($t) => (int) $t)
                ->all();

            if (! in_array($tahunSekarang, $tahunTersedia, true)) {
                $tahunTersedia[] = $tahunSekarang;
            }
            rsort($tahunTersedia);

            $tahun = (int) $request->query('tahun', $tahunSekarang);
            if (! in_array($tahun, $tahunTersedia, true)) {
                $tahun = $tahunSekarang;
            }

            $programTahun = fn () => DB::table('program_kerja')
                ->where('id_bidang', $idBidang)
                ->whereNull('dihapus_pada')
                ->whereNull('diarsipkan_pada')
                ->whereYear('tanggal_mulai', $tahun);

            $totalProgram  = $programTahun()->count();
            $totalBerjalan = $programTahun()
                ->where('tanggal_mulai', '<=', $hariIni)
                ->where('tanggal_selesai', '>=', $hariIni)
                ->count();
            $totalAnggaran = (float) $programTahun()->where('status', '!=', 'Ditolak')->sum('anggaran');

            $totalKegiatan = DB::table('kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('program_kerja.id_bidang', $idBidang)
                ->whereNull('program_kerja.dihapus_pada')
                ->whereNull('program_kerja.diarsipkan_pada')
                ->whereNull('kegiatan.dihapus_pada')
                ->whereYear('program_kerja.tanggal_mulai', $tahun)
                ->count();

            $persenBerjalan = $totalProgram > 0
                ? (int) round($totalBerjalan / $totalProgram * 100)
                : 0;

            $programKerja = $programTahun()
                ->select([
                    'id_program_kerja',
                    'nama_program',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'anggaran',
                ])
                ->selectSub(
                    DB::table('kegiatan')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('kegiatan.id_program_kerja', 'program_kerja.id_program_kerja')
                        ->whereNull('kegiatan.dihapus_pada'),
                    'jumlah_kegiatan'
                )
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_program_kerja')
                ->paginate(5)
                ->withQueryString();

            $kegiatanMendatang = DB::table('kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('program_kerja.id_bidang', $idBidang)
                ->whereNull('program_kerja.dihapus_pada')
                ->whereNull('program_kerja.diarsipkan_pada')
                ->whereNull('kegiatan.dihapus_pada')
                ->where('kegiatan.tanggal_selesai', '>=', $hariIni)
                ->orderBy('kegiatan.tanggal_mulai')
                ->orderBy('kegiatan.id_kegiatan')
                ->limit(5)
                ->get([
                    'kegiatan.id_kegiatan',
                    'kegiatan.nama_kegiatan',
                    'kegiatan.tanggal_mulai',
                    'kegiatan.tanggal_selesai',
                    'program_kerja.tempat',
                ]);

            $namaBidang = DB::table('bidang')
                ->where('id_bidang', $idBidang)
                ->value('nama_bidang');
        } catch (QueryException $e) {
            Log::error('Gagal memuat dasbor bidang', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Dasbor belum bisa dimuat. Silakan coba lagi.');
        }

        return view('anggota.dasbor', [
            'namaBidang'        => $namaBidang,
            'namaPengguna'      => $pengguna->nama_lengkap ?? $pengguna->nama ?? $pengguna->name ?? '',
            'tahun'             => $tahun,
            'tahunTersedia'     => $tahunTersedia,
            'totalProgram'      => $totalProgram,
            'totalBerjalan'     => $totalBerjalan,
            'persenBerjalan'    => $persenBerjalan,
            'totalKegiatan'     => $totalKegiatan,
            'totalAnggaran'     => $totalAnggaran,
            'programKerja'      => $programKerja,
            'kegiatanMendatang' => $kegiatanMendatang,
            'hariIni'           => $hariIni,
        ]);
    }
}