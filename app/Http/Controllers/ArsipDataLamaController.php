<?php

namespace App\Http\Controllers;

use App\Models\LaporanKegiatan;
use App\Models\ProgramKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class ArsipDataLamaController extends Controller
{
    /** Halaman Arsipkan Data (B-105, T-079); angkanya diambil dari ringkasan(). */
    public function halaman(): View
    {
        return view('admin.arsip.index');
    }

    /** Jumlah data yang akan diarsipkan (B-105, T-079). Hanya menghitung, tidak mengubah data. */
    public function ringkasan(): JsonResponse
    {
        $batasTanggal = $this->batasTanggal();

        return response()->json([
            'batas_tanggal' => $batasTanggal,
            'jumlah_program_kerja' => $this->programKerjaLama($batasTanggal)->count(),
            'jumlah_laporan_kegiatan' => $this->laporanLama($batasTanggal)->count(),
        ]);
    }

    public function arsipkan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis' => ['nullable', 'string', 'in:semua,program_kerja,laporan_kegiatan'],
        ]);

        $jenis = $validated['jenis'] ?? 'semua';
        $batasTanggal = $this->batasTanggal();
        $waktuArsip = Carbon::now();

        [$jumlahProker, $jumlahLaporan] = DB::transaction(function () use ($request, $jenis, $batasTanggal, $waktuArsip) {
            $jumlahProker = 0;
            $jumlahLaporan = 0;

            if ($jenis === 'semua' || $jenis === 'program_kerja') {
                $jumlahProker = $this->programKerjaLama($batasTanggal)->update([
                    'diarsipkan_pada' => $waktuArsip,
                    'updated_at' => $waktuArsip,
                ]);
            }

            if ($jenis === 'semua' || $jenis === 'laporan_kegiatan') {
                $jumlahLaporan = $this->laporanLama($batasTanggal)->update([
                    'diarsipkan_pada' => $waktuArsip,
                    'updated_at' => $waktuArsip,
                ]);
            }

            DB::table('log_arsip')->insert([
                'jenis' => $jenis,
                'batas_tanggal' => $batasTanggal,
                'jumlah_program_kerja' => $jumlahProker,
                'jumlah_laporan_kegiatan' => $jumlahLaporan,
                'dijalankan_oleh' => $request->user()->id_pengguna,
                'dijalankan_pada' => $waktuArsip,
            ]);

            return [$jumlahProker, $jumlahLaporan];
        });

        Log::info('arsip.data_lama_dijalankan', [
            'jenis' => $jenis,
            'batas_tanggal' => $batasTanggal,
            'jumlah_program_kerja_diarsipkan' => $jumlahProker,
            'jumlah_laporan_diarsipkan' => $jumlahLaporan,
            'diarsipkan_oleh' => $request->user()->id_pengguna,
        ]);

        return response()->json([
            'pesan' => $jumlahProker + $jumlahLaporan === 0
                ? 'Tidak ada data untuk diarsipkan'
                : 'Proses pengarsipan data melewati batas usia 1 tahun selesai.',
            'batas_tanggal' => $batasTanggal,
            'diarsipkan_pada' => $waktuArsip->toDateTimeString(),
            'jumlah_program_kerja_diarsipkan' => $jumlahProker,
            'jumlah_laporan_diarsipkan' => $jumlahLaporan,
        ]);
    }

    /** Batas usia arsip 1 tahun, dihitung dari tanggal hari ini di WIB (jam server UTC). */
    private function batasTanggal(): string
    {
        return Carbon::now('Asia/Jakarta')->subYear()->toDateString();
    }

    /** Dipakai ringkasan() dan arsipkan() supaya jumlahnya selalu sama. */
    private function programKerjaLama(string $batasTanggal): Builder
    {
        $query = ProgramKerja::aktif()->whereDate('tanggal_selesai', '<', $batasTanggal);

        if (Schema::hasColumn('program_kerja', 'dihapus_pada')) {
            $query->whereNull('dihapus_pada');
        }

        return $query;
    }

    private function laporanLama(string $batasTanggal): Builder
    {
        return LaporanKegiatan::aktif()
            ->whereNotNull('tanggal_kegiatan')
            ->whereDate('tanggal_kegiatan', '<', $batasTanggal);
    }
}
