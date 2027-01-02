<?php

namespace App\Http\Controllers;

use App\Support\PeranPemantau;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-022 (B-101, US-181): laporan anggaran dibanding realisasi per program kerja.
 *
 * Akses  : Bendahara dan Penasihat melihat semua bidang; Pimpinan dan Anggota Bidang
 *          hanya bidangnya sendiri.
 * Aturan :
 * - Anggaran  : jumlah baris anggaran_program_kerja (semua mata anggaran) per program.
 * - Realisasi : pengeluaran berstatus 'diposting', belum dihapus, dan tertaut ke program.
 * - Melebihi anggaran hanya menjadi tanda peringatan, transaksi tidak diblokir.
 * - Program Ditolak anggarannya tidak dihitung; tampil hanya bila sudah ada realisasi.
 */
class LaporanAnggaranRealisasiController extends Controller
{
    public const PESAN_KOSONG = 'Data tidak ditemukan';

    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'id_bidang' => ['nullable', 'integer', 'exists:bidang,id_bidang'],
        ]);

        $tahun = isset($filter['tahun']) ? (int) $filter['tahun'] : null;
        $idBidang = isset($filter['id_bidang']) ? (int) $filter['id_bidang'] : null;

        $pengguna = $request->user();
        $peran = $pengguna->peran?->nama_peran;
        $lihatSemua = $peran === 'Bendahara' || PeranPemantau::adalah($peran);

        if (! $lihatSemua) {
            abort_unless($pengguna->id_bidang, 403, 'Akun Anda belum terhubung dengan bidang.');
            abort_if(
                $idBidang !== null && $idBidang !== (int) $pengguna->id_bidang,
                403,
                'Anda hanya dapat melihat laporan bidang sendiri.'
            );

            $idBidang = (int) $pengguna->id_bidang;
        }

        $periode = $tahun ? ["{$tahun}-01-01", "{$tahun}-12-31"] : null;

        $program = DB::table('program_kerja as pk')
            ->join('bidang as b', 'b.id_bidang', '=', 'pk.id_bidang')
            ->whereNull('pk.dihapus_pada')
            ->whereNull('pk.diarsipkan_pada')
            ->when($idBidang, fn ($query) => $query->where('pk.id_bidang', $idBidang))
            // Filter tahun: program yang mulai, dianggarkan, atau dibelanjakan pada tahun itu.
            ->when($tahun, fn ($query) => $query->where(fn ($syarat) => $syarat
                ->whereYear('pk.tanggal_mulai', $tahun)
                ->orWhereIn('pk.id_program_kerja', fn ($sub) => $sub
                    ->select('id_program_kerja')
                    ->from('anggaran_program_kerja')
                    ->where('tahun_anggaran', $tahun))
                ->orWhereIn('pk.id_program_kerja', fn ($sub) => $sub
                    ->select('id_program_kerja')
                    ->from('transaksi_keuangan')
                    ->where('status_posting', 'diposting')
                    ->where('jenis', 'keluar')
                    ->whereNull('dihapus_pada')
                    ->whereNotNull('id_program_kerja')
                    ->whereBetween('tanggal', $periode))))
            ->orderBy('b.nama_bidang')
            ->orderBy('pk.nama_program')
            ->get(['pk.id_program_kerja', 'pk.nama_program', 'pk.status', 'pk.id_bidang', 'b.nama_bidang']);

        $idProgram = $program->pluck('id_program_kerja');

        // Dijumlahkan terpisah agar anggaran dan transaksi tidak saling menggandakan.
        $anggaran = DB::table('anggaran_program_kerja')
            ->whereIn('id_program_kerja', $idProgram)
            ->when($tahun, fn ($query) => $query->where('tahun_anggaran', $tahun))
            ->groupBy('id_program_kerja')
            ->selectRaw('id_program_kerja, SUM(nominal) as total')
            ->pluck('total', 'id_program_kerja');

        $realisasi = DB::table('transaksi_keuangan')
            ->whereIn('id_program_kerja', $idProgram)
            ->where('status_posting', 'diposting')
            ->where('jenis', 'keluar')
            ->whereNull('dihapus_pada')
            ->when($periode, fn ($query) => $query->whereBetween('tanggal', $periode))
            ->groupBy('id_program_kerja')
            ->selectRaw('id_program_kerja, SUM(nominal) as total')
            ->pluck('total', 'id_program_kerja');

        $data = $program
            ->map(function ($item) use ($anggaran, $realisasi) {
                $nilaiAnggaran = $item->status === 'Ditolak'
                    ? 0.0
                    : round((float) ($anggaran[$item->id_program_kerja] ?? 0), 2);
                $nilaiRealisasi = round((float) ($realisasi[$item->id_program_kerja] ?? 0), 2);

                return [
                    'id_program_kerja' => (int) $item->id_program_kerja,
                    'nama_program' => $item->nama_program,
                    'status' => $item->status,
                    'id_bidang' => (int) $item->id_bidang,
                    'nama_bidang' => $item->nama_bidang,
                    'anggaran' => $this->nominal($nilaiAnggaran),
                    'realisasi' => $this->nominal($nilaiRealisasi),
                    'selisih' => $this->nominal($nilaiAnggaran - $nilaiRealisasi),
                    'persentase' => $this->persentase($nilaiRealisasi, $nilaiAnggaran),
                    'melebihi_anggaran' => $nilaiRealisasi > $nilaiAnggaran,
                ];
            })
            ->reject(fn ($item) => $item['status'] === 'Ditolak' && (float) $item['realisasi'] == 0.0)
            ->values();

        $totalAnggaran = round($data->sum(fn ($item) => (float) $item['anggaran']), 2);
        $totalRealisasi = round($data->sum(fn ($item) => (float) $item['realisasi']), 2);

        Log::info('keuangan.laporan_anggaran_realisasi_dilihat', [
            'pengguna_id' => $pengguna->id_pengguna,
            'peran' => $peran,
            'tahun' => $tahun,
            'id_bidang' => $idBidang,
            'jumlah_program' => $data->count(),
        ]);

        return response()->json([
            'filter' => ['tahun' => $tahun, 'id_bidang' => $idBidang],
            'ringkasan' => [
                'total_anggaran' => $this->nominal($totalAnggaran),
                'total_realisasi' => $this->nominal($totalRealisasi),
                'total_selisih' => $this->nominal($totalAnggaran - $totalRealisasi),
                'persentase' => $this->persentase($totalRealisasi, $totalAnggaran),
                'jumlah_melebihi' => $data->where('melebihi_anggaran', true)->count(),
            ],
            'data' => $data,
            // Isi pilihan filter bidang pada halaman.
            'daftar_bidang' => DB::table('bidang')
                ->when(! $lihatSemua, fn ($query) => $query->where('id_bidang', $idBidang))
                ->orderBy('nama_bidang')
                ->get(['id_bidang', 'nama_bidang']),
            'pesan' => $data->isEmpty() ? self::PESAN_KOSONG : null,
        ]);
    }

    /** Nol bila tidak ada anggaran, agar tidak terjadi pembagian dengan nol. */
    private function persentase(float $realisasi, float $anggaran): float
    {
        return $anggaran > 0 ? round($realisasi / $anggaran * 100, 2) : 0.0;
    }

    private function nominal(mixed $nilai): string
    {
        return number_format(round((float) $nilai, 2), 2, '.', '');
    }
}
