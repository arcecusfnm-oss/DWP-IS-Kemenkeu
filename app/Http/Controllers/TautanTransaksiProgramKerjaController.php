<?php

namespace App\Http\Controllers;

use App\Models\TransaksiKeuangan;
use App\Support\LogKeamanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TautanTransaksiProgramKerjaController extends Controller
{
    public function tautkan(Request $request, int $idTransaksi): JsonResponse
    {
        $transaksi = TransaksiKeuangan::where('id_transaksi_keuangan', $idTransaksi)->first();

        if (!$transaksi) {
            return response()->json([
                'pesan' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        if ($transaksi->status_posting === 'diposting') {
            return response()->json([
                'pesan' => 'Transaksi berstatus Terposting tidak dapat diubah tautan program kerjanya.',
            ], 422);
        }

        $validated = $request->validate([
            'id_program_kerja' => [
                'nullable',
                'integer',
                Rule::exists('program_kerja', 'id_program_kerja')->where(function ($query) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('program_kerja', 'dihapus_pada')) {
                        $query->whereNull('dihapus_pada');
                    }
                }),
            ],
        ]);

        $idProgramBaru = $validated['id_program_kerja'] ?? null;
        $idProgramLama = $transaksi->id_program_kerja;

        $transaksi->update([
            'id_program_kerja' => $idProgramBaru,
        ]);

        Log::info('transaksi.tautan_program_kerja', [
            'id_transaksi_keuangan' => $transaksi->id_transaksi_keuangan,
            'id_program_kerja_lama' => $idProgramLama,
            'id_program_kerja_baru' => $idProgramBaru,
            'diubah_oleh' => $request->user()?->id_pengguna,
        ]);

        return response()->json([
            'pesan' => $idProgramBaru
                ? 'Transaksi berhasil ditautkan ke program kerja.'
                : 'Tautan program kerja pada transaksi berhasil dikosongkan.',
            'id_transaksi_keuangan' => $transaksi->id_transaksi_keuangan,
            'id_program_kerja' => $transaksi->id_program_kerja,
        ]);
    }

    public function transaksiProgramKerja(Request $request, int $idProgramKerja): JsonResponse
    {
        $program = DB::table('program_kerja')
            ->where('id_program_kerja', $idProgramKerja)
            ->whereNull('dihapus_pada')
            ->first(['id_bidang']);

        if (!$program) {
            return response()->json([
                'pesan' => 'Program kerja tidak ditemukan.',
            ], 404);
        }

        // Bendahara, Penasihat, dan Admin melihat semua; peran lain hanya program bidangnya.
        $pengguna = $request->user();

        if (!($pengguna->peran?->nama_peran === 'Bendahara' || \App\Support\PeranPemantau::lihatSemua($pengguna->peran?->nama_peran))
            && (int) $pengguna->id_bidang !== (int) $program->id_bidang) {
            LogKeamanan::catat('akses_ditolak', 'ditolak', $request, $pengguna->id_pengguna, [
                'rute' => $request->path(),
                'metode' => $request->method(),
            ]);

            return response()->json([
                'pesan' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $transaksiList = TransaksiKeuangan::with(['rekening', 'bidang', 'kategori'])
            ->where('id_program_kerja', $idProgramKerja)
            ->where('status_posting', '!=', 'batal')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi_keuangan')
            ->get();

        return response()->json([
            'id_program_kerja' => $idProgramKerja,
            'data' => $transaksiList,
            'total' => $transaksiList->count(),
        ]);
    }
}