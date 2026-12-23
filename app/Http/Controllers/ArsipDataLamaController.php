<?php

namespace App\Http\Controllers;

use App\Models\LaporanKegiatan;
use App\Models\ProgramKerja;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ArsipDataLamaController extends Controller
{
    public function arsipkan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis' => ['nullable', 'string', 'in:semua,program_kerja,laporan_kegiatan'],
        ]);

        $jenis = $validated['jenis'] ?? 'semua';
        $batasUsia = Carbon::now()->subYear();
        $waktuArsip = Carbon::now();

        $jumlahProker = 0;
        $jumlahLaporan = 0;

        if ($jenis === 'semua' || $jenis === 'program_kerja') {
            $queryProker = ProgramKerja::aktif()
                ->whereDate('tanggal_selesai', '<', $batasUsia->toDateString());

            if (Schema::hasColumn('program_kerja', 'dihapus_pada')) {
                $queryProker->whereNull('dihapus_pada');
            }

            $jumlahProker = $queryProker->update([
                'diarsipkan_pada' => $waktuArsip,
                'updated_at' => $waktuArsip,
            ]);
        }

        if ($jenis === 'semua' || $jenis === 'laporan_kegiatan') {
            $jumlahLaporan = LaporanKegiatan::aktif()
                ->whereNotNull('tanggal_kegiatan')
                ->whereDate('tanggal_kegiatan', '<', $batasUsia->toDateString())
                ->update([
                    'diarsipkan_pada' => $waktuArsip,
                    'updated_at' => $waktuArsip,
                ]);
        }

        Log::info('arsip.data_lama_dijalankan', [
            'jenis' => $jenis,
            'batas_tanggal' => $batasUsia->toDateString(),
            'jumlah_program_kerja_diarsipkan' => $jumlahProker,
            'jumlah_laporan_diarsipkan' => $jumlahLaporan,
            'diarsipkan_oleh' => $request->user()?->id_pengguna,
        ]);

        return response()->json([
            'pesan' => 'Proses pengarsipan data melewati batas usia 1 tahun selesai.',
            'batas_tanggal' => $batasUsia->toDateString(),
            'diarsipkan_pada' => $waktuArsip->toDateTimeString(),
            'jumlah_program_kerja_diarsipkan' => $jumlahProker,
            'jumlah_laporan_diarsipkan' => $jumlahLaporan,
        ]);
    }
}