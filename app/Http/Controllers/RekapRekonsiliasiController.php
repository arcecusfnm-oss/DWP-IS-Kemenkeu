<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-015 (B-093, US-182): rekap rekonsiliasi pemasukan dengan pengeluaran.
 *
 * Akses  : Bendahara dan Penasihat, hanya baca (middleware role di routes/web.php).
 * Aturan : hanya transaksi berstatus 'diposting' yang belum dihapus yang dihitung.
 *          Filter periode dan program kerja bersifat opsional.
 */
class RekapRekonsiliasiController extends Controller
{
    public const PESAN_KOSONG = 'Data tidak ditemukan';

    public function index(Request $request): JsonResponse
    {
        $aturan = [
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
            'id_program_kerja' => ['nullable', 'integer', Rule::exists('program_kerja', 'id_program_kerja')->whereNull('dihapus_pada')],
        ];

        if ($request->filled('tanggal_mulai')) {
            $aturan['tanggal_selesai'][] = 'after_or_equal:tanggal_mulai';
        }

        $filter = $request->validate($aturan, [
            'tanggal_mulai.date_format' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.date_format' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'id_program_kerja.exists' => 'Program kerja tidak ditemukan.',
        ]);

        $mulai = $filter['tanggal_mulai'] ?? null;
        $selesai = $filter['tanggal_selesai'] ?? null;
        $idProgram = isset($filter['id_program_kerja']) ? (int) $filter['id_program_kerja'] : null;

        $baris = DB::table('transaksi_keuangan as t')
            ->leftJoin('program_kerja as pk', 'pk.id_program_kerja', '=', 't.id_program_kerja')
            ->where('t.status_posting', 'diposting')
            ->whereNull('t.dihapus_pada')
            ->when($mulai, fn ($query) => $query->where('t.tanggal', '>=', $mulai))
            ->when($selesai, fn ($query) => $query->where('t.tanggal', '<=', $selesai))
            ->when($idProgram, fn ($query) => $query->where('t.id_program_kerja', $idProgram))
            ->groupBy('t.id_program_kerja', 'pk.nama_program')
            ->select('t.id_program_kerja', 'pk.nama_program')
            ->selectRaw("COALESCE(SUM(CASE WHEN t.jenis = 'masuk' THEN t.nominal ELSE 0 END), 0) as total_pemasukan")
            ->selectRaw("COALESCE(SUM(CASE WHEN t.jenis = 'keluar' THEN t.nominal ELSE 0 END), 0) as total_pengeluaran")
            ->selectRaw('COUNT(*) as jumlah_transaksi')
            ->get()
            // Urut nama program; transaksi tanpa program kerja di baris terakhir.
            ->sortBy(fn ($item) => [$item->id_program_kerja === null, (string) $item->nama_program])
            ->values();

        $perProgram = $baris->map(fn ($item) => [
            'id_program_kerja' => $item->id_program_kerja !== null ? (int) $item->id_program_kerja : null,
            'nama_program' => $item->nama_program ?? 'Tanpa program kerja',
            'total_pemasukan' => $this->nominal($item->total_pemasukan),
            'total_pengeluaran' => $this->nominal($item->total_pengeluaran),
            'selisih' => $this->nominal((float) $item->total_pemasukan - (float) $item->total_pengeluaran),
            'jumlah_transaksi' => (int) $item->jumlah_transaksi,
        ]);

        $pemasukan = round($baris->sum(fn ($item) => (float) $item->total_pemasukan), 2);
        $pengeluaran = round($baris->sum(fn ($item) => (float) $item->total_pengeluaran), 2);
        $jumlah = (int) $baris->sum('jumlah_transaksi');

        Log::info('keuangan.rekap_rekonsiliasi_dilihat', [
            'pengguna_id' => $request->user()?->id_pengguna,
            'peran' => $request->user()?->peran?->nama_peran,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'id_program_kerja' => $idProgram,
            'jumlah_transaksi' => $jumlah,
        ]);

        return response()->json([
            'filter' => [
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'id_program_kerja' => $idProgram,
            ],
            'ringkasan' => [
                'total_pemasukan' => $this->nominal($pemasukan),
                'total_pengeluaran' => $this->nominal($pengeluaran),
                'selisih' => $this->nominal($pemasukan - $pengeluaran),
                'jumlah_transaksi' => $jumlah,
            ],
            'per_program' => $perProgram,
            // Isi pilihan filter program kerja pada halaman.
            'daftar_program' => DB::table('program_kerja')
                ->whereNull('dihapus_pada')
                ->orderBy('nama_program')
                ->get(['id_program_kerja', 'nama_program']),
            'pesan' => $jumlah === 0 ? self::PESAN_KOSONG : null,
        ]);
    }

    private function nominal(mixed $nilai): string
    {
        return number_format(round((float) $nilai, 2), 2, '.', '');
    }
}
