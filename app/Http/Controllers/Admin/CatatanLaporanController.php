<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CatatanLaporanController extends Controller
{
    /**
     * T-097 (B-073): Admin menambahkan catatan pada laporan yang sudah diperiksa.
     */
    public function store(Request $request, int $id)
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:2000'],
        ], [
            'isi.required' => 'Catatan laporan wajib diisi.',
            'isi.string'   => 'Catatan laporan tidak valid.',
            'isi.max'      => 'Catatan laporan maksimal 2000 karakter',
        ]);

        $isi = trim($data['isi']);

        if ($isi === '') {
            return response()->json([
                'pesan' => 'Catatan laporan wajib diisi.',
            ], 422);
        }

        try {
            $catatanId = DB::transaction(function () use ($id, $isi) {
                $laporan = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->first(['id_laporan_kegiatan', 'status']);

                if (! $laporan) {
                    abort(404, 'Laporan tidak ditemukan.');
                }

                if (! in_array($laporan->status, ['Terkirim', 'Diperiksa'], true)) {
                    return null;
                }

                return DB::table('catatan_laporan')->insertGetId([
                    'id_laporan_kegiatan' => $id,
                    'isi'                 => $isi,
                    'dibuat_oleh'         => Auth::id(),
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ], 'id_catatan_laporan');
            });
            if ($catatanId === null) {
                return response()->json([
                    'pesan' => 'Catatan hanya dapat ditambahkan pada laporan berstatus Terkirim atau Diperiksa.',
                ], 422);
            }

        } catch (QueryException $e) {
            Log::error('Gagal menyimpan catatan laporan', [
                'admin_id'            => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Catatan laporan belum bisa disimpan. Silakan coba lagi.',
            ], 500);
        }

        Log::info('Admin menambahkan catatan laporan', [
            'admin_id'            => Auth::id(),
            'id_laporan_kegiatan' => $id,
            'id_catatan_laporan'  => $catatanId,
            'dicatat_pada'        => now()->toDateTimeString(),
        ]);

        return response()->json([
            'pesan'               => 'Catatan laporan berhasil ditambahkan.',
            'id_laporan_kegiatan' => $id,
            'id_catatan_laporan'  => $catatanId,
        ], 201);
    }
}
