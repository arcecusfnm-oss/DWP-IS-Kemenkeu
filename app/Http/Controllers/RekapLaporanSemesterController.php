<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RekapLaporanSemesterController extends Controller
{
    public function rekapSemester(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'integer', 'in:1,2'],
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = (int) $validated['semester'];

        $tanggalMulai = $semester === 1 ? "{$tahun}-01-01" : "{$tahun}-07-01";
        $tanggalSelesai = $semester === 1 ? "{$tahun}-06-30" : "{$tahun}-12-31";

        $laporanList = DB::table('laporan_kegiatan as lk')
            ->leftJoin('bidang as b', 'b.id_bidang', '=', 'lk.id_bidang')
            ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'lk.id_kegiatan')
            ->whereNotNull('lk.tanggal_kegiatan')
            ->whereBetween('lk.tanggal_kegiatan', [$tanggalMulai, $tanggalSelesai])
            ->whereIn('lk.status', ['Terkirim', 'Diperiksa'])
            ->select(
                'lk.id_laporan_kegiatan',
                'lk.judul_kegiatan',
                'lk.tanggal_kegiatan',
                'lk.penjelasan_singkat',
                'lk.status',
                'b.nama_bidang',
                'k.nama_kegiatan'
            )
            ->orderBy('lk.tanggal_kegiatan')
            ->orderBy('lk.id_laporan_kegiatan')
            ->get();

        Log::info('laporan_kegiatan.rekap_semester_baca', [
            'tahun' => $tahun,
            'semester' => $semester,
            'jumlah_laporan' => $laporanList->count(),
            'dilihat_oleh' => $request->user()?->id_pengguna,
        ]);

        return response()->json([
            'tahun' => $tahun,
            'semester' => $semester,
            'periode_mulai' => $tanggalMulai,
            'periode_selesai' => $tanggalSelesai,
            'mode' => 'baca_saja',
            'total' => $laporanList->count(),
            'data' => $laporanList,
        ]);
    }

    public function unduhPdf(Request $request): Response
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'integer', 'in:1,2'],
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = (int) $validated['semester'];

        $tanggalMulai = $semester === 1 ? "{$tahun}-01-01" : "{$tahun}-07-01";
        $tanggalSelesai = $semester === 1 ? "{$tahun}-06-30" : "{$tahun}-12-31";

        $laporanList = DB::table('laporan_kegiatan as lk')
            ->leftJoin('bidang as b', 'b.id_bidang', '=', 'lk.id_bidang')
            ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'lk.id_kegiatan')
            ->whereNotNull('lk.tanggal_kegiatan')
            ->whereBetween('lk.tanggal_kegiatan', [$tanggalMulai, $tanggalSelesai])
            ->where('lk.status', 'Diperiksa')
            ->select(
                'lk.id_laporan_kegiatan',
                'lk.judul_kegiatan',
                'lk.tanggal_kegiatan',
                'lk.penjelasan_singkat',
                'lk.status',
                'b.nama_bidang',
                'k.nama_kegiatan'
            )
            ->orderBy('lk.tanggal_kegiatan')
            ->orderBy('lk.id_laporan_kegiatan')
            ->get();

        Log::info('laporan_kegiatan.rekap_semester_pdf', [
            'tahun' => $tahun,
            'semester' => $semester,
            'jumlah_laporan' => $laporanList->count(),
            'diunduh_oleh' => $request->user()?->id_pengguna,
        ]);

        $rowsHtml = '';
        if ($laporanList->isEmpty()) {
            $rowsHtml = '<tr><td colspan="6" style="text-align:center;font-style:italic;color:#666;padding:14px;">Tidak ada laporan kegiatan berstatus Diperiksa pada periode ini.</td></tr>';
        } else {
            foreach ($laporanList as $i => $item) {
                $no = $i + 1;
                $tgl = e(\Carbon\Carbon::parse($item->tanggal_kegiatan)->format('d/m/Y'));
                $bidang = e($item->nama_bidang ?? '-');
                $judul = e($item->judul_kegiatan ?? $item->nama_kegiatan ?? '-');
                $ket = e($item->penjelasan_singkat ?? '-');
                $status = e($item->status);
                $rowsHtml .= "<tr><td>{$no}</td><td>{$tgl}</td><td>{$bidang}</td><td>{$judul}</td><td>{$ket}</td><td>{$status}</td></tr>";
            }
        }

        $dicetakPada = e(now()->format('d/m/Y H:i'));
        $totalLaporan = $laporanList->count();

        $html = "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><style>"
            . "body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#222;}"
            . "h1{font-size:16px;margin-bottom:4px;text-align:center;}"
            . ".sub{font-size:11px;text-align:center;color:#555;margin-bottom:14px;}"
            . "table{width:100%;border-collapse:collapse;}"
            . "th,td{border:1px solid #999;padding:6px 8px;text-align:left;vertical-align:top;}"
            . "th{background:#e9ecef;font-weight:bold;}"
            . ".footer{margin-top:14px;font-size:10px;color:#666;text-align:right;}"
            . "</style></head><body>"
            . "<h1>Rekapitulasi Laporan Kegiatan</h1>"
            . "<div class=\"sub\">Semester {$semester} Tahun {$tahun} ({$tanggalMulai} s.d. {$tanggalSelesai})</div>"
            . "<table><thead><tr><th style=\"width:5%;\">No</th><th style=\"width:14%;\">Tanggal</th><th style=\"width:18%;\">Bidang</th><th style=\"width:23%;\">Judul Kegiatan</th><th style=\"width:28%;\">Penjelasan Singkat</th><th style=\"width:12%;\">Status</th></tr></thead>"
            . "<tbody>{$rowsHtml}</tbody></table>"
            . "<div class=\"footer\">Total laporan: {$totalLaporan} | Dicetak pada: {$dicetakPada}</div>"
            . "</body></html>";

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');

        return $pdf->download("rekap-laporan-kegiatan-{$tahun}-semester-{$semester}.pdf");
    }
}