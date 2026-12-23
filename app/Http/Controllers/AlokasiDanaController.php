<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AlokasiDanaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_bidang' => ['required', 'integer', 'exists:bidang,id_bidang'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'id_rekening_asal' => ['required', 'integer', 'exists:rekening,id_rekening'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:2000'],
        ]);

        $rekeningAktif = DB::table('rekening')
            ->where('id_rekening', $validated['id_rekening_asal'])
            ->where('aktif', true)
            ->exists();

        if (! $rekeningAktif) {
            return response()->json([
                'pesan' => 'Rekening asal tidak aktif atau tidak ditemukan.',
            ], 422);
        }

        try {
            $idAlokasi = DB::table('alokasi_dana')->insertGetId([
                'id_bidang' => (int) $validated['id_bidang'],
                'nominal' => round((float) $validated['nominal'], 2),
                'id_rekening_asal' => (int) $validated['id_rekening_asal'],
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'],
                'dicatat_oleh' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_alokasi_dana');
        } catch (QueryException $e) {
            Log::error('Gagal mencatat alokasi dana ke bidang', [
                'pencatat_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Gagal mencatat alokasi dana.',
            ], 500);
        }

        Log::info('keuangan.alokasi_dana_dicatat', [
            'id_alokasi_dana' => $idAlokasi,
            'id_bidang' => (int) $validated['id_bidang'],
            'nominal' => round((float) $validated['nominal'], 2),
            'id_rekening_asal' => (int) $validated['id_rekening_asal'],
            'tanggal' => $validated['tanggal'],
            'dicatat_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => 'Alokasi dana ke bidang berhasil dicatat.',
            'data' => [
                'id_alokasi_dana' => $idAlokasi,
                'id_bidang' => (int) $validated['id_bidang'],
                'nominal' => number_format((float) $validated['nominal'], 2, '.', ''),
                'id_rekening_asal' => (int) $validated['id_rekening_asal'],
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'],
                'dicatat_oleh' => Auth::id(),
            ],
        ], 201);
    }
}